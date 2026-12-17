<?php

namespace Tests\Feature;

use App\Models\Addition;
use App\Models\AdditionItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPhase2CategoriesAndVisibilityTest extends TestCase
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

    public function test_a1_admin_can_create_bebidas_and_aguas_categories_with_stock_and_channel_flags(): void
    {
        $admin = $this->makeAdmin();

        $resBebida = $this->actingAs($admin)->post(route('categories.store'), [
            '_has_flags' => '1',
            'name' => 'Bebidas',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
            'is_active' => '1',
        ]);
        $resBebida->assertRedirect(route('categories.index'));

        $resAgua = $this->actingAs($admin)->post(route('categories.store'), [
            '_has_flags' => '1',
            'name' => 'Aguas',
            'tipo' => 'agua',
            'unidad' => 'unidad',
            'controla_stock' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
            'is_active' => '1',
        ]);
        $resAgua->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Bebidas',
            'tipo' => 'bebida',
            'controla_stock' => 1,
            'visible_en_mesas' => 1,
            'visible_en_mostrador' => 1,
            'visible_en_kova' => 1,
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Aguas',
            'tipo' => 'agua',
            'controla_stock' => 1,
            'visible_en_kova' => 1,
        ]);
    }

    public function test_a2_deleting_insumo_unused_or_used_in_recipe_never_throws_500_and_protects_sales(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create(['name' => 'Insumos de Cocina', 'tipo' => 'insumo']);
        $catBebida = Category::create(['name' => 'Bebidas', 'tipo' => 'bebida']);
        $catPlato = Category::create(['name' => 'Platos Fit', 'tipo' => 'plato']);

        $insumoLibre = Product::create([
            'sku' => 'INS-FREE-01',
            'nombre' => 'Proteína Whey Libre',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 5000,
            'stock_minimo' => 500,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $insumoEnReceta = Product::create([
            'sku' => 'INS-REC-01',
            'nombre' => 'Avena Molida',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 2000,
            'stock_minimo' => 200,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-REC-01',
            'nombre' => 'Pancake de Avena',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'precio_venta' => 18000,
            'activo' => true,
        ]);

        $recipe = Recipe::create(['producto_plato_id' => $plato->id, 'nombre' => 'Receta Pancake', 'activa' => true]);
        RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $insumoEnReceta->id,
            'cantidad_por_porcion' => 80,
            'unidad' => 'GRAMO',
        ]);

        $bebida = Product::create([
            'sku' => 'BEB-DEL-01',
            'nombre' => 'Gaseosa Zero',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'bebida',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catBebida->id,
            'stock' => 12,
            'stock_minimo' => 2,
            'precio_venta' => 5000,
            'activo' => true,
        ]);

        // Registrar venta histórica de bebida antes de eliminarla
        $sale = Sale::create([
            'user_id' => $admin->id,
            'customer_name' => 'CONSUMIDOR FINAL',
            'customer_document' => '222222222222',
            'invoice_number' => 'FAC-HIST-001',
            'subtotal' => 5000,
            'total' => 5000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $bebida->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'subtotal' => 5000,
        ]);

        // 1. Borrar insumo usado en receta -> mensaje claro, nunca 500
        $resBlocked = $this->actingAs($admin)->delete(route('products.destroy', $insumoEnReceta));
        $resBlocked->assertRedirect(route('products.index'));
        $resBlocked->assertSessionHas('error');
        $this->assertNull($insumoEnReceta->fresh()->deleted_at);

        // 2. Borrar insumo libre -> SoftDelete exitoso (antes explotaba con 500 BadMethodCallException)
        $resFree = $this->actingAs($admin)->delete(route('products.destroy', $insumoLibre));
        $resFree->assertRedirect(route('products.index'));
        $resFree->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $insumoLibre->id]);

        // 3. Borrar bebida con venta histórica -> SoftDelete exitoso sin dañar sale_details
        $resBebida = $this->actingAs($admin)->delete(route('products.destroy', $bebida));
        $resBebida->assertRedirect(route('products.index'));
        $resBebida->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $bebida->id]);
        $this->assertDatabaseHas('sale_details', ['sale_id' => $sale->id, 'product_id' => $bebida->id]);

        // 4. Borrar insumo usado en adición activa -> mensaje claro
        $insumoAdd = Product::create([
            'sku' => 'INS-ADD-01',
            'nombre' => 'Queso Parmesano',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_venta' => 0,
            'activo' => true,
        ]);
        $addition = Addition::create(['nombre' => 'Extra Queso', 'precio' => 3000, 'activo' => true]);
        AdditionItem::create(['adicion_id' => $addition->id, 'ingrediente_id' => $insumoAdd->id, 'cantidad' => 30]);

        $resAddBlocked = $this->actingAs($admin)->delete(route('products.destroy', $insumoAdd));
        $resAddBlocked->assertRedirect(route('products.index'));
        $resAddBlocked->assertSessionHas('error');

        // 5. Borrar categoría con productos -> mensaje claro
        $resCatBlocked = $this->actingAs($admin)->delete(route('categories.destroy', $catPlato));
        $resCatBlocked->assertRedirect(route('categories.index'));
        $resCatBlocked->assertSessionHas('error');
    }

    public function test_b1_b2_c1_c3_channel_visibility_and_kova_agotado_contract(): void
    {
        $admin = $this->makeAdmin();

        $catInsumo = Category::create(['name' => 'Insumos', 'tipo' => 'insumo']);
        $catAgua = Category::create(['name' => 'Aguas', 'tipo' => 'agua']);
        $catPlato = Category::create(['name' => 'Platos', 'tipo' => 'plato']);

        $carne = Product::create([
            'sku' => 'INS-CARNE-ZERO',
            'nombre' => 'Lomo Agotado',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'category_id' => $catInsumo->id,
            'stock' => 0,
            'stock_minimo' => 500,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $aguaAgotada = Product::create([
            'sku' => 'AGU-001',
            'nombre' => 'Agua Cristal 600ml',
            'tipo' => 'agua',
            'unidad' => 'unidad',
            'category_id' => $catAgua->id,
            'stock' => 0,
            'stock_minimo' => 5,
            'precio_venta' => 3500,
            'activo' => true,
        ]);

        $soloMesas = Product::create([
            'sku' => 'PLA-MESA-01',
            'nombre' => 'Almuerzo Solo Salón',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => false,
            'visible_en_kova' => false,
            'precio_venta' => 22000,
            'activo' => true,
        ]);

        $platoSinCarne = Product::create([
            'sku' => 'PLA-LOMO-01',
            'nombre' => 'Bowl de Lomo',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'category_id' => $catPlato->id,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'precio_venta' => 26000,
            'activo' => true,
        ]);
        $r = Recipe::create(['producto_plato_id' => $platoSinCarne->id, 'nombre' => 'Receta Bowl Lomo', 'activa' => true]);
        RecipeItem::create([
            'receta_id' => $r->id,
            'ingrediente_id' => $carne->id,
            'cantidad_por_porcion' => 150,
            'unidad' => 'GRAMO',
        ]);

        // B1/B2: Mesas vs Mostrador vs Inventario
        $counterIds = Product::visibleInCounter()->pluck('id')->all();
        $tableIds = Product::visibleInTables()->pluck('id')->all();
        $inventoryIds = Product::inventoryTracked()->pluck('id')->all();

        $this->assertNotContains($carne->id, $counterIds);
        $this->assertNotContains($carne->id, $tableIds);
        $this->assertNotContains($soloMesas->id, $counterIds);
        $this->assertContains($soloMesas->id, $tableIds);
        $this->assertContains($aguaAgotada->id, $counterIds);

        // Inventario controla stock propio de insumos y aguas, NO de platos
        $this->assertContains($carne->id, $inventoryIds);
        $this->assertContains($aguaAgotada->id, $inventoryIds);
        $this->assertNotContains($platoSinCarne->id, $inventoryIds);

        // C1/C3: Catálogo KOVA excluye insumos y ocultos, y marca agotado real
        config(['services.kova.enabled' => true, 'services.kova.token' => 'test-token-fase2']);
        $resp = $this->withHeader('X-Kova-Token', 'test-token-fase2')
            ->getJson('/api/integrations/kova/catalog');

        $resp->assertOk()->assertJsonPath('ok', true);
        $products = collect($resp->json('products'));

        $this->assertFalse($products->contains('sku', 'INS-CARNE-ZERO'));
        $this->assertFalse($products->contains('sku', 'PLA-MESA-01'));

        $aguaKova = $products->firstWhere('sku', 'AGU-001');
        $this->assertNotNull($aguaKova);
        $this->assertTrue((bool) $aguaKova['agotado']);

        $lomoKova = $products->firstWhere('sku', 'PLA-LOMO-01');
        $this->assertNotNull($lomoKova);
        $this->assertTrue((bool) $lomoKova['agotado']);
        $this->assertStringContainsString('Lomo Agotado', (string) $lomoKova['motivo_agotado']);

        // Confirmar en vista HTTP de POS e Inventario
        $this->actingAs($admin)->get(route('categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('inventory.index'))->assertOk();
    }

    public function test_bebidas_category_and_products_remain_visible_across_catalog_inventory_pos_tables_and_bulk(): void
    {
        $admin = $this->makeAdmin();

        $catBebidas = Category::create([
            'name' => 'Bebidas Frias',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        // Crear bebida via formulario web sin perder tipo ni canales
        $this->actingAs($admin)->post(route('products.store'), [
            '_has_flags' => '1',
            'category_id' => $catBebidas->id,
            'sku_mode' => 'auto',
            'sku' => '',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
            'nombre' => 'Gaseosa Zero 400ml',
            'precio_compra' => '2000',
            'precio_venta' => '4500',
            'stock' => '24',
            'stock_minimo' => '6',
        ])->assertRedirect(route('products.index'));

        // Crear bebida via Carga Masiva (BEBIDA)
        $this->actingAs($admin)->post(route('products.bulk.store'), [
            'rows' => [
                [
                    'nombre' => 'Limonada Soda 350ml',
                    'tipo_producto' => 'BEBIDA',
                    'unidad_base' => 'UNIDAD',
                    'category_id' => $catBebidas->id,
                    'precio_compra' => '2500',
                    'precio_venta' => '6000',
                    'stock_inicial' => '12',
                    'stock_minimo' => '4',
                ],
            ],
        ])->assertRedirect(route('products.index'));

        $gaseosa = Product::where('nombre', 'Gaseosa Zero 400ml')->firstOrFail();
        $limonada = Product::where('nombre', 'Limonada Soda 350ml')->firstOrFail();

        $this->assertEquals('bebida', $gaseosa->tipo);
        $this->assertEquals('bebida', $limonada->tipo);
        $this->assertTrue((bool) $gaseosa->visible_en_mesas);
        $this->assertTrue((bool) $gaseosa->visible_en_mostrador);
        $this->assertTrue((bool) $limonada->visible_en_kova);

        // Panel /products con filtro tipo=bebida muestra ambas bebidas y pestaña Bebidas / Aguas
        $this->actingAs($admin)->get(route('products.index', ['tipo' => 'bebida']))
            ->assertOk()
            ->assertSee('Bebidas / Aguas')
            ->assertSee('Gaseosa Zero 400ml')
            ->assertSee('Limonada Soda 350ml');

        // POS Mostrador, Mesas, Despacho e Inventario muestran Bebidas en botones/categorías y tarjetas
        $this->actingAs($admin)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('data-category="bebidas"', false)
            ->assertSee('Bebidas Frias')
            ->assertSee('Gaseosa Zero 400ml');

        $this->actingAs($admin)->get(route('restaurant.tables.index'))
            ->assertOk()
            ->assertSee('data-type="BEBIDA"', false)
            ->assertSee('Bebidas Frias')
            ->assertSee('Gaseosa Zero 400ml');

        $this->actingAs($admin)->get(route('restaurant.dispatch.index'))
            ->assertOk()
            ->assertSee('data-type="BEBIDA"', false)
            ->assertSee('Limonada Soda 350ml');

        $this->actingAs($admin)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('data-type="BEBIDA"', false)
            ->assertSee('Gaseosa Zero 400ml');
    }
}
