<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuCategoriesAndThreeInsumoTypesTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::firstOrCreate(['slug' => Role::ROLE_ADMIN], ['name' => 'Administrador']);

        return User::factory()->create([
            'role_id' => $role->id,
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_migration_seeds_five_default_menu_categories_and_hides_insumo_types_from_pos(): void
    {
        $admin = $this->adminUser();

        foreach (['Ejecutivos', 'Bandejas', 'Bebidas', 'Batidos', 'Platos Especiales'] as $name) {
            $this->assertDatabaseHas('categories', ['name' => $name]);
        }

        $bebidasCat = Category::where('name', 'Bebidas')->firstOrFail();
        $ejecutivosCat = Category::where('name', 'Ejecutivos')->firstOrFail();

        $this->actingAs($admin)->post(route('products.store'), [
            'nombre' => 'Botella Agua Brisa',
            'item_scope' => 'menu',
            'category_id' => $bebidasCat->id,
            'stock_mode' => 'stock_propio',
            'unidad' => 'unidad',
            'precio_venta' => '3500',
            'stock' => '20',
            'stock_minimo' => '5',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        $this->actingAs($admin)->post(route('products.store'), [
            'nombre' => 'Limonada de Panela Casera',
            'item_scope' => 'menu',
            'category_id' => $bebidasCat->id,
            'stock_mode' => 'receta',
            'unidad' => 'unidad',
            'precio_venta' => '5000',
            'stock' => '0',
            'stock_minimo' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        $this->actingAs($admin)->post(route('products.store'), [
            'nombre' => 'Hielo Adicional Vaso',
            'item_scope' => 'menu',
            'category_id' => $bebidasCat->id,
            'stock_mode' => 'sin_control',
            'unidad' => 'unidad',
            'precio_venta' => '1000',
            'stock' => '0',
            'stock_minimo' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        // Verificar los 3 modos en la misma categoría Bebidas
        $aguaBotella = Product::where('nombre', 'Botella Agua Brisa')->firstOrFail();
        $this->assertTrue($aguaBotella->controla_stock);
        $this->assertFalse($aguaBotella->usesRecipe());
        $this->assertTrue($aguaBotella->tracksOwnStock());

        $limonada = Product::where('nombre', 'Limonada de Panela Casera')->firstOrFail();
        $this->assertFalse($limonada->controla_stock);
        $this->assertTrue($limonada->usesRecipe());
        $this->assertDatabaseHas('recetas', ['producto_plato_id' => $limonada->id]);

        $hielo = Product::where('nombre', 'Hielo Adicional Vaso')->firstOrFail();
        $this->assertFalse($hielo->controla_stock);
        $this->assertFalse($hielo->usesRecipe());
        $this->assertFalse($hielo->tracksOwnStock());

        // Crear un Ejecutivo de prueba
        $this->actingAs($admin)->post(route('products.store'), [
            'nombre' => 'Ejecutivo del Día Pollo',
            'item_scope' => 'menu',
            'category_id' => $ejecutivosCat->id,
            'stock_mode' => 'receta',
            'unidad' => 'unidad',
            'precio_venta' => '20000',
            'stock_minimo' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        // Crear los 3 tipos de insumo: Cocina, Bebidas y Deportivo
        foreach ([
            ['nombre' => 'Pechuga de Pollo Cruda', 'insumo_tipo' => 'cocina'],
            ['nombre' => 'Pulpa de Maracuyá', 'insumo_tipo' => 'bebidas'],
            ['nombre' => 'Proteína Whey en Polvo', 'insumo_tipo' => 'deportivo'],
        ] as $ins) {
            $this->actingAs($admin)->post(route('products.store'), [
                'nombre' => $ins['nombre'],
                'item_scope' => 'insumo',
                'insumo_tipo' => $ins['insumo_tipo'],
                'stock_mode' => 'stock_propio',
                'unidad' => 'g',
                'stock' => '5000',
                'stock_minimo' => '500',
                '_has_flags' => '1',
                'controla_stock' => '1',
            ])->assertRedirect(route('products.index'));
        }

        foreach (['Pechuga de Pollo Cruda', 'Pulpa de Maracuyá', 'Proteína Whey en Polvo'] as $insName) {
            $p = Product::where('nombre', $insName)->firstOrFail();
            $this->assertSame('insumo', $p->tipo);
            $this->assertSame('INSUMO', $p->tipo_producto);
            $this->assertFalse($p->visible_en_mesas);
            $this->assertFalse($p->visible_en_mostrador);
            $this->assertFalse($p->visible_en_kova);
        }

        // Consumir flash de sesión de creación en /products antes de auditar /pos
        $this->actingAs($admin)->get(route('products.index'))->assertOk();

        // POS muestra solo categorías reales de carta, nunca insumos ni botones duplicados de tipo
        $posRes = $this->actingAs($admin)->get(route('pos.index'));
        $posRes->assertOk()
            ->assertSee('Ejecutivos')
            ->assertSee('Bandejas')
            ->assertSee('Bebidas')
            ->assertSee('Batidos')
            ->assertSee('Platos Especiales')
            ->assertSee('Botella Agua Brisa')
            ->assertSee('Hielo Adicional Vaso')
            ->assertDontSee('Pechuga de Pollo Cruda')
            ->assertDontSee('Proteína Whey en Polvo')
            ->assertDontSee('catalog-filter-btn');

        // Filtro por tipo de insumo en Inventario (tabla) y Catálogo
        $this->actingAs($admin)->get(route('inventory.index', ['insumo_tipo' => 'deportivo']))
            ->assertOk()
            ->assertSee('<div class="fw-bold text-dark">Proteína Whey en Polvo</div>', false)
            ->assertDontSee('<div class="fw-bold text-dark">Pechuga de Pollo Cruda</div>', false)
            ->assertDontSee('<div class="fw-bold text-dark">Pulpa de Maracuyá</div>', false);

        $this->actingAs($admin)->get(route('products.index', ['insumo_tipo' => 'bebidas']))
            ->assertOk()
            ->assertSee('Pulpa de Maracuyá')
            ->assertDontSee('Proteína Whey en Polvo');
    }
}
