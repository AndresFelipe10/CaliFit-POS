<?php

namespace Tests\Feature\Catalog;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StickyFiltersPersistenceTest extends TestCase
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

    public function test_products_recipes_additions_and_inventory_preserve_filters_until_cleared(): void
    {
        $admin = $this->makeAdmin();

        $catBeb = Category::create(['name' => 'Bebidas', 'tipo' => 'bebida', 'is_active' => true]);
        $catPla = Category::create(['name' => 'Platos', 'tipo' => 'plato', 'is_active' => true]);
        $catIns = Category::create(['name' => 'Insumos', 'tipo' => 'insumo', 'is_active' => true]);

        $bebida = Product::create([
            'sku' => 'BEB-STICKY-1',
            'nombre' => 'Gaseosa Naranja Sticky',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'category_id' => $catBeb->id,
            'precio_venta' => 4500,
            'stock' => 15,
            'activo' => true,
        ]);

        $insumo = Product::create([
            'sku' => 'INS-STICKY-1',
            'nombre' => 'Pollo Desmechado Sticky',
            'tipo' => 'insumo',
            'unidad' => 'g',
            'category_id' => $catIns->id,
            'stock' => 5000,
            'activo' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-STICKY-1',
            'nombre' => 'Bowl Pollo Sticky',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'category_id' => $catPla->id,
            'precio_venta' => 24000,
            'activo' => true,
        ]);

        $addition = Addition::create([
            'nombre' => 'Extra Queso Sticky',
            'precio' => 3000,
            'activo' => true,
        ]);

        // 1. Productos: filtrar tipo=bebida + search y alternar estado mantiene los filtros
        $this->actingAs($admin)->get(route('products.index', ['tipo' => 'bebida', 'search' => 'Gaseosa']))->assertOk();
        $this->actingAs($admin)->patch(route('products.toggle-status', $bebida))
            ->assertRedirect(route('products.index', ['search' => 'Gaseosa', 'tipo' => 'bebida']));

        $this->actingAs($admin)->get(route('products.index', ['clear_filters' => 1]))
            ->assertRedirect(route('products.index'));

        // 2. Recetas: filtrar y guardar fórmula mantiene los filtros
        $this->actingAs($admin)->get(route('recipes.index', ['search' => 'Bowl', 'status' => 'pending']))->assertOk();
        $this->actingAs($admin)->put(route('recipes.update', $plato), [
            'items' => [
                ['ingrediente_id' => $insumo->id, 'cantidad_por_porcion' => 150],
            ],
        ])->assertRedirect(route('recipes.index', ['search' => 'Bowl', 'status' => 'pending']));

        // 3. Adiciones: filtrar y alternar estado mantiene los filtros
        $this->actingAs($admin)->get(route('additions.index', ['search' => 'Queso', 'status' => 'active']))->assertOk();
        $this->actingAs($admin)->patch(route('additions.toggle-status', $addition))
            ->assertRedirect(route('additions.index', ['search' => 'Queso', 'status' => 'active']));

        // 4. Inventario: filtrar tipo=bebida y registrar entrada mantiene los filtros
        $this->actingAs($admin)->get(route('inventory.index', ['tipo' => 'bebida', 'search' => 'Naranja']))->assertOk();
        $this->actingAs($admin)->post(route('inventory.entries.store'), [
            'product_id' => $bebida->id,
            'purchase_quantity' => 6,
            'purchase_unit' => 'unidad',
            'notes' => 'Reposición prueba',
        ])->assertRedirect(route('inventory.index', ['search' => 'Naranja', 'tipo' => 'bebida']));
    }
}
