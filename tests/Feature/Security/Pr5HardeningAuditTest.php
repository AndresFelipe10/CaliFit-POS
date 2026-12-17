<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\User;
use App\Services\Restaurant\RestaurantOrderService;
use App\Services\Sales\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pr5HardeningAuditTest extends TestCase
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
            'name' => 'Admin Audit PR5',
            'email' => 'admin-pr5@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Mesero Audit PR5',
            'email' => 'mesero-pr5@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_sin_control_product_sells_freely_across_pos_table_and_kova_without_recipe_or_stock_deduction(): void
    {
        $bebidasCat = Category::where('name', 'Bebidas')->firstOrFail();

        $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Agua Con Limon Sin Control',
            'item_scope' => 'menu',
            'category_id' => $bebidasCat->id,
            'stock_mode' => 'sin_control',
            'unidad' => 'unidad',
            'precio_venta' => '3000',
            'stock' => '0',
            'stock_minimo' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        $product = Product::where('nombre', 'Agua Con Limon Sin Control')->firstOrFail();
        $this->assertFalse($product->controla_stock);
        $this->assertFalse($product->usesRecipe());
        $this->assertNull($product->receta);
        $this->assertEquals(0.0, (float) $product->stock);

        // 1. Venta directa POS (SaleService) sin receta y con stock 0
        $sale = app(SaleService::class)->processSale([
            'order_type' => 'retail',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => 6000],
            ],
        ], $this->admin);

        $this->assertSame('completed', $sale->status);
        $this->assertEquals(0.0, (float) $product->fresh()->stock);

        // 2. Comanda en mesa + liquidación (RestaurantOrderService)
        $table = RestaurantTable::create([
            'name' => 'Mesa Sin Control PR5',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $orderService = app(RestaurantOrderService::class);
        $order = $orderService->openTableOrder($this->admin->id, [
            'table_id' => $table->id,
            'guest_count' => 1,
        ]);
        $orderService->addItemsToOrder($order, [
            ['product_id' => $product->id, 'quantity' => 1],
        ]);
        $settled = $orderService->settleOrder($order->fresh(), [
            'payments' => [
                ['method' => 'cash', 'amount' => 3000],
            ],
        ], $this->admin);

        $this->assertSame('completed', $settled->status);
        $this->assertEquals(0.0, (float) $product->fresh()->stock);

        // 3. KOVA /catalog reporta agotado=false y /orders completa 201
        config([
            'services.kova.enabled' => true,
            'services.kova.token' => 'kova-pr5-secret-token',
            'services.kova.empresa_id' => '1',
            'services.kova.system_user_email' => $this->admin->email,
        ]);

        $catalogResp = $this->withHeaders([
            'X-Kova-Token' => 'kova-pr5-secret-token',
            'X-Kova-Empresa-Id' => '1',
        ])->getJson('/api/integrations/kova/catalog')->assertOk();

        $catalogItem = collect($catalogResp->json('products'))->firstWhere('sku', $product->sku);
        $this->assertNotNull($catalogItem);
        $this->assertFalse($catalogItem['agotado']);
        $this->assertTrue($catalogItem['disponible']);

        $this->withHeaders([
            'X-Kova-Token' => 'kova-pr5-secret-token',
            'X-Kova-Empresa-Id' => '1',
        ])->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'KOVA-PR5-SINCTRL-01',
            'order_type' => 'delivery',
            'payment_method' => 'cash',
            'items' => [
                [
                    'sku' => $product->sku,
                    'nombre' => $product->nombre,
                    'cantidad' => 1,
                    'precio' => 3000,
                ],
            ],
        ])->assertStatus(201)->assertJsonPath('ok', true);

        $this->assertEquals(0.0, (float) $product->fresh()->stock);
    }

    public function test_insumos_without_category_and_tampered_visibility_flags_are_strictly_hidden_from_sales_and_kova(): void
    {
        // Crear insumo SIN item_scope pero con tipo=insumo e intentando forzar visibilidad=1
        $this->actingAs($this->admin)->post(route('products.store'), [
            'nombre' => 'Creatina Polvo Tamper',
            'tipo' => 'insumo',
            'insumo_tipo' => 'deportivo',
            'unidad' => 'g',
            'stock' => '500',
            'stock_minimo' => '100',
            'precio_venta' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        $insumo = Product::where('nombre', 'Creatina Polvo Tamper')->firstOrFail();
        $this->assertNull($insumo->category_id);
        $this->assertSame('deportivo', $insumo->insumo_tipo);
        $this->assertFalse($insumo->visible_en_mesas);
        $this->assertFalse($insumo->visible_en_mostrador);
        $this->assertFalse($insumo->visible_en_kova);
        $this->assertTrue($insumo->usable_en_recetas);

        // Editar intentando forzar visibilidad=1 tampoco debe lograrlo
        $this->actingAs($this->admin)->put(route('products.update', $insumo), [
            'nombre' => 'Creatina Polvo Tamper Edit',
            'sku' => $insumo->sku,
            'tipo' => 'insumo',
            'insumo_tipo' => 'deportivo',
            'unidad' => 'g',
            'stock_minimo' => '100',
            'precio_venta' => '0',
            '_has_flags' => '1',
            'visible_en_mesas' => '1',
            'visible_en_mostrador' => '1',
            'visible_en_kova' => '1',
        ])->assertRedirect(route('products.index'));

        $insumo->refresh();
        $this->assertFalse($insumo->visible_en_mesas);
        $this->assertFalse($insumo->visible_en_mostrador);
        $this->assertFalse($insumo->visible_en_kova);

        // Confirmar que KOVA /catalog no expone este insumo
        config([
            'services.kova.enabled' => true,
            'services.kova.token' => 'kova-pr5-secret-token',
            'services.kova.empresa_id' => '1',
        ]);

        $catalogResp = $this->withHeaders([
            'X-Kova-Token' => 'kova-pr5-secret-token',
            'X-Kova-Empresa-Id' => '1',
        ])->getJson('/api/integrations/kova/catalog')->assertOk();

        $this->assertNull(collect($catalogResp->json('products'))->firstWhere('sku', $insumo->sku));
    }

    public function test_bulk_store_supports_bebida_agua_enforces_rbac_and_guards_stock_overflow(): void
    {
        // Employee recibe 403
        $this->actingAs($this->employee)->post(route('products.bulk.store'), [
            'rows' => [
                ['nombre' => 'Agua Test RBAC', 'tipo_producto' => 'AGUA', 'unidad_base' => 'UNIDAD', 'precio_venta' => '3000'],
            ],
        ])->assertStatus(403);

        // Overflow de stock en carga masiva se rechaza limpiamente sin HTTP 500
        $this->actingAs($this->admin)->post(route('products.bulk.store'), [
            'rows' => [
                [
                    'nombre' => 'Agua Overflow Bulk',
                    'tipo_producto' => 'AGUA',
                    'unidad_base' => 'UNIDAD',
                    'precio_venta' => '3500',
                    'stock_inicial' => '999999999999',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('products', ['nombre' => 'Agua Overflow Bulk']);

        // Carga válida con BEBIDA + INSUMO
        $this->actingAs($this->admin)->post(route('products.bulk.store'), [
            'rows' => [
                [
                    'nombre' => 'Gatorade Azul 500ml',
                    'tipo_producto' => 'BEBIDA',
                    'unidad_base' => 'UNIDAD',
                    'categoria' => 'Bebidas',
                    'precio_compra' => '2500',
                    'precio_venta' => '5500',
                    'stock_inicial' => '12',
                    'stock_minimo' => '4',
                ],
                [
                    'nombre' => 'Pulpa de Mora Bulk',
                    'tipo_producto' => 'INSUMO',
                    'unidad_base' => 'GRAMO',
                    'precio_compra' => '15',
                    'precio_venta' => '0',
                    'stock_inicial' => '2000',
                    'stock_minimo' => '500',
                ],
            ],
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $gatorade = Product::where('nombre', 'Gatorade Azul 500ml')->firstOrFail();
        $this->assertSame('bebida', $gatorade->tipo);
        $this->assertTrue($gatorade->controla_stock);

        $pulpa = Product::where('nombre', 'Pulpa de Mora Bulk')->firstOrFail();
        $this->assertSame('insumo', $pulpa->tipo);
        $this->assertSame('bebidas', $pulpa->insumo_tipo);
        $this->assertFalse($pulpa->visible_en_mesas);
        $this->assertFalse($pulpa->visible_en_kova);
    }

    public function test_sticky_filters_ignore_page_and_unknown_params_and_clear_cleanly(): void
    {
        $product = Product::create([
            'sku' => 'BEB-ST-PR5',
            'nombre' => 'Agua Sticky PR5',
            'tipo' => 'agua',
            'unidad' => 'unidad',
            'precio_venta' => 3000,
            'stock' => 10,
            'activo' => true,
        ]);

        // Enviar page=3 y parámetro no permitido junto con tipo=bebida
        $this->actingAs($this->admin)
            ->get(route('products.index', [
                'tipo' => 'bebida',
                'page' => '3',
                'malicious_param' => '<script>alert(1)</script>',
            ]))
            ->assertOk();

        $this->assertSame(['tipo' => 'bebida'], session('sticky_filters.products'));

        // Al alternar estado, redirige preservando solo allowlist (SIN page ni malicious_param)
        $this->actingAs($this->admin)
            ->patch(route('products.toggle-status', $product))
            ->assertRedirect(route('products.index', ['tipo' => 'bebida']));

        // Limpiar filtros borra sesión y deja flash para limpiar localStorage
        $this->actingAs($this->admin)
            ->get(route('products.index', ['clear_filters' => 1]))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('cleared_sticky_filter', 'products');

        $this->assertNull(session('sticky_filters.products'));
    }
}
