<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $roleAdmin = Role::create([
            'slug' => Role::ROLE_ADMIN,
            'name' => 'Administrador',
        ]);

        $roleEmployee = Role::create([
            'slug' => Role::ROLE_EMPLOYEE,
            'name' => 'Empleado POS',
        ]);

        $this->admin = User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin CaliFit',
            'email' => 'admin@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Empleado CaliFit',
            'email' => 'empleado@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Suplementación Deportiva',
            'slug' => 'suplementacion-deportiva',
            'is_active' => true,
        ]);
    }

    public function test_employee_cannot_manage_products(): void
    {
        // Empleado intenta ver catálogo administrativo
        $response = $this->actingAs($this->employee)->get(route('products.index'));
        $response->assertStatus(403);

        // Empleado intenta crear producto
        $response = $this->actingAs($this->employee)->post(route('products.store'), [
            'nombre' => 'Proteína Whey 2lb',
            'sku' => 'SUP-WHEY-01',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock_minimo' => 2,
            'precio_venta' => 150000,
        ]);
        $response->assertStatus(403);
    }

    public function test_admin_can_create_supplement_and_base_dish(): void
    {
        // 1. Crear Suplemento Deportivo
        $supplementResponse = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Proteína Whey Isolate 2lb',
            'sku' => 'SUP-WHEY-ISO',
            'descripcion' => 'Aislado de suero de leche de rápida absorción',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock_minimo' => 5,
            'precio_compra' => 110000,
            'precio_venta' => 165000,
        ]);

        $supplementResponse->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'sku' => 'SUP-WHEY-ISO',
            'nombre' => 'Proteína Whey Isolate 2lb',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'precio_venta' => 165000.00,
            'stock' => 0.000,
            'activo' => true,
        ]);

        // 2. Crear Plato Fitness (Carta de Cocina)
        $dishResponse = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Bowl Proteico de Pollo 150g',
            'sku' => 'PLA-BOWL-POLLO',
            'descripcion' => 'Pechuga a la plancha, arroz integral y vegetales',
            'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock_minimo' => 10,
            'precio_compra' => 8500,
            'precio_venta' => 18900,
        ]);

        $dishResponse->assertRedirect(route('products.index'));
        $dish = Product::where('sku', 'PLA-BOWL-POLLO')->firstOrFail();

        $this->assertEquals('PLATO', $dish->tipo_producto);
        $this->assertEquals(18900.00, (float) $dish->precio_venta);

        // Validar que se creó automáticamente la cabecera en `recetas`
        $this->assertDatabaseHas('recetas', [
            'producto_plato_id' => $dish->id,
            'activa' => true,
        ]);
    }

    public function test_sku_must_be_unique(): void
    {
        Product::create([
            'sku' => 'SUP-CREA-100',
            'nombre' => 'Creatina Creapure 300g',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock' => 0,
            'stock_minimo' => 2,
            'precio_compra' => 70000,
            'precio_venta' => 120000,
            'activo' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'sku' => 'SUP-CREA-100', // Repetido
            'nombre' => 'Otra Creatina 300g',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock_minimo' => 2,
            'precio_venta' => 120000,
        ]);

        $response->assertSessionHasErrors(['sku']);
        $this->assertEquals(1, Product::where('sku', 'SUP-CREA-100')->count());
    }

    public function test_admin_can_update_product_and_toggle_status(): void
    {
        $product = Product::create([
            'sku' => 'INS-AVENA-01',
            'nombre' => 'Avena en Hojuelas',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'stock' => 5000,
            'stock_minimo' => 1000,
            'precio_compra' => 4.50,
            'precio_venta' => 0.00,
            'activo' => true,
        ]);

        // Actualizar datos
        $updateResponse = $this->actingAs($this->admin)->put(route('products.update', $product), [
            'sku' => 'INS-AVENA-01',
            'nombre' => 'Avena Integral en Hojuelas',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'stock_minimo' => 1200,
            'precio_compra' => 5.00,
            'precio_venta' => 0.00,
        ]);

        $updateResponse->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'nombre' => 'Avena Integral en Hojuelas',
            'stock' => 5000.000, // Stock directo inalterado
        ]);

        // Toggle Status
        $toggleResponse = $this->actingAs($this->admin)->patch(route('products.toggle-status', $product));
        $toggleResponse->assertRedirect(route('products.index'));

        $this->assertFalse($product->fresh()->activo);
    }

    public function test_admin_can_create_product_with_formatted_cop_currency_input(): void
    {
        // Enviar precios con formato COP (puntos de miles y decimales opcionales)
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Creatina Creapure 300g',
            'sku' => 'SUP-CREA-300',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock_minimo' => 5,
            'precio_compra' => '95.500',
            'precio_venta' => '140.000',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'sku' => 'SUP-CREA-300',
            'precio_compra' => 95500.00,
            'precio_venta' => 140000.00,
        ]);
    }

    public function test_product_name_allows_numbers_grammages_and_special_characters(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Ejecutivo 120g con frijoles (Especial #1)',
            'sku' => 'PLA-EJEC-120',
            'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock_minimo' => 5,
            'precio_compra' => 8500,
            'precio_venta' => 20000,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'sku' => 'PLA-EJEC-120',
            'nombre' => 'Ejecutivo 120g con frijoles (Especial #1)',
        ]);
    }

    public function test_admin_can_create_product_with_initial_stock_and_creates_inventory_movement(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Proteína NitroWhey 2lb',
            'sku' => 'SUP-NITRO-2LB',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock' => 18,
            'stock_minimo' => 4,
            'precio_compra' => 120000,
            'precio_venta' => 175000,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = \App\Models\Product::where('sku', 'SUP-NITRO-2LB')->firstOrFail();
        $this->assertEquals(18.000, (float) $product->stock);

        // Validar trazabilidad generada en inventory_movements
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => 'AJUSTE',
            'quantity' => 18.000,
            'previous_stock' => 0.000,
            'new_stock' => 18.000,
            'reference_type' => \App\Models\Product::class,
            'reference_id' => $product->id,
        ]);
    }

    public function test_admin_can_create_product_without_initial_stock_defaults_to_zero(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Glutamina Micronizada 300g',
            'sku' => 'SUP-GLUTA-300',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->category->id,
            'stock_minimo' => 2,
            'precio_compra' => 60000,
            'precio_venta' => 95000,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = \App\Models\Product::where('sku', 'SUP-GLUTA-300')->firstOrFail();
        $this->assertEquals(0.000, (float) $product->stock);

        // Sin movimientos de inventario si no hubo stock inicial
        $this->assertDatabaseMissing('inventory_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_create_and_edit_product_form_renders_stock_fields(): void
    {
        // 1. Vista de creación
        $createResponse = $this->actingAs($this->admin)->get(route('products.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Stock Inicial');
        $createResponse->assertSee('name="stock"', false);

        // 2. Vista de edición (debe ser readonly para stock físico)
        $product = \App\Models\Product::create([
            'nombre' => 'Insumo Pechuga Fileteada',
            'sku' => 'INS-PECH-FIL',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'category_id' => $this->category->id,
            'stock' => 1500.000,
            'stock_minimo' => 500.000,
            'precio_compra' => 12.00,
            'precio_venta' => 0.00,
            'activo' => true,
        ]);

        $editResponse = $this->actingAs($this->admin)->get(route('products.edit', $product));
        $editResponse->assertOk();
        $editResponse->assertSee('Stock Físico Actual');
        $editResponse->assertSee('readonly', false);
    }

    public function test_sku_is_autogenerated_when_blank_and_next_sku_endpoint_works(): void
    {
        $jsonRes = $this->actingAs($this->admin)->getJson(route('products.next-sku', ['tipo' => 'bebida']));
        $jsonRes->assertOk()->assertJsonStructure(['sku']);
        $this->assertStringStartsWith('BEB-', (string) $jsonRes->json('sku'));

        $bebidaRes = $this->actingAs($this->admin)->post(route('products.store'), [
            '_has_flags' => '1',
            'nombre' => 'Aguapanela con Limón Fría',
            'sku' => '',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
            'stock_minimo' => 5,
            'precio_venta' => 4000,
        ]);
        $bebidaRes->assertRedirect(route('products.index'));

        $createdBebida = Product::where('nombre', 'Aguapanela con Limón Fría')->firstOrFail();
        $this->assertStringStartsWith('BEB-', $createdBebida->sku);

        $aguaRes = $this->actingAs($this->admin)->post(route('products.store'), [
            '_has_flags' => '1',
            'nombre' => 'Agua Mineral 600ml',
            'tipo' => 'agua',
            'unidad' => 'unidad',
            'controla_stock' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
            'stock_minimo' => 5,
            'precio_venta' => 3000,
        ]);
        $aguaRes->assertRedirect(route('products.index'));

        $createdAgua = Product::where('nombre', 'Agua Mineral 600ml')->firstOrFail();
        $this->assertStringStartsWith('AGU-', $createdAgua->sku);

        // Verificar que formularios con UX simplificado cargan sin error y que actualizar categoría propaga reglas
        $this->actingAs($this->admin)->get(route('categories.create'))->assertOk()->assertSee('¿Cómo funciona y dónde se verá?');
        $this->actingAs($this->admin)->get(route('products.create'))->assertOk()->assertSee('No necesitas escribir código');

        $catInsumo = Category::create([
            'name' => 'Insumos Cocina Test',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => true,
            'visible_en_mesas' => false,
            'visible_en_mostrador' => false,
            'visible_en_kova' => false,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'is_active' => true,
        ]);

        $createdBebida->update(['category_id' => $catInsumo->id]);

        $this->actingAs($this->admin)->put(route('categories.update', $catInsumo), [
            '_has_flags' => '1',
            'name' => 'Insumos Cocina Test',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'controla_stock' => '1',
            'visible_en_mesas' => '0',
            'visible_en_mostrador' => '0',
            'visible_en_kova' => '0',
            'usable_en_recetas' => '1',
            'descuenta_en_receta' => '1',
            'is_active' => '1',
            'apply_to_products' => '1',
        ])->assertRedirect(route('categories.index'));

        $freshBebida = $createdBebida->fresh();
        $this->assertFalse((bool) $freshBebida->visible_en_mesas);
        $this->assertFalse((bool) $freshBebida->visible_en_kova);
        $this->assertTrue((bool) $freshBebida->usable_en_recetas);
    }

    public function test_bulk_destroy_handles_ingredients_in_recipes_and_options_without_500_and_deletes_dish_with_ingredient(): void
    {
        $insumoEnUso = Product::create([
            'sku' => 'INS-BULK-01',
            'nombre' => 'Frijoles Bulk',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $insumoSoloConPlato = Product::create([
            'sku' => 'INS-BULK-02',
            'nombre' => 'Salsa Bulk',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'controla_stock' => true,
            'usable_en_recetas' => true,
            'descuenta_en_receta' => true,
            'stock' => 500,
            'stock_minimo' => 50,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-BULK-01',
            'nombre' => 'Plato Bulk Uno',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'precio_venta' => 20000,
            'activo' => true,
        ]);
        $recipe = Recipe::create([
            'producto_plato_id' => $plato->id,
            'nombre' => 'Receta Bulk',
            'activa' => true,
        ]);
        \App\Models\RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $insumoSoloConPlato->id,
            'cantidad_por_porcion' => 50,
            'unidad' => 'GRAMO',
        ]);

        $platoVivo = Product::create([
            'sku' => 'PLA-BULK-02',
            'nombre' => 'Plato Bulk Dos',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'precio_venta' => 22000,
            'activo' => true,
        ]);
        $rec2 = Recipe::create([
            'producto_plato_id' => $platoVivo->id,
            'nombre' => 'Receta Bulk 2',
            'activa' => true,
        ]);
        \App\Models\RecipeItem::create([
            'receta_id' => $rec2->id,
            'ingrediente_id' => $insumoEnUso->id,
            'cantidad_por_porcion' => 80,
            'unidad' => 'GRAMO',
        ]);
        $grp = \App\Models\ProductOptionGroup::create([
            'product_id' => $platoVivo->id,
            'nombre' => 'Grano',
            'requerido' => true,
            'orden' => 1,
        ]);
        $opt = \App\Models\ProductOption::create([
            'group_id' => $grp->id,
            'nombre' => 'Frijoles',
            'precio_extra' => 0,
            'activo' => true,
            'orden' => 1,
        ]);
        \App\Models\ProductOptionIngredient::create([
            'option_id' => $opt->id,
            'ingrediente_id' => $insumoEnUso->id,
            'cantidad_por_porcion' => 80,
            'unidad' => 'GRAMO',
        ]);

        // No debe lanzar Error 500 getKey() on string; debe saltar insumoEnUso indicando exactamente dónde se usa y borrar plato + insumoSoloConPlato
        $res = $this->actingAs($this->admin)->post(route('products.bulk-destroy'), [
            'ids' => [$insumoEnUso->id, $insumoSoloConPlato->id, $plato->id],
        ]);
        $res->assertRedirect(route('products.index'));
        $res->assertSessionHas('success');
        $res->assertSessionHas('error');
        $errTxt = (string) session('error');
        $this->assertStringContainsString('Frijoles Bulk', $errTxt);
        $this->assertStringContainsString('Plato Bulk Dos', $errTxt);

        $this->assertSoftDeleted('products', ['id' => $plato->id]);
        $this->assertSoftDeleted('products', ['id' => $insumoSoloConPlato->id]);
        $this->assertDatabaseHas('products', ['id' => $insumoEnUso->id, 'deleted_at' => null]);

        // Index incluye el botón de selección total cross-page mientras existan productos activos
        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()
            ->assertSee('Seleccionar todos (', false);

        // Si se elimina Plato Bulk Dos (con opción), Frijoles Bulk queda libre y debe poder eliminarse aunque Plato Bulk Dos siga en papelera (SoftDeleted)
        $this->actingAs($this->admin)->delete(route('products.destroy', $platoVivo))->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $platoVivo->id]);

        $this->actingAs($this->admin)->delete(route('products.destroy', $insumoEnUso))->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $insumoEnUso->id]);
    }
}

