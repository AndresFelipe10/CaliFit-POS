<?php

namespace Tests\Feature;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionIngredient;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RestaurantOrder;
use App\Models\RestaurantOrderItem;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\Printing\EscPosTicketBuilder;
use App\Services\Restaurant\RestaurantOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditOptionsPricingAndUxTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['slug' => Role::ROLE_ADMIN], ['name' => 'Administrador']);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_non_kova_table_prints_options_and_charges_option_extras_everywhere(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Insumos Cocina Test',
            'tipo' => 'insumo',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $catPlato = Category::create([
            'name' => 'Desayunos Test',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $huevo = Product::create([
            'sku' => 'INS-HUEVO-1',
            'nombre' => 'Huevo Unidad',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catInsumo->id,
            'stock' => 100,
            'stock_minimo' => 5,
            'precio_compra' => 500,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $desayuno = Product::create([
            'sku' => 'PLT-DESAYUNO-1',
            'nombre' => 'Desayuno Especial',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'stock' => 0,
            'precio_venta' => 10000,
            'activo' => true,
        ]);

        $groupHuevos = ProductOptionGroup::create([
            'product_id' => $desayuno->id,
            'nombre' => 'Preparación de Huevos',
            'requerido' => true,
            'orden' => 0,
        ]);

        $optRevueltos = ProductOption::create([
            'group_id' => $groupHuevos->id,
            'nombre' => 'Revueltos',
            'precio_extra' => 5000,
            'activo' => true,
            'orden' => 0,
        ]);

        ProductOptionIngredient::create([
            'option_id' => $optRevueltos->id,
            'ingrediente_id' => $huevo->id,
            'cantidad_por_porcion' => 2,
            'unidad' => 'UNIDAD',
        ]);

        $groupAcomp = ProductOptionGroup::create([
            'product_id' => $desayuno->id,
            'nombre' => 'Acompañamiento',
            'requerido' => true,
            'orden' => 1,
        ]);

        $optArroz = ProductOption::create([
            'group_id' => $groupAcomp->id,
            'nombre' => 'Con Arroz',
            'precio_extra' => 0,
            'activo' => true,
            'orden' => 0,
        ]);

        $mesa = RestaurantTable::create([
            'name' => 'Mesa 10 Manual',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Cliente Fiado Test',
            'document' => '1099887766',
            'phone' => '3105551234',
            'is_active' => true,
        ]);

        // 1. Abrir mesa manual (NO KOVA) con 2 unidades de Desayuno ($10.000 + $5.000 = $15.000 c/u -> $30.000 total)
        $openPayload = json_encode([
            [
                'product_id' => $desayuno->id,
                'quantity' => 2,
                'options' => [$optRevueltos->id, $optArroz->id],
                'additions' => [],
                'notes' => 'Bien caliente',
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('restaurant.orders.open', $mesa), [
                'guest_count' => 2,
                'waiter_name' => 'Carlos',
                'items' => $openPayload,
            ])
            ->assertRedirect();

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::with(['items.options', 'table'])->where('table_id', $mesa->id)->firstOrFail();
        $this->assertEquals(30000.00, (float) $order->subtotal);
        $this->assertEquals(30000.00, (float) $order->total);

        /** @var RestaurantOrderItem $orderItem */
        $orderItem = $order->items->firstOrFail();
        $this->assertCount(2, $orderItem->options);

        // 2. Comanda HTML y térmica 80mm deben imprimir selecciones ("Revueltos" y "Con Arroz")
        $this->actingAs($admin)
            ->get(route('prints.orders.kitchen', ['order' => $order, 'batch' => 1]))
            ->assertOk()
            ->assertSee('Desayuno Especial')
            ->assertSee('Revueltos')
            ->assertSee('Con Arroz');

        $builder = app(EscPosTicketBuilder::class);
        $comandaDecoded = base64_decode($builder->comanda($order, 1, false));
        $this->assertStringContainsString('CON QUE VA:', $comandaDecoded);
        $this->assertStringContainsString('Revueltos', $comandaDecoded);
        $this->assertStringContainsString('Con Arroz', $comandaDecoded);

        // 3. Pre-cuenta HTML y 80mm deben mostrar opciones e incluir los $5.000 extra por unidad ($30.000)
        $this->actingAs($admin)
            ->get(route('prints.orders.pre-bill', $order))
            ->assertOk()
            ->assertSee('Revueltos')
            ->assertSee('10.000')
            ->assertSee('30.000');

        $precuentaFullDecoded = base64_decode($builder->precuenta($order));
        $this->assertStringContainsString('Revueltos', $precuentaFullDecoded);
        $this->assertStringContainsString('$30.000', $precuentaFullDecoded);

        // 4. División de Cuenta por Platos debe calcular cada unidad en $15.000 (Base $10.000 + Opción $5.000)
        $orderService = app(RestaurantOrderService::class);
        $splitRows = $orderService->buildSplitUnitsViewData($order);
        $this->assertCount(2, $splitRows);
        $this->assertEquals(15000.00, $splitRows[0]['subtotal']);
        $this->assertEquals(15000.00, $splitRows[0]['unit_price']);
        $this->assertEquals(5000.00, $splitRows[0]['options_extra_price']);
        $this->assertCount(2, $splitRows[0]['options']);

        // 5. Cobro individual de 1 unidad por $15.000 en efectivo
        $this->actingAs($admin)
            ->postJson(route('restaurant.orders.split-settle', $order), [
                'split_type' => 'items',
                'items' => [
                    [
                        'item_id' => $orderItem->id,
                        'quantity' => 1,
                        'additions' => [],
                    ],
                ],
                'payments' => [
                    ['method' => 'cash', 'amount' => 15000, 'cash_received' => 15000],
                ],
                'print_receipt' => false,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_order_closed' => false,
                'remaining_total' => 15000.0,
            ]);

        $order->refresh();
        $order->load(['items.options', 'splits']);
        // Bug crítico corregido: el saldo pendiente tras pagar 1 de 2 unidades debe incluir el +$5.000 ($15.000, NO $10.000)
        $this->assertEquals(15000.00, (float) $order->subtotal);
        $this->assertEquals(15000.00, (float) $order->total);

        // 6. Pre-cuenta parcial por la unidad restante también debe sumar $15.000 e incluir la opción
        $selectionJson = json_encode([['item_id' => $orderItem->id, 'quantity' => 1]]);
        $this->actingAs($admin)
            ->get(route('restaurant.orders.pre-bill-partial', ['order' => $order, 'selection' => $selectionJson]))
            ->assertOk()
            ->assertSee('Revueltos')
            ->assertSee('15.000');

        $virtualPartial = $orderService->buildVirtualItemsForPreBill($order, [['item_id' => $orderItem->id, 'quantity' => 1]]);
        $partialEscPos = base64_decode($builder->precuenta($order, $virtualPartial));
        $this->assertStringContainsString('Revueltos', $partialEscPos);
        $this->assertStringContainsString('$15.000', $partialEscPos);

        // 7. Liquidación de la unidad restante bajo Crédito / Fiado debe registrar deuda de $15.000
        $resCredit = $this->actingAs($admin)
            ->postJson(route('restaurant.orders.split-settle', $order), [
                'split_type' => 'items',
                'is_credit' => true,
                'customer_id' => $customer->id,
                'items' => [
                    [
                        'item_id' => $orderItem->id,
                        'quantity' => 1,
                        'additions' => [],
                    ],
                ],
                'print_receipt' => false,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_credit' => true,
                'is_order_closed' => true,
            ]);

        $creditSaleId = $resCredit->json('sale_id');
        $creditSale = Sale::findOrFail($creditSaleId);
        $this->assertEquals(15000.00, (float) $creditSale->total);
        $this->assertTrue($creditSale->is_credit);
    }

    public function test_additions_and_recipes_search_and_safe_deletion(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Insumos Receta',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $catPlato = Category::create([
            'name' => 'Platos Carta',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $pollo = Product::create([
            'sku' => 'INS-POLLO-TST',
            'nombre' => 'Pechuga Especial Test',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 5000,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLT-BOWL-TST',
            'nombre' => 'Bowl Proteico Test',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 22000,
            'activo' => true,
        ]);

        $recipe = Recipe::create([
            'producto_plato_id' => $plato->id,
            'nombre' => 'Receta Bowl',
            'activa' => true,
        ]);

        RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $pollo->id,
            'cantidad_por_porcion' => 150,
            'unidad' => 'GRAMO',
        ]);

        $grp = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Base',
            'requerido' => true,
            'orden' => 0,
        ]);

        ProductOption::create([
            'group_id' => $grp->id,
            'nombre' => 'Quinua',
            'precio_extra' => 2000,
            'activo' => true,
            'orden' => 0,
        ]);

        // Búsqueda de receta por ingrediente
        $this->actingAs($admin)
            ->get(route('recipes.index', ['search' => 'Pechuga Especial']))
            ->assertOk()
            ->assertSee('Bowl Proteico Test');

        // Eliminación segura de receta y grupos de opciones sin borrar el plato
        $this->actingAs($admin)
            ->delete(route('recipes.destroy', $plato))
            ->assertRedirect();

        $this->assertDatabaseMissing('recetas', ['producto_plato_id' => $plato->id]);
        $this->assertDatabaseMissing('product_option_groups', ['product_id' => $plato->id]);
        $this->assertDatabaseHas('products', ['id' => $plato->id, 'deleted_at' => null]);

        // Adiciones: crear sin insumos, buscar y eliminar
        $this->actingAs($admin)
            ->post(route('additions.store'), [
                'nombre' => 'Salsa Fit Casa',
                'precio' => '2500',
                'dish_ids' => [$plato->id],
            ])
            ->assertRedirect();

        $addition = Addition::where('nombre', 'Salsa Fit Casa')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('additions.index', ['search' => 'Salsa Fit']))
            ->assertOk()
            ->assertSee('Salsa Fit Casa');

        $this->actingAs($admin)
            ->delete(route('additions.destroy', $addition))
            ->assertRedirect();

        $this->assertDatabaseMissing('adiciones', ['id' => $addition->id]);
    }

    public function test_table_notes_customer_show_and_receipt_dish_breakdown(): void
    {
        $admin = $this->makeAdmin();

        $catPlato = Category::create([
            'name' => 'Platos Breakdown Test',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLT-BD-1',
            'nombre' => 'Desayuno Criollo',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 10000,
            'activo' => true,
        ]);

        $grp = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Huevos',
            'requerido' => true,
            'orden' => 0,
        ]);

        $opt = ProductOption::create([
            'group_id' => $grp->id,
            'nombre' => 'Revueltos Especiales con Vegetales Frescos de Huerta',
            'precio_extra' => 5000,
            'activo' => true,
            'orden' => 0,
        ]);

        $addition = Addition::create([
            'nombre' => 'Queso Costeño Extra',
            'precio' => 2000,
            'activo' => true,
        ]);

        $mesa = RestaurantTable::create([
            'name' => 'Mesa Terraza 5',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Carlos Andrés Test',
            'document' => '1144123999',
            'phone' => '3157778899',
            'is_active' => true,
        ]);

        // 1. Abrir mesa con nota de cliente específica y plato con opción + adición
        $this->actingAs($admin)
            ->post(route('restaurant.orders.open', $mesa), [
                'guest_count' => 2,
                'waiter_name' => 'Sofía',
                'notes' => 'Alergia al maní en mesa',
                'items' => json_encode([
                    [
                        'product_id' => $plato->id,
                        'quantity' => 1,
                        'notes' => 'Sin sal y bien tostado',
                        'options' => [$opt->id],
                        'additions' => [
                            ['addition_id' => $addition->id, 'quantity' => 1],
                        ],
                    ],
                ]),
            ])
            ->assertRedirect();

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::with(['items.options', 'items.additions', 'table'])->where('table_id', $mesa->id)->firstOrFail();
        $item = $order->items->firstOrFail();

        $this->assertSame('Sin sal y bien tostado', $item->clean_note);
        $this->assertEquals(17000.00, (float) $order->total);

        // 2. Actualizar nota general de mesa en vivo y agregar nueva tanda con order_notes
        $this->actingAs($admin)
            ->patch(route('restaurant.orders.update-notes', $order), [
                'notes' => 'Servir primero las bebidas frías',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('Servir primero las bebidas frías', $order->clean_notes);

        // Verificar que la comanda HTML y ESC/POS imprimen opciones, adiciones, nota del plato y nota general
        $this->actingAs($admin)
            ->get(route('prints.orders.kitchen', ['order' => $order, 'batch' => 'all']))
            ->assertOk()
            ->assertSee('Sin sal y bien tostado')
            ->assertSee('Servir primero las bebidas frías')
            ->assertSee('Queso Costeño Extra');

        $builder = app(EscPosTicketBuilder::class);
        $comandaDecoded = base64_decode($builder->comanda($order, null, false));
        $this->assertStringContainsString('Sin sal y bien tostado', $comandaDecoded);
        $this->assertStringContainsString('Servir primero las bebidas frias', $comandaDecoded);

        // Verificar renderizado completo de vista orders.show y $splitUnitRows
        $this->actingAs($admin)
            ->get(route('restaurant.orders.show', $order))
            ->assertOk()
            ->assertSee('splitBreakdownCard')
            ->assertSee('Servir primero las bebidas frías');

        // 3. Cobrar a crédito para probar customers.show y factura con desglose completo
        $resCredit = $this->actingAs($admin)
            ->postJson(route('restaurant.orders.settle', $order), [
                'is_credit' => true,
                'customer_id' => $customer->id,
                'print_receipt' => false,
                'items' => [
                    [
                        'product_id' => $plato->id,
                        'quantity' => 1,
                        'options' => [$opt->id],
                        'additions' => [
                            ['addition_id' => $addition->id, 'quantity' => 1],
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $sale = Sale::findOrFail($resCredit->json('sale_id'));
        $this->assertEquals(17000.00, (float) $sale->total);

        // Verificar recibo 80mm HTML y ESC/POS con Subtotal plato + desglose general
        $this->actingAs($admin)
            ->get(route('prints.sales.receipt', $sale))
            ->assertOk()
            ->assertSee('Subtotal plato:')
            ->assertSee('17.000')
            ->assertSee('Platos base:')
            ->assertSee('+ Opciones / Extras:')
            ->assertSee('+ Adiciones:');

        $facturaDecoded = base64_decode($builder->factura($sale));
        $this->assertStringContainsString('Subtotal plato:', $facturaDecoded);
        $this->assertStringContainsString('$17.000', $facturaDecoded);
        $this->assertStringContainsString('Platos base:', $facturaDecoded);

        // 4. Verificar Ficha del Cliente y Cartera renderiza con nuevo layout KPI y pestañas horizontales
        $this->actingAs($admin)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('customer-kpi-card')
            ->assertSee('customer-tabs-bar')
            ->assertSee('Carlos Andrés Test')
            ->assertSee('17.000');
    }
}
