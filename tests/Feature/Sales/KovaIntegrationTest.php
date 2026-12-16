<?php

namespace Tests\Feature\Sales;

use App\Models\Category;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionIngredient;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetailOption;
use App\Models\User;
use App\Services\Sales\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class KovaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected string $validToken = 'kova_secret_test_token_2026';
    protected Category $categoria;
    protected Product $pollo;
    protected Product $platoFit;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.kova.enabled', true);
        Config::set('services.kova.token', $this->validToken);
        Config::set('services.print.enabled', true);

        $roleAdmin = Role::firstOrCreate(
            ['slug' => Role::ROLE_ADMIN],
            ['name' => 'Administrador']
        );

        User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin CaliFit',
            'email' => 'admin.kova@saborcalifit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->categoria = Category::firstOrCreate(
            ['slug' => 'platos-kova'],
            ['name' => 'Platos KOVA']
        );

        $this->pollo = Product::create([
            'sku' => 'INS-POLLO',
            'nombre' => 'Pechuga de Pollo',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'category_id' => $this->categoria->id,
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $this->platoFit = Product::create([
            'sku' => 'PLATO-FIT-01',
            'nombre' => 'Plato Fit Pollo',
            'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->categoria->id,
            'stock' => 0,
            'stock_minimo' => 0,
            'precio_compra' => 0,
            'precio_venta' => 24000,
            'activo' => true,
        ]);

        $recipe = Recipe::create([
            'producto_plato_id' => $this->platoFit->id,
            'nombre' => 'Receta Plato Fit Pollo',
            'activa' => true,
        ]);

        RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $this->pollo->id,
            'cantidad_por_porcion' => 200,
            'unidad' => 'GRAMO',
        ]);
    }

    public function test_endpoints_require_valid_kova_token(): void
    {
        $this->getJson('/api/integrations/kova/catalog')->assertStatus(401);
        $this->postJson('/api/integrations/kova/orders', [])->assertStatus(401);

        $this->getJson('/api/integrations/kova/catalog', ['X-Kova-Token' => 'wrong'])
            ->assertStatus(401);

        $this->getJson('/api/integrations/kova/catalog', ['X-Kova-Token' => $this->validToken])
            ->assertStatus(200)
            ->assertJsonPath('ok', true);
    }

    public function test_kova_order_deducts_inventory_without_printing_and_is_idempotent(): void
    {
        $payload = [
            'external_reference' => 'DOM-9001',
            'order_type' => 'delivery',
            'payment_method' => 'cash',
            'delivery_fee' => 4000,
            'customer_name' => 'Carlos Perez',
            'omit_unmapped_packaging' => true,
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 2],
                ['sku' => 'DESECHABLE', 'nombre' => 'Desechable', 'cantidad' => 2, 'tipo_item' => 'empaque'],
            ],
        ];

        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. Primera sincronización: descuenta 400g de Pollo (2 * 200g) y NO crea ningún PrintJob
        $res1 = $this->postJson('/api/integrations/kova/orders', $payload, $headers);
        $res1->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('skip_print', true)
            ->assertJsonPath('external_reference', 'DOM-9001');

        $this->assertEquals(600.0, (float) $this->pollo->fresh()->stock);
        $this->assertEquals(0, PrintJob::count(), 'KOVA no debe encolar impresión térmica en CaliFit-POS.');

        // 2. Reintento con mismo external_reference: idempotente, NO vuelve a descontar
        $res2 = $this->postJson('/api/integrations/kova/orders', $payload, $headers);
        $res2->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('idempotent', true);

        $this->assertEquals(600.0, (float) $this->pollo->fresh()->stock);

        // 3. Anulación desde KOVA: devuelve simétricamente los 400g de pollo
        $resCancel = $this->postJson('/api/integrations/kova/orders/DOM-9001/cancel', ['reason' => 'Cliente canceló'], $headers);
        $resCancel->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'cancelled');

        $this->assertEquals(1000.0, (float) $this->pollo->fresh()->stock);
        $this->assertDatabaseHas('sales', ['external_reference' => 'DOM-9001', 'status' => 'cancelled']);
    }

    public function test_kova_order_rejects_insufficient_stock_atomically(): void
    {
        $headers = ['X-Kova-Token' => $this->validToken];
        $res = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-9002',
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 10], // Requiere 2000g > 1000g
            ],
        ], $headers);

        $res->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertEquals(1000.0, (float) $this->pollo->fresh()->stock);
        $this->assertEquals(0, Sale::where('external_reference', 'DOM-9002')->count());
    }

    public function test_kova_order_with_selectable_options_deducts_exact_ingredients_and_reverts_atomically(): void
    {
        $arroz = Product::create([
            'sku' => 'INS-ARROZ', 'nombre' => 'Arroz Blanco', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 2000, 'stock_minimo' => 100, 'precio_compra' => 5, 'precio_venta' => 0, 'activo' => true,
        ]);
        $cerdo = Product::create([
            'sku' => 'INS-CERDO', 'nombre' => 'Lomo de Cerdo', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 100, 'precio_compra' => 22, 'precio_venta' => 0, 'activo' => true,
        ]);
        $frijoles = Product::create([
            'sku' => 'INS-FRIJOL', 'nombre' => 'Frijoles', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 100, 'precio_compra' => 10, 'precio_venta' => 0, 'activo' => true,
        ]);
        $lentejas = Product::create([
            'sku' => 'INS-LENTEJA', 'nombre' => 'Lentejas', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 100, 'precio_compra' => 9, 'precio_venta' => 0, 'activo' => true,
        ]);

        $ejecutivo = Product::create([
            'sku' => 'PLAT-EJECUTIVO', 'nombre' => 'Almuerzo Ejecutivo', 'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD', 'category_id' => $this->categoria->id,
            'stock' => 0, 'stock_minimo' => 0, 'precio_compra' => 0, 'precio_venta' => 18000, 'activo' => true,
        ]);

        // Receta base fija: 150g de arroz siempre
        $recetaEjec = Recipe::create(['producto_plato_id' => $ejecutivo->id, 'nombre' => 'Base Ejecutivo', 'activa' => true]);
        RecipeItem::create(['receta_id' => $recetaEjec->id, 'ingrediente_id' => $arroz->id, 'cantidad_por_porcion' => 150, 'unidad' => 'GRAMO']);

        // Grupo 1: Proteína (Pollo vs Cerdo con $2.000 extra)
        $gProteina = ProductOptionGroup::create(['product_id' => $ejecutivo->id, 'nombre' => 'Proteína', 'requerido' => true, 'orden' => 0]);
        $optPollo = ProductOption::create(['group_id' => $gProteina->id, 'nombre' => 'Pollo', 'precio_extra' => 0, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optPollo->id, 'ingrediente_id' => $this->pollo->id, 'cantidad_por_porcion' => 150, 'unidad' => 'GRAMO']);

        $optCerdo = ProductOption::create(['group_id' => $gProteina->id, 'nombre' => 'Cerdo', 'precio_extra' => 2000, 'activo' => true, 'orden' => 1]);
        ProductOptionIngredient::create(['option_id' => $optCerdo->id, 'ingrediente_id' => $cerdo->id, 'cantidad_por_porcion' => 160, 'unidad' => 'GRAMO']);

        // Grupo 2: Grano (Frijoles vs Lentejas)
        $gGrano = ProductOptionGroup::create(['product_id' => $ejecutivo->id, 'nombre' => 'Grano', 'requerido' => true, 'orden' => 1]);
        $optFrijol = ProductOption::create(['group_id' => $gGrano->id, 'nombre' => 'Frijoles', 'precio_extra' => 0, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optFrijol->id, 'ingrediente_id' => $frijoles->id, 'cantidad_por_porcion' => 120, 'unidad' => 'GRAMO']);

        $optLenteja = ProductOption::create(['group_id' => $gGrano->id, 'nombre' => 'Lentejas', 'precio_extra' => 0, 'activo' => true, 'orden' => 1]);
        ProductOptionIngredient::create(['option_id' => $optLenteja->id, 'ingrediente_id' => $lentejas->id, 'cantidad_por_porcion' => 130, 'unidad' => 'GRAMO']);

        $headers = ['X-Kova-Token' => $this->validToken];

        // 0. Verificar exposición en /catalog
        $this->getJson('/api/integrations/kova/catalog', $headers)
            ->assertStatus(200)
            ->assertJsonFragment(['nombre' => 'Proteína'])
            ->assertJsonFragment(['nombre' => 'Lentejas']);

        // 1. Pedido KOVA #1 con notas ("Proteína: Pollo | Grano: Lentejas")
        $res1 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-OPT-1',
            'items' => [[
                'sku' => 'PLAT-EJECUTIVO',
                'nombre' => 'Almuerzo Ejecutivo',
                'cantidad' => 1,
                'notas' => 'Proteína: Pollo | Grano: Lentejas',
            ]],
        ], $headers);
        $res1->assertStatus(201)->assertJsonPath('skip_print', true);

        $this->assertEquals(1850.0, (float) $arroz->fresh()->stock);
        $this->assertEquals(850.0, (float) $this->pollo->fresh()->stock);
        $this->assertEquals(870.0, (float) $lentejas->fresh()->stock);
        $this->assertEquals(1000.0, (float) $cerdo->fresh()->stock);
        $this->assertEquals(1000.0, (float) $frijoles->fresh()->stock);
        $this->assertEquals(0, PrintJob::count());

        // 2. Pedido KOVA #2 con selected_options (["Cerdo", "Frijoles"]) x2 -> incluye +$4.000 extra
        $res2 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-OPT-2',
            'items' => [[
                'sku' => 'PLAT-EJECUTIVO',
                'nombre' => 'Almuerzo Ejecutivo',
                'cantidad' => 2,
                'selected_options' => ['Cerdo', 'Frijoles'],
            ]],
        ], $headers);
        $res2->assertStatus(201);

        $sale2 = Sale::where('external_reference', 'DOM-OPT-2')->firstOrFail();
        $this->assertEquals(40000.0, (float) $sale2->total); // 2 * (18000 + 2000)
        $this->assertEquals(2, SaleDetailOption::whereHas('saleDetail', fn ($q) => $q->where('sale_id', $sale2->id))->count());
        $this->assertEquals(1550.0, (float) $arroz->fresh()->stock); // 1850 - 300
        $this->assertEquals(680.0, (float) $cerdo->fresh()->stock);  // 1000 - 320
        $this->assertEquals(760.0, (float) $frijoles->fresh()->stock); // 1000 - 240

        // 3. Anulación de DOM-OPT-2 devuelve simétricamente arroz, cerdo y frijoles
        $this->postJson('/api/integrations/kova/orders/DOM-OPT-2/cancel', [], $headers)->assertStatus(200);
        $this->assertEquals(1850.0, (float) $arroz->fresh()->stock);
        $this->assertEquals(1000.0, (float) $cerdo->fresh()->stock);
        $this->assertEquals(1000.0, (float) $frijoles->fresh()->stock);

        // 4. Venta directa desde SaleService con opción (verifica POS + snapshots aunque cambien opciones)
        $seller = User::first();
        $posSale = app(SaleService::class)->processSale([
            'order_type' => 'retail',
            'items' => [[
                'product_id' => $ejecutivo->id,
                'quantity' => 1,
                'options' => [$optCerdo->id, $optLenteja->id],
            ]],
            'payments' => [['method' => 'cash', 'amount' => 20000]],
        ], $seller);

        $this->assertEquals(20000.0, (float) $posSale->total);
        $this->assertEquals(840.0, (float) $cerdo->fresh()->stock);
        $this->assertEquals(740.0, (float) $lentejas->fresh()->stock);
    }

    public function test_kova_order_with_zero_pos_price_and_empty_base_recipe_options_deducts_ingredients(): void
    {
        $whey = Product::create([
            'sku' => 'INS-WHEY-BAT', 'nombre' => 'Proteina Whey Batido', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 50, 'precio_compra' => 120, 'precio_venta' => 0, 'activo' => true,
        ]);

        // Plato creado en CaliFit con precio_venta = 0 y receta base vacía (solo opciones)
        $batido = Product::create([
            'sku' => 'BAT-002', 'nombre' => 'Batido', 'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD', 'category_id' => $this->categoria->id,
            'stock' => 0, 'stock_minimo' => 1, 'precio_compra' => 0, 'precio_venta' => 0, 'activo' => true,
        ]);

        Recipe::create(['producto_plato_id' => $batido->id, 'nombre' => 'Receta Batido', 'activa' => true]);

        $gBatido = ProductOptionGroup::create(['product_id' => $batido->id, 'nombre' => 'ELIGA SU BATIDO', 'requerido' => true, 'orden' => 0]);
        $optProt = ProductOption::create(['group_id' => $gBatido->id, 'nombre' => 'PROTEINA', 'precio_extra' => 0, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optProt->id, 'ingrediente_id' => $whey->id, 'cantidad_por_porcion' => 70, 'unidad' => 'GRAMO']);

        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. KOVA envía precio 10000 para Batido que tenía precio 0 en CaliFit
        $res1 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-BAT-10000',
            'order_type' => 'takeout',
            'items' => [[
                'sku' => 'BAT-002',
                'nombre' => 'Batido Proteina',
                'cantidad' => 1,
                'precio' => 10000,
                'notas' => 'Proteína: PROTEINA',
            ]],
        ], $headers);

        $res1->assertStatus(201)->assertJsonPath('ok', true);
        $this->assertEquals(930.0, (float) $whey->fresh()->stock);

        // 2. KOVA incluso envía sin precio (total $0) -> igual descuenta los 70g atómicamente
        $res2 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-BAT-0',
            'order_type' => 'takeout',
            'items' => [[
                'sku' => 'BAT-002',
                'nombre' => 'Batido Proteina',
                'cantidad' => 1,
                'precio' => 0,
                'selected_options' => ['PROTEINA'],
            ]],
        ], $headers);

        $res2->assertStatus(201)->assertJsonPath('ok', true);
        $this->assertEquals(860.0, (float) $whey->fresh()->stock);
    }

    public function test_catalog_exposes_category_disposable_rule_and_excludes_raw_insumos(): void
    {
        $catBatidos = Category::firstOrCreate(['slug' => 'batidos'], ['name' => 'Batidos', 'is_active' => true]);
        $catBebidas = Category::firstOrCreate(['slug' => 'bebidas'], ['name' => 'Bebidas', 'is_active' => true]);

        Product::create([
            'sku' => 'BAT-WHEY-01', 'nombre' => 'Batido Fit Chocolate', 'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD', 'category_id' => $catBatidos->id,
            'stock' => 20, 'stock_minimo' => 2, 'precio_compra' => 4000, 'precio_venta' => 12000, 'activo' => true,
        ]);

        Product::create([
            'sku' => 'AGUA-01', 'nombre' => 'Agua Cristal 600ml', 'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD', 'category_id' => $catBebidas->id,
            'stock' => 20, 'stock_minimo' => 2, 'precio_compra' => 1000, 'precio_venta' => 3000, 'activo' => true,
        ]);

        Product::create([
            'sku' => 'PROT-TARRO-01', 'nombre' => 'Proteina Gold Standard', 'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD', 'category_id' => $catBebidas->id,
            'stock' => 10, 'stock_minimo' => 1, 'precio_compra' => 120000, 'precio_venta' => 180000, 'activo' => true,
        ]);

        $headers = ['X-Kova-Token' => $this->validToken];
        $res = $this->getJson('/api/integrations/kova/catalog', $headers)->assertStatus(200);

        $products = collect($res->json('products'));
        // No expone materia prima INSUMO
        $this->assertNull($products->firstWhere('sku', 'INS-POLLO'));
        // Comida y categoría Batidos sí cobran desechable
        $this->assertTrue($products->firstWhere('sku', 'PLATO-FIT-01')['requiere_desechable']);
        $this->assertTrue($products->firstWhere('sku', 'BAT-WHEY-01')['requiere_desechable']);
        // Agua y Proteína sellada NO cobran desechable
        $this->assertFalse($products->firstWhere('sku', 'AGUA-01')['requiere_desechable']);
        $this->assertFalse($products->firstWhere('sku', 'PROT-TARRO-01')['requiere_desechable']);

        // Validar packaging_fee guardado en venta
        $saleRes = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-PACK-2000',
            'order_type' => 'takeout',
            'packaging_fee' => 2000,
            'items' => [[
                'sku' => 'PLATO-FIT-01',
                'nombre' => 'Plato Fit Pollo',
                'cantidad' => 1,
            ]],
        ], $headers)->assertStatus(201);

        $sale = Sale::findOrFail($saleRes->json('sale_id'));
        $this->assertEquals(2000.0, (float) $sale->packaging_fee);
        $this->assertEquals(26000.0, (float) $sale->total);
    }

    public function test_endpoints_enforce_kova_allowed_empresa_id_for_multitenant_isolation(): void
    {
        Config::set('services.kova.empresa_id', '16');

        $this->getJson('/api/integrations/kova/catalog', [
            'X-Kova-Token' => $this->validToken,
            'X-Kova-Empresa-Id' => '99',
        ])->assertStatus(403)->assertJsonPath('ok', false);

        $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-ISO-99',
            'order_type' => 'delivery',
            'items' => [['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1]],
        ], [
            'X-Kova-Token' => $this->validToken,
            'X-Kova-Empresa-Id' => '99',
        ])->assertStatus(403)->assertJsonPath('ok', false);

        $this->getJson('/api/integrations/kova/catalog', [
            'X-Kova-Token' => $this->validToken,
            'X-Kova-Empresa-Id' => '16',
        ])->assertStatus(200)->assertJsonPath('ok', true);
    }

    public function test_endpoints_return_403_json_when_kova_integration_is_disabled(): void
    {
        Config::set('services.kova.enabled', false);

        $this->getJson('/api/integrations/kova/catalog', [
            'X-Kova-Token' => $this->validToken,
        ])->assertStatus(403)->assertJsonPath('ok', false);
    }

    public function test_missing_system_user_email_logs_warning_and_falls_back_cleanly(): void
    {
        Config::set('services.kova.system_user_email', 'inexistente@califit.local');
        \Illuminate\Support\Facades\Log::spy();

        $res = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-FALLBACK-USER',
            'order_type' => 'delivery',
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1],
            ],
        ], ['X-Kova-Token' => $this->validToken]);

        $res->assertStatus(201)->assertJsonPath('ok', true);
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $msg) => str_contains($msg, 'KOVA_SYSTEM_USER_EMAIL'))
            ->atLeast()->once();
    }

    public function test_kova_table_order_prints_kitchen_comanda_without_deducting_stock_until_pos_settle(): void
    {
        $mesa = \App\Models\RestaurantTable::create([
            'name' => 'Mesa 1',
            'number' => 1,
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $headers = ['X-Kova-Token' => $this->validToken];
        $res = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'MESA-KOVA-01',
            'order_type' => 'table',
            'table_id' => $mesa->id,
            'customer_name' => 'Juan Kova',
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1],
            ],
        ], $headers);

        $res->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'table')
            ->assertJsonPath('inventory_deducted', false);

        // Stock NO se descuenta todavía (sigue en 1000g)
        $this->assertEquals(1000.0, (float) $this->pollo->fresh()->stock);
        // Comanda de cocina encolada en print_jobs
        $this->assertEquals(1, PrintJob::where('tipo', 'comanda')->count());
        // Estado consultable vía endpoint /status
        $this->getJson('/api/integrations/kova/orders/MESA-KOVA-01/status', $headers)
            ->assertStatus(200)
            ->assertJsonPath('mode', 'table')
            ->assertJsonPath('table_id', $mesa->id);
    }

    public function test_kova_catalog_exposes_protein_compatibility_and_rejects_mismatched_agrandado(): void
    {
        $resInsumo = Product::create([
            'sku' => 'INS-RES-KOVA',
            'nombre' => 'Carne de Res Magra',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'category_id' => $this->categoria->id,
            'stock' => 5000,
            'stock_minimo' => 100,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $grpProt = ProductOptionGroup::create([
            'product_id' => $this->platoFit->id,
            'nombre' => 'Proteína',
            'requerido' => true,
        ]);
        $optRes = ProductOption::create(['group_id' => $grpProt->id, 'nombre' => 'Filete de Res Encebollada', 'precio_extra' => 0]);
        $optPollo = ProductOption::create(['group_id' => $grpProt->id, 'nombre' => 'Filete de Pollo', 'precio_extra' => 0]);
        ProductOptionIngredient::create(['option_id' => $optRes->id, 'ingrediente_id' => $resInsumo->id, 'cantidad_por_porcion' => 120, 'unidad' => 'GRAMO']);
        ProductOptionIngredient::create(['option_id' => $optPollo->id, 'ingrediente_id' => $this->pollo->id, 'cantidad_por_porcion' => 120, 'unidad' => 'GRAMO']);

        $grpAgrand = ProductOptionGroup::create([
            'product_id' => $this->platoFit->id,
            'nombre' => 'Agranda Tu Proteina',
            'requerido' => false,
            'replaces_group_id' => $grpProt->id,
        ]);
        $optAgRes = ProductOption::create(['group_id' => $grpAgrand->id, 'nombre' => 'Res', 'precio_extra' => 9000]);
        $optAgPollo = ProductOption::create(['group_id' => $grpAgrand->id, 'nombre' => 'Pollo', 'precio_extra' => 5000]);
        ProductOptionIngredient::create(['option_id' => $optAgRes->id, 'ingrediente_id' => $resInsumo->id, 'cantidad_por_porcion' => 200, 'unidad' => 'GRAMO']);
        ProductOptionIngredient::create(['option_id' => $optAgPollo->id, 'ingrediente_id' => $this->pollo->id, 'cantidad_por_porcion' => 200, 'unidad' => 'GRAMO']);

        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. Catálogo expone replaces_group_title y compatible_base_options
        $catResp = $this->getJson('/api/integrations/kova/catalog', $headers)->assertOk();
        $platoCat = collect($catResp->json('products'))->firstWhere('sku', 'PLATO-FIT-01');
        $repCat = collect($platoCat['option_groups'])->firstWhere('nombre', 'Agranda Tu Proteina');
        $this->assertEquals('Proteína', $repCat['replaces_group_title']);
        $agPolloCat = collect($repCat['options'])->firstWhere('nombre', 'Pollo');
        $agResCat = collect($repCat['options'])->firstWhere('nombre', 'Res');
        $this->assertEquals(['Filete de Pollo'], $agPolloCat['compatible_base_options']);
        $this->assertEquals(['Filete de Res Encebollada'], $agResCat['compatible_base_options']);

        // 2. Pedido con Res + Agranda Pollo debe ser rechazado (422)
        $badOrder = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-BAD-AGRAND',
            'order_type' => 'delivery',
            'items' => [[
                'sku' => 'PLATO-FIT-01',
                'nombre' => 'Plato Fit Pollo',
                'cantidad' => 1,
                'precio' => 29000,
                'selected_options' => ['Proteína: Filete de Res Encebollada', 'Agranda Tu Proteina: Pollo'],
            ]],
        ], $headers);
        $badOrder->assertStatus(422);

        // 3. Pedido SOLO con Res (sin agrandado) NO debe empatar falsamente Agranda Tu Proteina: Res ni cobrar +9000
        $plainOrder = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-RES-SIN-AGRAND',
            'order_type' => 'delivery',
            'items' => [[
                'sku' => 'PLATO-FIT-01',
                'nombre' => 'Plato Fit Pollo',
                'cantidad' => 1,
                'precio' => 24000,
                'selected_options' => ['Proteína: Filete de Res Encebollada'],
                'notas' => 'Proteína: Filete de Res Encebollada',
            ]],
        ], $headers);
        $plainOrder->assertStatus(201);
        $sale = Sale::latest('id')->first();
        $this->assertEquals(24000.0, (float) $sale->total);

        // 4. Pedido coherente Res + Agranda Res sí pasa (201) y descuenta 200g de Res (NO 120 + 200)
        $goodOrder = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-RES-CON-AGRAND',
            'order_type' => 'delivery',
            'items' => [[
                'sku' => 'PLATO-FIT-01',
                'nombre' => 'Plato Fit Pollo',
                'cantidad' => 1,
                'precio' => 33000,
                'selected_options' => ['Proteína: Filete de Res Encebollada', 'Agranda Tu Proteina: Res'],
                'notas' => 'Proteína: Filete de Res Encebollada | Agranda Tu Proteina: Res',
            ]],
        ], $headers);
        $goodOrder->assertStatus(201);
        // Stock inicial 5000g - 120g (plainOrder) - 200g (goodOrder) = 4680g
        $this->assertEquals(4680.0, (float) $resInsumo->fresh()->stock);
    }

    public function test_kova_appended_table_batch_status_resolves_parent_order_status(): void
    {
        $mesa = \App\Models\RestaurantTable::create([
            'name' => 'Mesa 3',
            'number' => 3,
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $headers = ['X-Kova-Token' => $this->validToken];

        $first = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-1072',
            'order_type' => 'table',
            'table_id' => $mesa->id,
            'customer_name' => 'Andres',
            'items' => [['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1]],
        ], $headers)->assertStatus(201);

        $orderNumber = $first->json('order_number');

        $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-1073',
            'order_type' => 'table',
            'table_id' => $mesa->id,
            'append_to_existing_table' => true,
            'customer_name' => 'Andres',
            'items' => [['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1]],
        ], $headers)->assertStatus(201)->assertJsonPath('order_number', $orderNumber);

        $order = \App\Models\RestaurantOrder::where('order_number', $orderNumber)->firstOrFail();
        $order->update(['status' => 'closed', 'closed_at' => now()]);
        $mesa->update(['status' => 'available']);

        $this->getJson('/api/integrations/kova/orders/DOM-1073/status', $headers)
            ->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('status', 'closed')
            ->assertJsonPath('order_number', $orderNumber);

        $this->getJson('/api/integrations/kova/orders/DOM-UNKNOWN-999/status?order_number=' . urlencode($orderNumber), $headers)
            ->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('status', 'closed');
    }

    public function test_desechable_product_deducts_stock_on_delivery_orders_without_double_charging(): void
    {
        $desechable = Product::create([
            'sku'            => 'INS-DES-01',
            'nombre'         => 'Desechable',
            'tipo_producto'  => 'INSUMO',
            'tipo'           => 'insumo',
            'controla_stock' => true,
            'unidad_base'    => 'UNIDAD',
            'category_id'    => $this->categoria->id,
            'stock'          => 50,
            'stock_minimo'   => 5,
            'precio_venta'   => 0,
            'activo'         => true,
        ]);

        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. Pedido KOVA con ítem explícito de empaque ('Desechable (Comida / Batidos)') y packaging_fee
        $res1 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference'      => 'DOM-DES-01',
            'order_type'              => 'delivery',
            'omit_unmapped_packaging' => true,
            'delivery_fee'            => 4000,
            'packaging_fee'           => 4000,
            'items'                   => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 2, 'precio' => 24000],
                ['sku' => 'DESECHABLE', 'nombre' => 'Desechable (Comida / Batidos)', 'cantidad' => 2, 'precio' => 2000, 'tipo_item' => 'empaque'],
            ],
        ], $headers)->assertStatus(201);

        $sale1 = Sale::findOrFail($res1->json('sale_id'));
        $this->assertEquals(56000.0, (float) $sale1->total);
        $this->assertEquals(48.0, (float) $desechable->fresh()->stock);

        // 2. Pedido KOVA sin ítem empaque explícito: sigue descontando 1 unidad de Desechable al costo $0
        $res2 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-DES-02',
            'order_type'         => 'delivery',
            'items'              => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1, 'precio' => 24000],
            ],
        ], $headers)->assertStatus(201);

        $sale2 = Sale::findOrFail($res2->json('sale_id'));
        $this->assertEquals(24000.0, (float) $sale2->total);
        $this->assertEquals(47.0, (float) $desechable->fresh()->stock);

        // 3. Pedido en Mesa NO descuenta Desechable
        $mesa = \App\Models\RestaurantTable::create([
            'name' => 'Mesa 5', 'number' => 5, 'capacity' => 4, 'status' => 'available', 'is_active' => true,
        ]);
        $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'MESA-DES-01',
            'order_type'         => 'table',
            'table_id'           => $mesa->id,
            'items'              => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1],
            ],
        ], $headers)->assertStatus(201);
        $this->assertEquals(47.0, (float) $desechable->fresh()->stock);

        // 4. Catálogo expone disposable_product con su SKU real para sincronización automática
        $catRes = $this->getJson('/api/integrations/kova/catalog', $headers)->assertStatus(200);
        $this->assertSame('INS-DES-01', $catRes->json('disposable_product.sku'));

        // 5. Modo "valor único por domicilio" usando SKU explícito configurado (disposable_sku)
        $customEmpaque = Product::create([
            'sku'            => 'INS-021',
            'nombre'         => 'Porta Comidas Especial',
            'tipo_producto'  => 'INSUMO',
            'tipo'           => 'insumo',
            'controla_stock' => true,
            'unidad_base'    => 'UNIDAD',
            'category_id'    => $this->categoria->id,
            'stock'          => 20,
            'stock_minimo'   => 2,
            'precio_venta'   => 2000,
            'activo'         => true,
        ]);

        $res3 = $this->postJson('/api/integrations/kova/orders', [
            'external_reference'      => 'DOM-DES-03',
            'order_type'              => 'delivery',
            'disposable_sku'          => 'INS-021',
            'omit_unmapped_packaging' => true,
            'delivery_fee'            => 0,
            'packaging_fee'           => 3000,
            'items'                   => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 2, 'precio' => 24000],
                ['sku' => 'INS-021', 'nombre' => 'Desechable (Domicilio Completo)', 'cantidad' => 1, 'precio' => 3000, 'tipo_item' => 'empaque'],
            ],
        ], $headers)->assertStatus(201);

        $sale3 = Sale::with('details')->findOrFail($res3->json('sale_id'));
        $this->assertEquals(51000.0, (float) $sale3->total);
        $this->assertEquals(0.0, (float) $sale3->packaging_fee);
        $this->assertEquals(19.0, (float) $customEmpaque->fresh()->stock);
        $detailEmp = $sale3->details->firstWhere('product_id', $customEmpaque->id);
        $this->assertNotNull($detailEmp);
        $this->assertEquals(3000.0, (float) $detailEmp->unit_price);
        $this->assertEquals(1.0, (float) $detailEmp->quantity);
    }

    public function test_kova_order_status_enforces_auth_returns_404_when_missing_and_catalog_exposes_replaces_group_id(): void
    {
        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. Requiere token válido (401)
        $this->getJson('/api/integrations/kova/orders/NO-EXISTE/status')->assertStatus(401);

        // 2. Referencia inexistente retorna 404 JSON limpio
        $this->getJson('/api/integrations/kova/orders/NO-EXISTE-999/status', $headers)
            ->assertStatus(404)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('found', false);

        // 3. Consulta estado de venta directa (sales.external_reference)
        $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-STATUS-01',
            'order_type' => 'delivery',
            'items' => [['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 1]],
        ], $headers)->assertStatus(201);

        $this->getJson('/api/integrations/kova/orders/DOM-STATUS-01/status', $headers)
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('found', true)
            ->assertJsonPath('mode', 'sale')
            ->assertJsonPath('status', 'closed');

        // 4. /catalog expone replaces_group_id en option_groups
        $plato = Product::where('sku', 'PLATO-FIT-01')->firstOrFail();
        $grpBase = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Proteína Base',
            'requerido' => true,
            'orden' => 0,
        ]);
        $grpAgr = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Agrandado',
            'requerido' => false,
            'replaces_group_id' => $grpBase->id,
            'orden' => 1,
        ]);

        $catRes = $this->getJson('/api/integrations/kova/catalog', $headers)->assertStatus(200);
        $platoData = collect($catRes->json('products'))->firstWhere('sku', 'PLATO-FIT-01');
        $agrData = collect($platoData['option_groups'])->firstWhere('id', $grpAgr->id);
        $this->assertEquals($grpBase->id, $agrData['replaces_group_id']);
    }
}
