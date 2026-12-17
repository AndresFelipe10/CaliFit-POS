<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionIngredient;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Services\Kitchen\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BulkSoftDeleteAndGroupReplaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $role = Role::firstOrCreate(['slug' => Role::ROLE_ADMIN], ['name' => 'Administrador']);
        $this->admin = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_option_group_replacement_deducts_only_agrandado_instead_of_summing(): void
    {
        $cat = Category::create(['name' => 'Almuerzos', 'is_active' => true]);
        $arroz = Product::create([
            'sku' => 'INS-ARR', 'nombre' => 'Arroz', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'stock' => 5000, 'stock_minimo' => 500, 'precio_venta' => 0, 'activo' => true,
        ]);
        $carne = Product::create([
            'sku' => 'INS-CAR', 'nombre' => 'Carne de Res', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'stock' => 5000, 'stock_minimo' => 500, 'precio_venta' => 0, 'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-EJE', 'nombre' => 'Ejecutivo Fit', 'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD', 'category_id' => $cat->id, 'stock' => 0, 'stock_minimo' => 5, 'precio_venta' => 20000, 'activo' => true,
        ]);
        $recipe = Recipe::create(['producto_plato_id' => $plato->id, 'nombre' => 'Receta Ejecutivo', 'activa' => true]);
        RecipeItem::create(['receta_id' => $recipe->id, 'ingrediente_id' => $arroz->id, 'cantidad_por_porcion' => 150, 'unidad' => 'GRAMO']);

        $grpProt = ProductOptionGroup::create(['product_id' => $plato->id, 'nombre' => 'Proteína', 'requerido' => true, 'orden' => 0]);
        $optCarne120 = ProductOption::create(['group_id' => $grpProt->id, 'nombre' => 'Carne 120g', 'precio_extra' => 0, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optCarne120->id, 'ingrediente_id' => $carne->id, 'cantidad_por_porcion' => 120, 'unidad' => 'GRAMO']);

        $grpAgrandado = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Agrandado',
            'requerido' => false,
            'replaces_group_id' => $grpProt->id,
            'orden' => 1,
        ]);
        $optCarne200 = ProductOption::create(['group_id' => $grpAgrandado->id, 'nombre' => 'Agrandar Carne 200g', 'precio_extra' => 15000, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optCarne200->id, 'ingrediente_id' => $carne->id, 'cantidad_por_porcion' => 200, 'unidad' => 'GRAMO']);

        $service = app(RecipeService::class);

        // Solo Proteína elegida -> 120g
        $resNormal = $service->calculateItemConsumption($plato, 1, [], [$optCarne120->id]);
        $this->assertSame(150.0, (float) $resNormal['consolidated_ingredients'][$arroz->id]);
        $this->assertSame(120.0, (float) $resNormal['consolidated_ingredients'][$carne->id]);

        // Proteína 120g + Agrandado 200g -> solo descuenta 200g (NO 320g)
        $resReplaced = $service->calculateItemConsumption($plato, 1, [], [$optCarne120->id, $optCarne200->id]);
        $this->assertSame(150.0, (float) $resReplaced['consolidated_ingredients'][$arroz->id]);
        $this->assertSame(200.0, (float) $resReplaced['consolidated_ingredients'][$carne->id]);
    }

    public function test_soft_delete_product_preserves_historical_sales_and_frees_sku(): void
    {
        $prod = Product::create([
            'sku' => 'SUP-TEST-01', 'nombre' => 'Agua 500ml', 'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD', 'stock' => 10, 'stock_minimo' => 2, 'precio_venta' => 3000, 'activo' => true,
        ]);

        $sale = Sale::create([
            'invoice_number' => 'FAC-TEST-1',
            'user_id' => $this->admin->id,
            'customer_name' => 'Cliente Test',
            'subtotal' => 3000,
            'total' => 3000,
            'status' => 'completed',
        ]);
        $detail = SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $prod->id,
            'quantity' => 1,
            'unit_price' => 3000,
            'subtotal' => 3000,
        ]);
        InventoryMovement::create([
            'product_id' => $prod->id,
            'user_id' => $this->admin->id,
            'type' => InventoryMovement::TYPE_AJUSTE,
            'quantity' => 10,
            'previous_stock' => 0,
            'new_stock' => 10,
            'reason' => 'Stock inicial',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('products.destroy', $prod));
        $response->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $prod->id]);
        $this->assertNull(Product::find($prod->id));

        // Venta histórica sigue intacta y resuelve el nombre original del producto
        $detailFresh = SaleDetail::with('product')->find($detail->id);
        $this->assertNotNull($detailFresh->product);
        $this->assertSame('Agua 500ml', $detailFresh->product->nombre);

        // El SKU original queda libre para crear un producto nuevo
        $recreated = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Agua 500ml Nueva',
            'sku' => 'SUP-TEST-01',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock' => 5,
            'stock_minimo' => 2,
            'precio_venta' => 3500,
        ]);
        $recreated->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['sku' => 'SUP-TEST-01', 'nombre' => 'Agua 500ml Nueva', 'deleted_at' => null]);
    }

    public function test_bulk_create_csv_and_recipe_search_work(): void
    {
        $csv = "nombre;tipo_producto;unidad_base;categoria;precio_compra;precio_venta;stock_inicial;stock_minimo;sku\n"
             . "Pollo Masivo;INSUMO;GRAMO;Carnes;15;0;2500;500;\n"
             . "Bowl Masivo;PLATO;UNIDAD;Especiales;0;25000;0;5;BOWL-MAS-1\n";

        $file = UploadedFile::fake()->createWithContent('productos.csv', $csv);

        $res = $this->actingAs($this->admin)->post(route('products.bulk.store'), [
            'csv_file' => $file,
        ]);
        $res->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', ['nombre' => 'Pollo Masivo', 'tipo_producto' => 'INSUMO', 'unidad_base' => 'GRAMO']);
        $this->assertDatabaseHas('products', ['nombre' => 'Bowl Masivo', 'sku' => 'BOWL-MAS-1', 'tipo_producto' => 'PLATO']);

        $searchRes = $this->actingAs($this->admin)->get(route('recipes.index', ['search' => 'Bowl Masivo']));
        $searchRes->assertOk();
        $searchRes->assertSee('Bowl Masivo');
    }

    public function test_insumo_supports_unidad_and_preparacion_appears_in_recipes_pos_and_tables(): void
    {
        $category = Category::create(['name' => 'Bebidas y Batidos', 'is_active' => true]);

        // 1. Insumo medido en UNIDAD (e.g. Huevos, Panes, Scoop) debe guardarse sin error
        $resInsumo = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Pan Brioche',
            'sku' => 'INS-PAN-UND',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $category->id,
            'stock' => 24,
            'stock_minimo' => 5,
            'precio_compra' => 800,
            'precio_venta' => 0,
        ]);
        $resInsumo->assertRedirect(route('products.index'));
        $insumo = Product::where('sku', 'INS-PAN-UND')->firstOrFail();

        // 2. Preparacion / Batido creado por catálogo debe generar receta y verse en Recetas, POS y Mesas
        $resBatido = $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Batido Proteico Fresa',
            'sku' => 'PREP-BAT-FRESA',
            'tipo_producto' => 'PREPARACION',
            'unidad_base' => 'UNIDAD',
            'category_id' => $category->id,
            'stock' => 0,
            'stock_minimo' => 5,
            'precio_compra' => 0,
            'precio_venta' => 14000,
        ]);
        $resBatido->assertRedirect(route('products.index'));
        $batido = Product::where('sku', 'PREP-BAT-FRESA')->firstOrFail();

        $this->actingAs($this->admin)->get(route('recipes.index', ['search' => 'Batido Proteico Fresa']))
            ->assertOk()
            ->assertSee('Batido Proteico Fresa');

        $this->actingAs($this->admin)->put(route('recipes.update', $batido), [
            'items' => [
                ['ingrediente_id' => $insumo->id, 'cantidad_por_porcion' => 1],
            ],
        ])->assertRedirect(route('recipes.index', ['search' => 'Batido Proteico Fresa']));

        // 3. Mostrador POS y Mesas muestran el Batido (PREPARACION) pero NUNCA el INSUMO
        $posRes = $this->actingAs($this->admin)->get(route('pos.index'));
        $posRes->assertOk();
        $posRes->assertSee('Batido Proteico Fresa');
        $posRes->assertDontSee('Pan Brioche');

        $tablesRes = $this->actingAs($this->admin)->get(route('restaurant.tables.index'));
        $tablesRes->assertOk();
        $tablesRes->assertSee('Batido Proteico Fresa');
        $tablesRes->assertDontSee('Pan Brioche');
        $tablesRes->assertSee('califit-product-picker');
        $tablesRes->assertSee('picker-cat-pill');
        $tablesRes->assertDontSee('picker-type-pill');
    }

    public function test_additions_index_search_filters_by_name_and_status(): void
    {
        \App\Models\Addition::create(['nombre' => 'Aguacate Extra 80g', 'precio' => 4000, 'activo' => true]);
        \App\Models\Addition::create(['nombre' => 'Queso Parmesano Extra', 'precio' => 3500, 'activo' => false]);

        $resSearch = $this->actingAs($this->admin)->get(route('additions.index', ['search' => 'Aguacate']));
        $resSearch->assertOk();
        $resSearch->assertSee('Aguacate Extra 80g');
        $resSearch->assertDontSee('Queso Parmesano Extra');

        $resInactive = $this->actingAs($this->admin)->get(route('additions.index', ['status' => 'inactive']));
        $resInactive->assertOk();
        $resInactive->assertSee('Queso Parmesano Extra');
        $resInactive->assertDontSee('Aguacate Extra 80g');
    }

    public function test_soft_delete_truncates_max_length_sku_safely_and_employee_is_forbidden_from_bulk_and_duplicate(): void
    {
        $maxSku = str_repeat('X', 50);
        $product = Product::create([
            'sku' => $maxSku,
            'nombre' => 'Producto SKU Largo',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock' => 2,
            'stock_minimo' => 1,
            'precio_compra' => 5000,
            'precio_venta' => 10000,
            'activo' => true,
        ]);

        $employeeRole = Role::firstOrCreate(['slug' => Role::ROLE_EMPLOYEE], ['name' => 'Empleado']);
        $employee = User::create([
            'role_id' => $employeeRole->id,
            'name' => 'Empleado Restringido',
            'email' => 'emp.bulk.test@califit.com',
            'password' => bcrypt('Secret123#'),
            'is_active' => true,
        ]);

        $this->actingAs($employee)->get(route('products.bulk'))->assertStatus(403);
        $this->actingAs($employee)->post(route('products.bulk.store'), [])->assertStatus(403);
        $this->actingAs($employee)->post(route('products.duplicate', $product))->assertStatus(403);

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $trashed = Product::withTrashed()->findOrFail($product->id);
        $this->assertNotNull($trashed->deleted_at);
        $this->assertLessThanOrEqual(50, mb_strlen($trashed->sku));
        $this->assertStringEndsWith('_DEL_' . $product->id, $trashed->sku);

        // El SKU original de 50 caracteres queda libre para reutilizarse
        $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Producto SKU Largo Reutilizado',
            'sku' => $maxSku,
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'stock' => 1,
            'stock_minimo' => 1,
            'precio_compra' => 5000,
            'precio_venta' => 10000,
        ])->assertRedirect(route('products.index'));
    }

    public function test_update_recipe_rejects_self_reference_out_of_range_and_cyclic_replaces_group_index(): void
    {
        $insumo = Product::create([
            'sku' => 'INS-CYCLE-01',
            'nombre' => 'Pechuga Ciclo',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $dish = Product::create([
            'sku' => 'PLA-CYCLE-01',
            'nombre' => 'Plato Ciclo Test',
            'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD',
            'stock' => 0,
            'stock_minimo' => 0,
            'precio_compra' => 0,
            'precio_venta' => 25000,
            'activo' => true,
        ]);

        // 1. Auto-referencia (0 -> 0)
        $this->actingAs($this->admin)->put(route('recipes.update', $dish), [
            'option_groups' => [
                [
                    'nombre' => 'Proteína',
                    'requerido' => '1',
                    'replaces_group_index' => 0,
                    'options' => [
                        ['nombre' => 'Pollo', 'precio_extra' => 0, 'ingredients' => [['ingrediente_id' => $insumo->id, 'cantidad_por_porcion' => 150]]],
                    ],
                ],
            ],
        ])->assertSessionHasErrors('option_groups.0.replaces_group_index');

        // 2. Ciclo mutuo (0 -> 1 y 1 -> 0)
        $this->actingAs($this->admin)->put(route('recipes.update', $dish), [
            'option_groups' => [
                [
                    'nombre' => 'Proteína',
                    'requerido' => '1',
                    'replaces_group_index' => 1,
                    'options' => [
                        ['nombre' => 'Pollo', 'precio_extra' => 0, 'ingredients' => [['ingrediente_id' => $insumo->id, 'cantidad_por_porcion' => 150]]],
                    ],
                ],
                [
                    'nombre' => 'Agrandado',
                    'requerido' => '0',
                    'replaces_group_index' => 0,
                    'options' => [
                        ['nombre' => 'Pollo 250g', 'precio_extra' => 5000, 'ingredients' => [['ingrediente_id' => $insumo->id, 'cantidad_por_porcion' => 250]]],
                    ],
                ],
            ],
        ])->assertSessionHasErrors('option_groups.0.replaces_group_index');
    }
}
