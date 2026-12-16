<?php

namespace Tests\Feature;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RestaurantOrder;
use App\Models\RestaurantOrderItem;
use App\Models\RestaurantOrderItemOption;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Printing\EscPosTicketBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPhase3And4Test extends TestCase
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

    public function test_d1_d2_stock_validation_blocks_table_and_dispatch_when_ingredient_lacks_stock(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Proteinas',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $catPlato = Category::create([
            'name' => 'Platos',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $carne = Product::create([
            'sku' => 'INS-CARNE-1',
            'nombre' => 'Carne de Res',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 50,
            'stock_minimo' => 100,
            'precio_compra' => 40,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-RES-1',
            'nombre' => 'Plato Res Fit',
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
            'precio_venta' => 24000,
            'activo' => true,
        ]);

        $recipe = Recipe::create([
            'producto_plato_id' => $plato->id,
            'nombre' => 'Receta Plato Res Fit',
            'activa' => true,
        ]);
        RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $carne->id,
            'cantidad_por_porcion' => 150,
            'unidad' => 'GRAMO',
        ]);

        $table = RestaurantTable::create(['name' => 'Mesa 1', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);

        $openRes = $this->actingAs($admin)->postJson(route('restaurant.orders.open', $table), [
            'customer_name' => 'Cliente Test',
            'items' => [
                ['product_id' => $plato->id, 'quantity' => 1],
            ],
        ]);
        $openRes->assertStatus(422);
        $this->assertStringContainsString('No disponible: falta stock de Carne de Res', (string) $openRes->json('message'));

        $dispatchRes = $this->actingAs($admin)->postJson(route('restaurant.dispatch.store'), [
            'order_type' => 'takeout',
            'customer_name' => 'Cliente Domicilio',
            'phone' => '3001112233',
            'items' => [
                ['product_id' => $plato->id, 'quantity' => 1],
            ],
        ]);
        $dispatchRes->assertStatus(422);
        $this->assertStringContainsString('No disponible: falta stock de Carne de Res', (string) $dispatchRes->json('message'));
    }

    public function test_d3_l1_non_stock_controlled_ingredient_appears_in_recipes_and_never_blocks_or_deducts(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Condimentos',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => false,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => false,
            'is_active' => true,
        ]);
        $catPlato = Category::create([
            'name' => 'Platos Fit',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $sal = Product::create([
            'sku' => 'INS-SAL-01',
            'nombre' => 'Sal Marina Sin Control',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => false,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => false,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 0,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-SAL-01',
            'nombre' => 'Bowl Natural',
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
            'precio_venta' => 18000,
            'activo' => true,
        ]);

        $recipe = Recipe::create(['producto_plato_id' => $plato->id, 'nombre' => 'Receta Bowl Natural', 'activa' => true]);
        RecipeItem::create(['receta_id' => $recipe->id, 'ingrediente_id' => $sal->id, 'cantidad_por_porcion' => 5, 'unidad' => 'GRAMO']);

        // L1: debe aparecer en edición de recetas y crear receta
        $this->actingAs($admin)->get(route('recipes.edit', $plato))
            ->assertOk()
            ->assertSee('Sal Marina Sin Control');

        // E1/E2: Inventario muestra explicación y estado Sin control de stock
        $this->actingAs($admin)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('¿Cómo funciona el stock?')
            ->assertSee('Sin control de stock');

        // Venta POS con insumo sin control en stock=0 debe aprobarse sin bloquear ni descontar
        $posRes = $this->actingAs($admin)->postJson(route('pos.store'), [
            'items' => [
                ['product_id' => $plato->id, 'quantity' => 1],
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => 18000, 'cash_received' => 20000],
            ],
            'print_receipt' => false,
        ]);
        $posRes->assertCreated();
        $this->assertEquals(0.0, (float) $sal->fresh()->stock);
    }

    public function test_f1_f2_optional_addition_without_ingredients_and_kitchen_comanda_with_grouped_options(): void
    {
        $admin = $this->makeAdmin();

        $resAdd = $this->actingAs($admin)->post(route('additions.store'), [
            'nombre' => 'Adición Salsa Especial',
            'precio' => '2.500',
            'ingredients' => [],
        ]);
        $resAdd->assertRedirect(route('additions.index'));
        $addition = Addition::where('nombre', 'Adición Salsa Especial')->firstOrFail();
        $this->assertEquals(2500.0, (float) $addition->precio);
        $this->assertCount(0, $addition->items);

        $catPlato = Category::create([
            'name' => 'Almuerzos',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'is_active' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-COM-1',
            'nombre' => 'Ejecutivo Fit',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 22000,
            'activo' => true,
        ]);

        $grp = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Proteína Base',
            'requerido' => true,
            'orden' => 1,
        ]);
        $opt = ProductOption::create([
            'group_id' => $grp->id,
            'nombre' => 'Pollo a la Plancha',
            'precio_extra' => 0,
            'activo' => true,
            'orden' => 1,
        ]);

        $table = RestaurantTable::create(['name' => 'Mesa Comanda', 'capacity' => 4, 'status' => 'occupied', 'is_active' => true]);
        $order = RestaurantOrder::create([
            'table_id' => $table->id,
            'user_id' => $admin->id,
            'order_number' => 'ORD-TEST-COM',
            'order_type' => 'dine_in',
            'status' => 'in_kitchen',
            'customer_name' => 'Ana Comanda',
            'subtotal' => 24500,
            'total' => 24500,
        ]);
        $orderItem = RestaurantOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $plato->id,
            'quantity' => 1,
            'unit_price' => 22000,
            'subtotal' => 22000,
            'notes' => 'Sin cebolla por favor',
            'status' => 'kitchen',
            'batch_number' => 1,
        ]);
        RestaurantOrderItemOption::create([
            'order_item_id' => $orderItem->id,
            'option_id' => $opt->id,
            'group_name' => 'Proteína Base',
            'option_name' => 'Pollo a la Plancha',
            'extra_price' => 0,
        ]);

        $kitchenView = $this->actingAs($admin)->get(route('prints.orders.kitchen', ['order' => $order->id, 'batch' => 1]));
        $kitchenView->assertOk()
            ->assertSee('Proteína Base:')
            ->assertSee('Pollo a la Plancha')
            ->assertSee('Sin cebolla por favor')
            ->assertSee('CON QUÉ VA:')
            ->assertDontSee('$22.000');

        $kitchenPreview = $this->actingAs($admin)->get(route('prints.orders.kitchen', ['order' => $order->id, 'batch' => 'all', 'preview' => 1]));
        $kitchenPreview->assertOk()
            ->assertSee('TANDAS: TODAS ACTIVAS')
            ->assertSee('Imprimir 80mm')
            ->assertDontSee('window.print();', false);

        $orderShow = $this->actingAs($admin)->get(route('restaurant.orders.show', $order));
        $orderShow->assertOk()
            ->assertSee('Detalle que estás cobrando')
            ->assertSee('Ver Comanda 80mm')
            ->assertSee('Proteína Base: Pollo a la Plancha');

        $escpos = app(EscPosTicketBuilder::class)->comanda($order->fresh(), 1, false);
        $decoded = base64_decode($escpos, true) ?: $escpos;
        $this->assertStringContainsString('CON QUE VA:', $decoded);
        $this->assertStringContainsString('Proteina Base: Pollo a la Plancha', $decoded);
        $this->assertStringContainsString('>> NOTA: Sin cebolla por favor', $decoded);
        $this->assertStringNotContainsString('$22.000', $decoded);
    }

    public function test_k1_k2_expense_purchase_converts_kilograms_to_grams_and_g1_rejects_oversized_numbers_cleanly(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Carnes',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $res = Product::create([
            'sku' => 'INS-RES-KG',
            'nombre' => 'Lomo de Res',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 1000,
            'precio_compra' => 40,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $this->assertEquals(5000.0, app(InventoryService::class)->convertPurchaseUnit(5, 'kg', 'GRAMO'));

        // K1/K2: registrar gasto de compra de 5 kg -> suma 5000 g al stock (total 6000 g)
        $expRes = $this->actingAs($admin)->post(route('expenses.store'), [
            'category' => 'merchandise',
            'amount' => '180.000',
            'inventory_product_id' => $res->id,
            'purchase_quantity' => '5',
            'purchase_unit' => 'kg',
            'issue_date' => now()->toDateString(),
            'description' => 'Compra res 5 kilos',
            'status' => 'paid',
            'payment_method' => 'cash',
        ]);
        $expRes->assertRedirect(route('expenses.index'));
        $this->assertEquals(6000.0, (float) $res->fresh()->stock);

        // G1: número excesivo devuelve validación 422 / redirect con errores (nunca 500 SQL)
        $oversizedExpense = $this->actingAs($admin)->postJson(route('expenses.store'), [
            'category' => 'supplies',
            'amount' => '99999999999999',
            'issue_date' => now()->toDateString(),
            'status' => 'paid',
            'payment_method' => 'cash',
        ]);
        $oversizedExpense->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);

        $oversizedAddition = $this->actingAs($admin)->postJson(route('additions.store'), [
            'nombre' => 'Adición Exagerada',
            'precio' => '999999999999',
        ]);
        $oversizedAddition->assertStatus(422)
            ->assertJsonValidationErrors(['precio']);
    }

    public function test_soft_deleted_ingredient_in_recipe_does_not_crash_add_batch_with_missing_catalog_id(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Proteínas',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);
        $catPlato = Category::create([
            'name' => 'Almuerzos',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        $insumoBorrado = Product::create([
            'sku' => 'INS-DEL-99',
            'nombre' => 'Insumo Anterior',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 5000,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLT-99',
            'nombre' => 'Plato Test Tanda',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'stock' => 0,
            'precio_venta' => 22000,
            'activo' => true,
        ]);

        $recipe = Recipe::create(['producto_plato_id' => $plato->id, 'nombre' => 'Receta Test', 'activa' => true]);
        RecipeItem::create(['receta_id' => $recipe->id, 'ingrediente_id' => $insumoBorrado->id, 'cantidad_por_porcion' => 150, 'unidad' => 'GRAMO']);

        // Simular ingrediente eliminado posteriormente en catálogo sin limpiar receta histórica
        $insumoBorrado->delete();

        $table = RestaurantTable::create(['name' => 'Mesa Tanda Safe', 'capacity' => 4, 'status' => 'occupied', 'is_active' => true]);
        $order = RestaurantOrder::create([
            'table_id' => $table->id,
            'user_id' => $admin->id,
            'order_number' => 'ORD-TRASH-ING',
            'order_type' => 'table',
            'status' => 'in_kitchen',
            'subtotal' => 0,
            'total' => 0,
        ]);

        $res = $this->actingAs($admin)->postJson(route('restaurant.orders.add-items', $order), [
            'items' => [
                ['product_id' => $plato->id, 'quantity' => 1, 'additions' => [], 'options' => []],
            ],
        ]);

        $res->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_colombian_formatted_inventory_quantities_parse_and_display_without_confusing_5_with_5000(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create([
            'name' => 'Insumos COP Qty',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        // Crear insumo enviando '5.000' y stock_minimo '1.500' -> debe guardar 5000 y 1500
        $this->actingAs($admin)->post(route('products.store'), [
            'sku' => 'INS-5K',
            'nombre' => 'Pechuga Colombiana',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => '5.000',
            'stock_minimo' => '1.500',
            'precio_compra' => '22.000',
            'precio_venta' => '0',
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'INS-5K')->firstOrFail();
        $this->assertEquals(5000.0, (float) $product->stock);
        $this->assertEquals(1500.0, (float) $product->stock_minimo);
        $this->assertSame('5.000', $product->formatted_stock);

        // Ajuste físico real enviando '5' -> debe guardar 5 y formatearse como '5' (nunca '5.000')
        $this->actingAs($admin)->post(route('inventory.adjustment.store'), [
            'product_id' => $product->id,
            'real_stock' => '5',
            'reason' => 'Conteo real cinco unidades',
        ])->assertRedirect();

        $product->refresh();
        $this->assertEquals(5.0, (float) $product->stock);
        $this->assertSame('5', $product->formatted_stock);

        // Entrada con separador de miles ('5.000' g) -> sube a 5005 -> '5.005'
        $this->actingAs($admin)->post(route('inventory.entries.store'), [
            'product_id' => $product->id,
            'purchase_unit' => 'gramo',
            'purchase_quantity' => '5.000',
            'notes' => 'Entrada 5000 g',
        ])->assertRedirect();

        $product->refresh();
        $this->assertEquals(5005.0, (float) $product->stock);
        $this->assertSame('5.005', $product->formatted_stock);

        // Decimales con coma ('2,5' g de merma) -> baja a 5002.5 -> '5.002,5'
        $this->actingAs($admin)->post(route('inventory.waste.store'), [
            'product_id' => $product->id,
            'quantity' => '2,5',
            'reason' => 'Merma decimal',
        ])->assertRedirect();

        $product->refresh();
        $this->assertEquals(5002.5, (float) $product->stock);
        $this->assertSame('5.002,5', $product->formatted_stock);
    }

    public function test_inventory_entry_enforces_compatible_unit_with_product_creation_measure(): void
    {
        $admin = $this->makeAdmin();
        $cat = Category::create(['name' => 'Empaques y Líquidos']);

        $prodUnidad = Product::create([
            'nombre' => 'Desechable Unidad',
            'sku' => 'UNI-101',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'visible_en_mesas' => false,
            'visible_en_mostrador' => false,
            'visible_en_kova' => false,
            'usable_en_recetas' => false,
            'descuenta_en_receta' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $cat->id,
            'stock' => 10,
            'stock_minimo' => 2,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $prodLiquido = Product::create([
            'nombre' => 'Aceite Líquido',
            'sku' => 'ML-101',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'visible_en_mesas' => false,
            'visible_en_mostrador' => false,
            'visible_en_kova' => false,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'unidad_base' => 'MILILITRO',
            'unidad' => 'ml',
            'category_id' => $cat->id,
            'stock' => 500,
            'stock_minimo' => 100,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        // Un producto en UNIDAD rechaza entradas en gramos, kilos o litros
        foreach (['gramo', 'kilo', 'libra', 'litro'] as $badUnit) {
            $resp = $this->actingAs($admin)->post(route('inventory.entries.store'), [
                'product_id' => $prodUnidad->id,
                'purchase_unit' => $badUnit,
                'purchase_quantity' => 5,
            ]);
            $resp->assertSessionHasErrors('purchase_unit');
            $this->assertEquals(10.0, (float) $prodUnidad->fresh()->stock);
        }

        // En UNIDAD solo acepta 'unidad'
        $this->actingAs($admin)->post(route('inventory.entries.store'), [
            'product_id' => $prodUnidad->id,
            'purchase_unit' => 'unidad',
            'purchase_quantity' => 5,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(15.0, (float) $prodUnidad->fresh()->stock);

        // Un producto líquido en MILILITRO rechaza kilo/unidad y acepta litro (1 lt = 1000 ml)
        $this->actingAs($admin)->post(route('inventory.entries.store'), [
            'product_id' => $prodLiquido->id,
            'purchase_unit' => 'kilo',
            'purchase_quantity' => 1,
        ])->assertSessionHasErrors('purchase_unit');
        $this->assertEquals(500.0, (float) $prodLiquido->fresh()->stock);

        $this->actingAs($admin)->post(route('inventory.entries.store'), [
            'product_id' => $prodLiquido->id,
            'purchase_unit' => 'litro',
            'purchase_quantity' => 2,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(2500.0, (float) $prodLiquido->fresh()->stock);

        // Servicio directo también rechaza unidad incompatible
        $this->expectException(\InvalidArgumentException::class);
        app(InventoryService::class)->convertPurchaseUnit(5, 'kilo', $prodUnidad);
    }
}
