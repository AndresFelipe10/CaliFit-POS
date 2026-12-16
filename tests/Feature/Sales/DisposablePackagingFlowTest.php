<?php

namespace Tests\Feature\Sales;

use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\RestaurantOrder;
use App\Models\RestaurantOrderItem;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\Sales\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisposablePackagingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $cajero;
    protected Customer $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $roleEmployee = Role::firstOrCreate(
            ['slug' => Role::ROLE_EMPLOYEE],
            ['name' => 'Empleado POS']
        );

        $this->cajero = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Cajero Desechable',
            'email' => 'cajero-desechable@califit.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->cliente = Customer::create([
            'document' => '222222222222',
            'name' => 'CONSUMIDOR FINAL',
            'is_active' => true,
        ]);
    }

    public function test_pos_takeout_charges_custom_disposable_quantity_and_deducts_inventory(): void
    {
        $this->actingAs($this->cajero);

        $catInsumos = Category::create(['name' => 'Insumos', 'is_active' => true]);
        $catBebidas = Category::create(['name' => 'Bebidas', 'is_active' => true]);

        $desechable = Product::create([
            'sku' => 'INS-DES-01',
            'nombre' => 'Desechable',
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
            'category_id' => $catInsumos->id,
            'stock' => 10.0,
            'stock_minimo' => 2.0,
            'precio_compra' => 500.0,
            'precio_venta' => 0.0,
            'activo' => true,
        ]);

        $bebida = Product::create([
            'sku' => 'BEB-001',
            'nombre' => 'Limonada Natural',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'bebida',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catBebidas->id,
            'stock' => 20.0,
            'stock_minimo' => 2.0,
            'precio_compra' => 2000.0,
            'precio_venta' => 5000.0,
            'activo' => true,
        ]);

        $response = $this->postJson(route('pos.store'), [
            'order_type' => 'takeout',
            'customer_id' => $this->cliente->id,
            'customer_name' => $this->cliente->name,
            'customer_document' => $this->cliente->document,
            'packaging_fee' => 4000,
            'disposable_quantity' => 2,
            'items' => [
                [
                    'product_id' => $bebida->id,
                    'quantity' => 1,
                ],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 9000,
                    'cash_received' => 10000,
                ],
            ],
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);

        $sale = Sale::with('details')->findOrFail($response->json('sale_id'));
        $this->assertEquals(9000.00, (float) $sale->total);
        $this->assertEquals(4000.00, (float) $sale->packaging_fee);
        $this->assertEquals('takeout', $sale->order_type);

        $desechable->refresh();
        $bebida->refresh();
        $this->assertEquals(8.0, (float) $desechable->stock);
        $this->assertEquals(19.0, (float) $bebida->stock);

        $this->assertTrue(
            InventoryMovement::where('product_id', $desechable->id)
                ->where('reference_type', Sale::class)
                ->where('reference_id', $sale->id)
                ->where('type', InventoryMovement::TYPE_SALIDA_VENTA)
                ->where('quantity', 2.0)
                ->exists()
        );

        app(SaleService::class)->cancelSale($sale, $this->cajero, 'Prueba reversión desechable');
        $desechable->refresh();
        $bebida->refresh();
        $this->assertEquals(10.0, (float) $desechable->stock);
        $this->assertEquals(20.0, (float) $bebida->stock);
    }

    public function test_table_order_can_add_disposable_for_leftovers_and_settle_with_inventory_deduction(): void
    {
        $this->actingAs($this->cajero);

        $catInsumos = Category::create(['name' => 'Insumos', 'is_active' => true]);
        $catSups = Category::create(['name' => 'Suplementos', 'is_active' => true]);

        $desechable = Product::create([
            'sku' => 'INS-DES-02',
            'nombre' => 'Desechable',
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
            'category_id' => $catInsumos->id,
            'stock' => 5.0,
            'stock_minimo' => 1.0,
            'precio_compra' => 400.0,
            'precio_venta' => 0.0,
            'activo' => true,
        ]);

        $productoMesa = Product::create([
            'sku' => 'SUP-COM-01',
            'nombre' => 'Bowl Proteico',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'suplemento',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catSups->id,
            'stock' => 10.0,
            'stock_minimo' => 1.0,
            'precio_compra' => 8000.0,
            'precio_venta' => 18000.0,
            'activo' => true,
        ]);

        $mesa = RestaurantTable::create([
            'name' => 'Mesa 1',
            'capacity' => 4,
            'status' => 'occupied',
            'is_active' => true,
        ]);

        $order = RestaurantOrder::create([
            'table_id' => $mesa->id,
            'user_id' => $this->cajero->id,
            'order_number' => 'ORD-000501',
            'order_type' => 'table',
            'status' => 'in_kitchen',
            'subtotal' => 18000.0,
            'total' => 18000.0,
        ]);

        RestaurantOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $productoMesa->id,
            'quantity' => 1,
            'unit_price' => 18000.0,
            'subtotal' => 18000.0,
            'status' => 'kitchen',
            'printed_to_kitchen' => true,
            'batch_number' => 1,
        ]);

        // Cliente no alcanzó a comer todo y pide 2 desechables a $2.000 c/u
        $addResp = $this->postJson(route('restaurant.orders.add-disposable', $order), [
            'quantity' => 2,
            'unit_price' => '2.000',
            'notes' => 'Para llevar sobrante',
        ]);

        $addResp->assertStatus(201)
            ->assertJson([
                'success' => true,
                'order_total' => 22000.0,
            ]);

        $order->refresh();
        $this->assertEquals(22000.00, (float) $order->total);

        // Validar Cero Stock Negativo si intentan agregar más de lo que queda
        $overResp = $this->postJson(route('restaurant.orders.add-disposable', $order), [
            'quantity' => 4,
            'unit_price' => 2000,
        ]);
        $overResp->assertStatus(422);

        // Liquidar mesa completa
        $settleResp = $this->postJson(route('restaurant.orders.settle', $order), [
            'customer_id' => $this->cliente->id,
            'items' => [
                ['product_id' => $productoMesa->id, 'quantity' => 1],
                ['product_id' => $desechable->id, 'quantity' => 2],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 22000,
                    'cash_received' => 22000,
                ],
            ],
            'print_receipt' => false,
        ]);

        $settleResp->assertStatus(200)->assertJson(['success' => true]);

        $sale = Sale::with('details')->findOrFail($settleResp->json('sale_id'));
        $this->assertEquals(22000.00, (float) $sale->total);

        $dispDetail = $sale->details->firstWhere('product_id', $desechable->id);
        $this->assertNotNull($dispDetail, 'El desechable debe quedar registrado en el detalle de la venta.');
        $this->assertEquals(2000.00, (float) $dispDetail->unit_price);
        $this->assertEquals(4000.00, (float) $dispDetail->subtotal);

        $desechable->refresh();
        $productoMesa->refresh();
        $mesa->refresh();

        $this->assertEquals(3.0, (float) $desechable->stock);
        $this->assertEquals(9.0, (float) $productoMesa->stock);
        $this->assertEquals('available', $mesa->status);

        // Al anular la venta, se revierte el stock del desechable también
        app(SaleService::class)->cancelSale($sale, $this->cajero, 'Anulación prueba mesa desechable');
        $desechable->refresh();
        $this->assertEquals(5.0, (float) $desechable->stock);
    }

    public function test_add_disposable_returns_clear_error_when_disposable_product_does_not_exist(): void
    {
        $this->actingAs($this->cajero);

        $mesa = RestaurantTable::create([
            'name' => 'Mesa 2',
            'capacity' => 4,
            'status' => 'occupied',
            'is_active' => true,
        ]);

        $order = RestaurantOrder::create([
            'table_id' => $mesa->id,
            'user_id' => $this->cajero->id,
            'order_number' => 'ORD-000502',
            'order_type' => 'table',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
        ]);

        $resp = $this->postJson(route('restaurant.orders.add-disposable', $order), [
            'quantity' => 1,
            'unit_price' => 2000,
        ]);

        $resp->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringContainsString('Desechable', (string) $resp->json('message'));
    }

    public function test_admin_can_configure_disposable_mode_and_price_for_pos(): void
    {
        $roleAdmin = Role::firstOrCreate(
            ['slug' => Role::ROLE_ADMIN],
            ['name' => 'Administrador']
        );
        $admin = User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin Desechable',
            'email' => 'admin-desechable@califit.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $catInsumos = Category::create(['name' => 'Insumos Config', 'is_active' => true]);
        $desechable = Product::create([
            'sku' => 'INS-CFG-01',
            'nombre' => 'Desechables',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'controla_stock' => true,
            'visible_en_mesas' => false,
            'visible_en_mostrador' => false,
            'visible_en_kova' => false,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catInsumos->id,
            'stock' => 50.0,
            'stock_minimo' => 5.0,
            'precio_venta' => 0.0,
            'activo' => true,
        ]);

        $this->actingAs($admin)->post(route('products.disposable-config'), [
            'disposable_billing_mode' => 'por_domicilio',
            'disposable_default_price' => '2.500',
        ])->assertRedirect();

        $this->assertEquals(2500.00, (float) $desechable->fresh()->precio_venta);

        $posRes = $this->actingAs($admin)->get(route('pos.index'));
        $posRes->assertStatus(200);
        $posRes->assertSee('summaryPackagingRow', false);
        $posRes->assertSee('payModalPackagingRow', false);
        $posRes->assertSee('POS_DISPOSABLE_DEFAULT_MODE = "general"', false);
    }
}
