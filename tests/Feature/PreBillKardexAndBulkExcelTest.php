<?php

namespace Tests\Feature;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\RestaurantOrder;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Excel\SimpleXlsxService;
use App\Services\Inventory\InventoryKardexService;
use App\Services\Inventory\InventoryService;
use App\Services\Printing\EscPosTicketBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class PreBillKardexAndBulkExcelTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $slug = Role::ROLE_ADMIN): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug === Role::ROLE_ADMIN ? 'Administrador' : 'Mesero / Cajero']
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_pre_bill_and_escpos_show_dish_subtotals_and_consolidated_breakdown(): void
    {
        $admin = $this->makeUser(Role::ROLE_ADMIN);

        $catPlato = Category::create([
            'name' => 'Ejecutivos',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $ejecutivo = Product::create([
            'sku' => 'PLT-EJ-1',
            'nombre' => 'Ejecutivo Lunes',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 20000,
            'activo' => true,
        ]);

        $grpAgranda = ProductOptionGroup::create([
            'product_id' => $ejecutivo->id,
            'nombre' => 'Agranda Tu Proteina',
            'requerido' => false,
            'orden' => 0,
        ]);
        $optRes = ProductOption::create([
            'group_id' => $grpAgranda->id,
            'nombre' => 'Res',
            'precio_extra' => 9000,
            'activo' => true,
            'orden' => 0,
        ]);

        $arrozPollo = Product::create([
            'sku' => 'PLT-AP-1',
            'nombre' => 'Arroz con pollo',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 25000,
            'activo' => true,
        ]);

        $addArroz = Addition::create(['nombre' => 'Porcion adicional de Arroz', 'precio' => 3000, 'activo' => true]);
        $addFrijol = Addition::create(['nombre' => 'Porcion adicional de Frijoles', 'precio' => 3500, 'activo' => true]);
        $addLenteja = Addition::create(['nombre' => 'Porcion adicional de Lentejas', 'precio' => 3500, 'activo' => true]);

        $mesa = RestaurantTable::create([
            'name' => 'Kova 1',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('restaurant.orders.open', $mesa), [
                'guest_count' => 2,
                'waiter_name' => 'Administrador',
                'items' => json_encode([
                    [
                        'product_id' => $ejecutivo->id,
                        'quantity' => 1,
                        'options' => [$optRes->id],
                        'additions' => [],
                    ],
                    [
                        'product_id' => $arrozPollo->id,
                        'quantity' => 1,
                        'options' => [],
                        'additions' => [
                            ['addition_id' => $addArroz->id, 'quantity' => 2],
                            ['addition_id' => $addFrijol->id, 'quantity' => 2],
                            ['addition_id' => $addLenteja->id, 'quantity' => 1],
                        ],
                    ],
                ]),
            ])
            ->assertRedirect();

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::with(['items.options', 'items.additions'])->where('table_id', $mesa->id)->firstOrFail();
        $this->assertEquals(70500.00, (float) $order->subtotal);

        // Pre-cuenta HTML debe mostrar Subtotal plato ($29.000 y $41.500) + desglose general
        $this->actingAs($admin)
            ->get(route('prints.orders.pre-bill', $order))
            ->assertOk()
            ->assertSee('Subtotal plato:')
            ->assertSee('$29.000')
            ->assertSee('$41.500')
            ->assertSee('Platos base:')
            ->assertSee('$45.000')
            ->assertSee('+ Opciones / Extras:')
            ->assertSee('+$9.000')
            ->assertSee('+ Adiciones:')
            ->assertSee('+$16.500')
            ->assertSee('$70.500');

        // Pre-cuenta ESC/POS 80mm también
        $escPos = base64_decode(app(EscPosTicketBuilder::class)->precuenta($order));
        $this->assertStringContainsString('Subtotal plato:', $escPos);
        $this->assertStringContainsString('$29.000', $escPos);
        $this->assertStringContainsString('$41.500', $escPos);
        $this->assertStringContainsString('Platos base:', $escPos);
        $this->assertStringContainsString('$45.000', $escPos);
        $this->assertStringContainsString('$70.500', $escPos);

        // Pre-cuenta parcial por 1 plato debe también imprimir Subtotal plato
        $firstItem = $order->items->firstOrFail();
        $this->actingAs($admin)
            ->get(route('restaurant.orders.pre-bill-partial', [
                'order' => $order,
                'selection' => json_encode([['item_id' => $firstItem->id, 'quantity' => 1]]),
            ]))
            ->assertOk()
            ->assertSee('Subtotal plato:')
            ->assertSee('$29.000');
    }

    public function test_kardex_calculates_exact_day_week_month_balances_and_exports_xlsx_and_csv(): void
    {
        $admin = $this->makeUser(Role::ROLE_ADMIN);
        $employee = $this->makeUser(Role::ROLE_EMPLOYEE);

        $catInsumo = Category::create([
            'name' => 'Insumos de Cocina',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $res = Product::create([
            'sku' => 'INS-RES-KDX',
            'nombre' => 'Carne Res Kardex',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'insumo_tipo' => 'cocina',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 0,
            'stock_minimo' => 500,
            'precio_compra' => 25,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $invService = app(InventoryService::class);
        $today = Carbon::now('America/Bogota');
        $yesterday = $today->copy()->subDay();
        $twoDaysAgo = $today->copy()->subDays(2);

        // Hace 2 días: +1500g inicial
        Carbon::setTestNow($twoDaysAgo->copy()->setTime(9, 0));
        $invService->registerMovement($res, 1500, InventoryMovement::TYPE_ENTRADA_COMPRA, 'Compra inicial', null, $admin);

        // Ayer: venta -500g -> cierre de ayer queda en 1000g
        Carbon::setTestNow($yesterday->copy()->setTime(14, 0));
        $invService->registerMovement($res, 500, InventoryMovement::TYPE_SALIDA_VENTA, 'Venta ayer', null, $admin);

        // Hoy: compra +5000g, venta -1200g, merma -300g, ajuste +50g -> cierre hoy = 4550g
        Carbon::setTestNow($today->copy()->setTime(10, 0));
        $invService->registerMovement($res, 5000, InventoryMovement::TYPE_ENTRADA_COMPRA, 'Compra hoy 5kg', null, $admin);
        $invService->registerMovement($res, 1200, InventoryMovement::TYPE_SALIDA_VENTA, 'Ventas hoy', null, $admin);
        $invService->registerMovement($res, 300, InventoryMovement::TYPE_MERMA, 'Recorte grasa', null, $admin);
        $invService->registerMovement($res, 50, InventoryMovement::TYPE_AJUSTE, 'Conteo físico', null, $admin);
        Carbon::setTestNow($today->copy()->setTime(12, 0));

        $kardexService = app(InventoryKardexService::class);

        // 1. Kardex HOY
        $kardexHoy = $kardexService->buildKardex(['period' => 'day', 'ref_date' => $today->toDateString()]);
        $rowHoy = $kardexHoy['rows']->firstWhere('product_id', $res->id);
        $this->assertNotNull($rowHoy);
        $this->assertEquals(1000.0, $rowHoy['stock_inicial']);
        $this->assertEquals(5000.0, $rowHoy['entradas_compra']);
        $this->assertEquals(1200.0, $rowHoy['salidas_venta']);
        $this->assertEquals(300.0, $rowHoy['mermas']);
        $this->assertEquals(50.0, $rowHoy['ajustes_pos']);
        $this->assertEquals(4550.0, $rowHoy['stock_cierre']);
        $this->assertEquals(4550.0, $rowHoy['stock_actual']);
        $this->assertTrue($rowHoy['audit_ok']);
        $this->assertEquals(0, $kardexHoy['summary']['audit_warnings_count']);

        // 2. Kardex AYER
        $kardexAyer = $kardexService->buildKardex(['period' => 'day', 'ref_date' => $yesterday->toDateString()]);
        $rowAyer = $kardexAyer['rows']->firstWhere('product_id', $res->id);
        $this->assertEquals(1500.0, $rowAyer['stock_inicial']);
        $this->assertEquals(500.0, $rowAyer['salidas_venta']);
        $this->assertEquals(1000.0, $rowAyer['stock_cierre']);
        $this->assertEquals(4550.0, $rowAyer['stock_actual']);
        $this->assertTrue($rowAyer['audit_ok']);

        // 3. Kardex MES (cubre los 3 días)
        $kardexMes = $kardexService->buildKardex(['period' => 'month', 'month_value' => $today->format('Y-m')]);
        $rowMes = $kardexMes['rows']->firstWhere('product_id', $res->id);
        $this->assertEquals(0.0, $rowMes['stock_inicial']);
        $this->assertEquals(6500.0, $rowMes['entradas_compra']);
        $this->assertEquals(1700.0, $rowMes['salidas_venta']);
        $this->assertEquals(300.0, $rowMes['mermas']);
        $this->assertEquals(4550.0, $rowMes['stock_cierre']);
        $this->assertTrue($rowMes['audit_ok']);

        Carbon::setTestNow();

        // 4. Vistas y descargas (admin ok, empleado 403)
        $this->actingAs($employee)->get(route('inventory.kardex'))->assertForbidden();
        $this->actingAs($employee)->get(route('inventory.kardex.export'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('inventory.kardex', ['period' => 'day']))
            ->assertOk()
            ->assertSee('Carne Res Kardex')
            ->assertSee('100% Exacto');

        $xlsxRes = $this->actingAs($admin)
            ->get(route('inventory.kardex.export', ['period' => 'month', 'format' => 'xlsx']))
            ->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsxRes->headers->get('Content-Type'));

        $tmpZip = tempnam(sys_get_temp_dir(), 'kdx_test_');
        file_put_contents($tmpZip, $xlsxRes->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpZip) === true);
        $this->assertStringContainsString('1_Resumen_Kardex', (string) $zip->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('2_Movimientos_Kardex', (string) $zip->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('Carne Res Kardex', (string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('ROUND(F4+G4+H4+I4-J4-K4-L4,3)', (string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        @unlink($tmpZip);

        $csvRes = $this->actingAs($admin)
            ->get(route('inventory.kardex.export', ['period' => 'day', 'format' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('Carne Res Kardex', $csvRes->streamedContent());
    }

    public function test_bulk_template_xlsx_includes_guide_and_roundtrips_import(): void
    {
        $admin = $this->makeUser(Role::ROLE_ADMIN);

        Category::create([
            'name' => 'Platos Especiales',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        // 1. Descargar plantilla .xlsx oficial
        $res = $this->actingAs($admin)
            ->get(route('products.bulk.template'))
            ->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $res->headers->get('Content-Type'));

        $tmpTemplate = tempnam(sys_get_temp_dir(), 'tpl_test_');
        file_put_contents($tmpTemplate, $res->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpTemplate) === true);
        $wb = (string) $zip->getFromName('xl/workbook.xml');
        $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $this->assertStringContainsString('1_Productos_a_Cargar', $wb);
        $this->assertStringContainsString('2_Guia_y_Categorias', $wb);
        $this->assertStringContainsString('Platos Especiales', $sheet2);
        $this->assertStringContainsString('GUÍA COMPLETA DE IMPORTACIÓN MASIVA', $sheet2);
        $zip->close();
        @unlink($tmpTemplate);

        // 2. Subir archivo .xlsx armado con el servicio y verificar creación atómica
        $xlsxBinary = app(SimpleXlsxService::class)->buildWorkbook([
            [
                'name' => '1_Productos_a_Cargar',
                'rows' => [
                    ['PLANTILLA OFICIAL · FILA INSTRUCCION'],
                    ['nombre', 'tipo_producto', 'unidad_base', 'categoria', 'precio_compra', 'precio_venta', 'stock_inicial', 'stock_minimo', 'sku', 'insumo_tipo'],
                    ['Trucha a la Plancha Excel', 'PLATO', 'UNIDAD', 'Platos Especiales', 0, 32000, 0, 0, '', ''],
                    ['Pulpa Mango Excel', 'INSUMO', 'GRAMO', 'Insumos Bebidas Excel', 20, 0, 2500, 500, '', 'bebidas'],
                ],
            ],
        ]);

        $tmpUpload = tempnam(sys_get_temp_dir(), 'upl_xlsx_') . '.xlsx';
        file_put_contents($tmpUpload, $xlsxBinary);
        $uploadedFile = new UploadedFile(
            $tmpUpload,
            'productos_cargar.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('products.bulk.store'), ['csv_file' => $uploadedFile])
            ->assertRedirect(route('products.index'));

        @unlink($tmpUpload);

        $this->assertDatabaseHas('products', [
            'nombre' => 'Trucha a la Plancha Excel',
            'tipo_producto' => 'PLATO',
            'precio_venta' => 32000,
        ]);
        $this->assertDatabaseHas('products', [
            'nombre' => 'Pulpa Mango Excel',
            'tipo_producto' => 'INSUMO',
            'insumo_tipo' => 'bebidas',
            'stock' => 2500,
        ]);
    }

    public function test_invoice_to_inventory_handles_grams_packs_unit_cost_and_reconciles_amount(): void
    {
        $admin = $this->makeUser(Role::ROLE_ADMIN);

        $catInsumo = Category::create([
            'name' => 'Insumos Factura',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $catBebida = Category::create([
            'name' => 'Bebidas Factura',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $res = Product::create([
            'sku' => 'INS-RES-FAC',
            'nombre' => 'Carne de Res Compra',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 10,
            'precio_compra' => 100,
            'activo' => true,
        ]);

        $gaseosa = Product::create([
            'sku' => 'BEB-GAS-FAC',
            'nombre' => 'Gaseosa Zero 350ml',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'bebida',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catBebida->id,
            'stock' => 2,
            'precio_compra' => 1500,
            'precio_venta' => 4500,
            'activo' => true,
        ]);

        // 1. Si la suma de productos ($33.000) no coincide con el Monto de la Factura ($20.000), debe rechazarlo
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'amount' => '20000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
                'inventory_items' => [
                    [
                        'product_id' => $res->id,
                        'purchase_unit' => 'gramo',
                        'quantity' => 3,
                        'pack_size' => 1,
                        'unit_cost' => 3000,
                        'line_total' => 9000,
                    ],
                    [
                        'product_id' => $gaseosa->id,
                        'purchase_unit' => 'paca',
                        'quantity' => 1,
                        'pack_size' => 12,
                        'unit_cost' => 2000,
                        'line_total' => 24000,
                    ],
                ],
            ])
            ->assertSessionHasErrors('amount');

        // 2. Cuadrando exacto ($33.000 = 3g x $3.000 [$9.000] + 1 paca x 12ud x $2.000 [$24.000])
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'invoice_number' => 'FAC-9001',
                'amount' => '33.000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'transfer',
                'inventory_items' => [
                    [
                        'product_id' => $res->id,
                        'purchase_unit' => 'gramo',
                        'quantity' => 3,
                        'pack_size' => 1,
                        'unit_cost' => '3.000',
                        'line_total' => '9.000',
                    ],
                    [
                        'product_id' => $gaseosa->id,
                        'purchase_unit' => 'paca',
                        'quantity' => 1,
                        'pack_size' => 12,
                        'unit_cost' => '2.000',
                        'line_total' => '24.000',
                    ],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $res->refresh();
        $gaseosa->refresh();

        $this->assertEquals(13.0, (float) $res->stock); // 10 + 3g
        $this->assertEquals(3000.0, (float) $res->precio_compra);
        $this->assertEquals(14.0, (float) $gaseosa->stock); // 2 + 12ud de la paca
        $this->assertEquals(2000.0, (float) $gaseosa->precio_compra);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $gaseosa->id,
            'type' => InventoryMovement::TYPE_ENTRADA_COMPRA,
            'quantity' => 12.0,
        ]);

        // 3. En modo gasto del negocio no debe afectar inventario
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'business_expense',
                'category' => 'utilities',
                'amount' => '180000',
                'description' => 'Recibo energía eléctrica',
                'issue_date' => now()->toDateString(),
                'status' => 'pending',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->assertEquals(13.0, (float) $res->fresh()->stock);
        $this->assertEquals(14.0, (float) $gaseosa->fresh()->stock);

        // 4. Bloquear factura duplicada del mismo proveedor (ej. Surtifamilia factura 022)
        $supA = \App\Models\Supplier::create(['name' => 'Surtifamilia', 'nit' => '900111222-1', 'is_active' => true]);
        $supB = \App\Models\Supplier::create(['name' => 'Distribuidora Fit', 'nit' => '900333444-2', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'business_expense',
                'category' => 'supplies',
                'supplier_id' => $supA->id,
                'invoice_number' => '022',
                'amount' => '50000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('expenses.index'));

        // Reintentar misma factura ' 022 ' con el mismo proveedor Surtifamilia -> debe fallar en invoice_number
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'business_expense',
                'category' => 'supplies',
                'supplier_id' => $supA->id,
                'invoice_number' => ' 022 ',
                'amount' => '50000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('invoice_number');

        // Otro proveedor diferente sí puede usar el consecutivo '022'
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'business_expense',
                'category' => 'supplies',
                'supplier_id' => $supB->id,
                'invoice_number' => '022',
                'amount' => '50000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('expenses.index'));

        // 5. Decimales con coma o punto ('23,45' x 25.000g = $586.250) deben procesarse exactos (nunca 2345)
        $arroz = Product::create([
            'sku' => 'INS-ARZ-DEC',
            'nombre' => 'Arroz Blanco Decimal',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 0,
            'precio_compra' => 0,
            'activo' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'invoice_number' => 'FAC-DEC-1',
                'amount' => '586.250',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
                'inventory_items' => [
                    [
                        'product_id' => $arroz->id,
                        'purchase_unit' => 'gramo',
                        'quantity' => '25000',
                        'pack_size' => 1,
                        'unit_cost' => '23,45',
                        'line_total' => '586250',
                    ],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $arroz->refresh();
        $this->assertEquals(25000.0, (float) $arroz->stock);
        $this->assertEquals(23.45, (float) $arroz->precio_compra);
    }

    public function test_invoice_summary_edit_and_delete_safely_reconcile_inventory_and_kardex(): void
    {
        $admin = $this->makeUser(Role::ROLE_ADMIN);

        $catInsumo = Category::create([
            'name' => 'Insumos Cocina',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $carne = Product::create([
            'sku' => 'INS-CRN-ED',
            'nombre' => 'Carne Edicion',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 1000,
            'precio_compra' => 20,
            'activo' => true,
        ]);

        $sup = Supplier::create(['name' => 'Distribuidora SurtiPrueba', 'nit' => '900111222']);

        // 1. Crear factura de compra (+3 kg = +3000g -> stock = 4000g)
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'supplier_id' => $sup->id,
                'invoice_number' => 'INV-ED-100',
                'amount' => '75000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
                'inventory_items' => [
                    [
                        'product_id' => $carne->id,
                        'purchase_unit' => 'kilo',
                        'quantity' => 3,
                        'pack_size' => 1,
                        'unit_cost' => 25000,
                        'line_total' => 75000,
                    ],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $expense = Expense::where('invoice_number', 'INV-ED-100')->firstOrFail();
        $carne->refresh();
        $this->assertEquals(4000.0, (float) $carne->stock);

        // 2. Verificar Resumen en /expenses (filtro type=inventory), /expenses/{id} y /expenses/{id}/edit
        $this->actingAs($admin)
            ->get(route('expenses.index', ['type' => 'inventory']))
            ->assertOk()
            ->assertSee('INV-ED-100')
            ->assertSee('Carne Edicion');

        $this->actingAs($admin)
            ->get(route('expenses.show', $expense))
            ->assertOk()
            ->assertSee('Productos Ingresados al Inventario')
            ->assertSee('Carne Edicion');

        $this->actingAs($admin)
            ->get(route('expenses.edit', $expense))
            ->assertOk()
            ->assertSee('INV-ED-100')
            ->assertSee('Carne Edicion');

        // 3. Editar factura (ej. nos equivocamos: eran 2 kg a $26.000 = $52.000)
        // Debe revertir +3000g anteriores y aplicar +2000g nuevos -> stock = 3000g (1000 + 2000)
        $this->actingAs($admin)
            ->put(route('expenses.update', $expense), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'supplier_id' => $sup->id,
                'invoice_number' => 'INV-ED-100',
                'amount' => '52000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
                'inventory_items' => [
                    [
                        'product_id' => $carne->id,
                        'purchase_unit' => 'kilo',
                        'quantity' => 2,
                        'pack_size' => 1,
                        'unit_cost' => 26000,
                        'line_total' => 52000,
                    ],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $expense->refresh();
        $carne->refresh();
        $this->assertEquals(52000.0, (float) $expense->amount);
        $this->assertEquals(3000.0, (float) $carne->stock);
        $this->assertEquals(26.0, (float) $carne->precio_compra);

        // Validar que el Kardex sigue 100% cuadrado
        $kardex = app(InventoryKardexService::class)->buildKardex(['period' => 'day']);
        $row = $kardex['rows']->firstWhere('product_id', $carne->id);
        $this->assertNotNull($row);
        $this->assertTrue($row['audit_ok']);
        $this->assertEquals(3000.0, (float) $row['stock_actual']);

        // 4. Eliminar factura completa -> debe revertir los 2000g vigentes -> stock regresa exacto a 1000g
        $this->actingAs($admin)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
        $carne->refresh();
        $this->assertEquals(1000.0, (float) $carne->stock);

        // 5. Crear otra factura, consumirla casi toda, y validar que NO permite eliminarla porque ya se vendió/consumió
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'invoice_mode' => 'inventory',
                'category' => 'merchandise',
                'supplier_id' => $sup->id,
                'invoice_number' => 'INV-CONS-200',
                'amount' => '25000',
                'issue_date' => now()->toDateString(),
                'status' => 'paid',
                'payment_method' => 'cash',
                'inventory_items' => [
                    [
                        'product_id' => $carne->id,
                        'purchase_unit' => 'kilo',
                        'quantity' => 1,
                        'pack_size' => 1,
                        'unit_cost' => 25000,
                        'line_total' => 25000,
                    ],
                ],
            ])
            ->assertRedirect(route('expenses.index'));

        $consumedExpense = Expense::where('invoice_number', 'INV-CONS-200')->firstOrFail();
        // Consumir 1500g (stock queda en 500g, pero factura metió 1000g -> ya no se pueden revertir 1000g)
        app(InventoryService::class)->registerMovement(
            $carne->fresh(),
            1500,
            InventoryMovement::TYPE_SALIDA_VENTA,
            'Venta consumo test',
            null,
            $admin
        );

        $this->actingAs($admin)
            ->delete(route('expenses.destroy', $consumedExpense))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('expenses', ['id' => $consumedExpense->id, 'deleted_at' => null]);
        $this->assertEquals(500.0, (float) $carne->fresh()->stock);
    }
}
