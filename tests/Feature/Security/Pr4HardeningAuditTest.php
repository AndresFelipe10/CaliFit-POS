<?php

namespace Tests\Feature\Security;

use App\Models\AppSetting;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RestaurantOrder;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\User;
use App\Support\CatalogClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pr4HardeningAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $roleAdmin = Role::firstOrCreate(
            ['slug' => Role::ROLE_ADMIN],
            ['name' => 'Administrador']
        );

        $roleEmployee = Role::firstOrCreate(
            ['slug' => Role::ROLE_EMPLOYEE],
            ['name' => 'Empleado POS']
        );

        $this->admin = User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin Audit PR4',
            'email' => 'admin-pr4@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Mesero Audit PR4',
            'email' => 'mesero-pr4@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_employee_receives_403_on_all_new_pr4_admin_routes(): void
    {
        $table = RestaurantTable::create([
            'name' => 'Mesa Prueba RBAC',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $this->actingAs($this->employee)
            ->post(route('products.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('products.disposable-config'), [
                'disposable_billing_mode' => 'por_plato',
                'disposable_default_price' => 2000,
            ])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('inventory.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('additions.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('additions.bulk-assign'), ['ids' => [1], 'assign_mode' => 'all'])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('additions.bulk-update'), ['ids' => [1], 'estado' => 'active'])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('categories.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('customers.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('expenses.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->post(route('sales.bulk-destroy'), ['ids' => [1]])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->put(route('restaurant.tables.update', $table), ['name' => 'Mesa Editada', 'capacity' => 6])
            ->assertStatus(403);

        $this->actingAs($this->employee)
            ->delete(route('restaurant.tables.destroy', $table))
            ->assertStatus(403);
    }

    public function test_converted_stock_overflow_returns_validation_error_instead_of_sql_out_of_range(): void
    {
        $insumo = Product::create([
            'sku' => 'INS-OVF-001',
            'nombre' => 'Pechuga de Pollo',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'stock' => 1000,
            'stock_minimo' => 500,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        // 999999999 kg = 999,999,999,000 g -> excede DECIMAL(12,3)
        $this->actingAs($this->admin)
            ->postJson(route('inventory.entries.store'), [
                'product_id' => $insumo->id,
                'purchase_unit' => 'kg',
                'purchase_quantity' => 999999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['purchase_quantity']);

        $this->actingAs($this->admin)
            ->postJson(route('expenses.store'), [
                'category' => 'supplies',
                'amount' => 50000,
                'issue_date' => date('Y-m-d'),
                'status' => 'paid',
                'paid_at' => date('Y-m-d'),
                'payment_method' => 'cash',
                'inventory_product_id' => $insumo->id,
                'purchase_unit' => 'kg',
                'purchase_quantity' => 999999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['purchase_quantity']);

        $this->actingAs($this->admin)
            ->postJson(route('products.store'), [
                'sku' => 'SUP-OVF-001',
                'nombre' => 'Proteina Overflow',
                'tipo' => 'suplemento',
                'tipo_producto' => 'SUPLEMENTO',
                'unidad' => 'unidad',
                'unidad_base' => 'UNIDAD',
                'stock' => 9999999999,
                'stock_minimo' => 1,
                'precio_compra' => 1000,
                'precio_venta' => 2000,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);
    }

    public function test_missing_disposable_product_degrades_gracefully_without_http_500(): void
    {
        // Asegurar que NO existe producto desechable activo en BD
        $this->assertNull(Product::findActiveDisposablePackagingProduct());

        // 1. Guardar app_settings funciona sin producto desechable creado todavía
        $this->actingAs($this->admin)
            ->post(route('products.disposable-config'), [
                'disposable_billing_mode' => 'por_domicilio',
                'disposable_default_price' => 2500,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('por_domicilio', AppSetting::getValue('disposable_billing_mode'));

        // 2. addDisposable en comanda activa devuelve 422 controlado (nunca 500)
        $table = RestaurantTable::create([
            'name' => 'Mesa Sin Desechable',
            'capacity' => 4,
            'status' => 'occupied',
            'is_active' => true,
        ]);

        $order = RestaurantOrder::create([
            'table_id' => $table->id,
            'user_id' => $this->admin->id,
            'order_number' => 'ORD-NODISP-01',
            'order_type' => 'table',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('restaurant.orders.add-disposable', $order), [
                'quantity' => 1,
                'unit_price' => 2000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. KOVA delivery con disposable_sku inexistente completa 201 sin error 500
        config([
            'services.kova.enabled' => true,
            'services.kova.token' => 'kova-test-secret-pr4',
            'services.kova.empresa_id' => '1',
            'services.kova.system_user_email' => $this->admin->email,
        ]);

        $insumoKova = Product::create([
            'sku' => 'INS-NODISP-01',
            'nombre' => 'Pollo Kova Test',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $platoKova = Product::create([
            'sku' => 'PLA-NODISP-01',
            'nombre' => 'Bowl Fit Sin Empaque',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'precio_venta' => 24000,
            'activo' => true,
        ]);

        $recipeKova = Recipe::create([
            'producto_plato_id' => $platoKova->id,
            'nombre' => 'Receta Bowl Fit Sin Empaque',
            'activa' => true,
        ]);

        RecipeItem::create([
            'receta_id' => $recipeKova->id,
            'ingrediente_id' => $insumoKova->id,
            'cantidad_por_porcion' => 120,
            'unidad' => 'GRAMO',
        ]);

        $this->withHeaders([
            'X-Kova-Token' => 'kova-test-secret-pr4',
            'X-Kova-Empresa-Id' => '1',
        ])->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'KOVA-NODISP-2026-01',
            'order_type' => 'delivery',
            'payment_method' => 'cash',
            'delivery_fee' => 3000,
            'packaging_fee' => 2000,
            'disposable_sku' => 'SKU-INEXISTENTE-999',
            'items' => [
                [
                    'sku' => 'PLA-NODISP-01',
                    'nombre' => 'Bowl Fit Sin Empaque',
                    'cantidad' => 1,
                    'precio' => 24000,
                ],
                [
                    'sku' => 'SKU-INEXISTENTE-999',
                    'nombre' => 'Empaque Desechable',
                    'tipo_item' => 'empaque',
                    'cantidad' => 1,
                    'precio' => 2000,
                ],
            ],
        ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true);
    }

    public function test_legacy_suplemento_classification_always_preserves_controla_stock(): void
    {
        $classified = CatalogClassification::classifyExistingProduct(
            nombre: 'Batido Proteico RTD Envasado',
            legacyTipo: 'SUPLEMENTO',
            legacyUnidadBase: 'UNIDAD',
            categoryName: 'Suplementación',
            categoryConfig: ['tipo' => 'suplemento', 'controla_stock' => true]
        );

        $this->assertTrue($classified['attributes']['controla_stock']);
        $this->assertTrue($classified['attributes']['visible_en_mesas']);
        $this->assertTrue($classified['attributes']['visible_en_mostrador']);
    }
}
