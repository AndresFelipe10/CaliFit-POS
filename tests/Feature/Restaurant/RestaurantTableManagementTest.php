<?php

namespace Tests\Feature\Restaurant;

use App\Exceptions\InsufficientInventoryException;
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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantTableManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $mesero;
    protected Category $categoria;
    protected Product $productoSuplemento;

    protected function setUp(): void
    {
        parent::setUp();

        $roleAdmin = Role::firstOrCreate(
            ['slug' => Role::ROLE_ADMIN],
            ['name' => 'Administrador']
        );

        $roleEmployee = Role::firstOrCreate(
            ['slug' => Role::ROLE_EMPLOYEE],
            ['name' => 'Mesero / Empleado']
        );

        $this->admin = User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin CaliFit',
            'email' => 'admin_test@califit.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->mesero = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Mesero CaliFit',
            'email' => 'mesero_test@califit.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->categoria = Category::create([
            'name' => 'Suplementos',
            'is_active' => true,
        ]);

        $this->productoSuplemento = Product::create([
            'nombre' => 'Proteina Whey 2lb',
            'sku' => 'SUP-TEST-WHEY',
            'tipo_producto' => 'SUPLEMENTO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->categoria->id,
            'precio_venta' => 120000.00,
            'precio_compra' => 80000.00,
            'stock' => 0, // Cero stock intencional para probar InsufficientInventoryException
            'stock_minimo' => 5,
            'activo' => true,
        ]);
    }

    public function test_admin_can_create_new_table_with_alphanumeric_name(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('restaurant.tables.store'), [
            'name' => 'Mesa 9 VIP',
            'capacity' => 6,
        ]);

        $response->assertRedirect(route('restaurant.tables.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('restaurant_tables', [
            'name' => 'Mesa 9 VIP',
            'capacity' => 6,
            'status' => 'available',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_create_table_with_duplicate_name(): void
    {
        $this->actingAs($this->admin);

        RestaurantTable::create([
            'name' => 'Mesa 1',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $response = $this->post(route('restaurant.tables.store'), [
            'name' => 'Mesa 1',
            'capacity' => 4,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_employee_cannot_create_table(): void
    {
        $this->actingAs($this->mesero);

        $response = $this->post(route('restaurant.tables.store'), [
            'name' => 'Mesa Infiltrada',
            'capacity' => 4,
        ]);

        $response->assertStatus(403);
    }

    public function test_order_settle_with_insufficient_inventory_returns_422_with_exact_message(): void
    {
        $this->actingAs($this->admin);

        $table = RestaurantTable::create([
            'name' => 'Mesa 5',
            'capacity' => 4,
            'status' => 'occupied',
            'is_active' => true,
        ]);

        $order = RestaurantOrder::create([
            'order_number' => 'ORD-TEST-99',
            'order_type' => 'table',
            'table_id' => $table->id,
            'user_id' => $this->admin->id,
            'status' => 'open',
            'total' => 120000.00,
        ]);

        RestaurantOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productoSuplemento->id,
            'quantity' => 1,
            'unit_price' => 120000.00,
            'subtotal' => 120000.00,
            'status' => 'served',
        ]);

        $customer = Customer::create([
            'name' => 'Cliente Test',
            'document' => '12345678',
            'phone' => '3001234567',
            'is_active' => true,
        ]);

        $settlePayload = [
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_document' => $customer->document,
            'discount_percentage' => 0,
            'delivery_fee' => 0,
            'items' => [
                [
                    'product_id' => $this->productoSuplemento->id,
                    'quantity' => 1,
                ],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 120000.00,
                    'cash_received' => 120000.00,
                ],
            ],
        ];

        $response = $this->postJson(route('restaurant.orders.settle', $order), $settlePayload);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('Inventario insuficiente', $response->json('message'));
        $this->assertStringContainsString('Proteina Whey 2lb', $response->json('message'));
    }

    public function test_pos_store_with_insufficient_inventory_returns_422(): void
    {
        $this->actingAs($this->admin);

        $customer = Customer::create([
            'name' => 'Cliente POS',
            'document' => '98765432',
            'phone' => '3119876543',
            'is_active' => true,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_document' => $customer->document,
            'items' => [
                [
                    'product_id' => $this->productoSuplemento->id,
                    'quantity' => 2,
                ],
            ],
            'payments' => [
                [
                    'method' => 'cash',
                    'amount' => 240000.00,
                    'cash_received' => 240000.00,
                ],
            ],
        ];

        $response = $this->postJson(route('pos.store'), $payload);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('Inventario insuficiente', $response->json('message'));
    }

    public function test_restaurant_tables_orders_and_dispatch_support_selectable_dish_options(): void
    {
        $this->actingAs($this->admin);

        $pollo = Product::create([
            'nombre' => 'Pechuga Salon', 'sku' => 'INS-SAL-POLLO', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 50, 'precio_compra' => 20, 'precio_venta' => 0, 'activo' => true,
        ]);
        $lenteja = Product::create([
            'nombre' => 'Lenteja Salon', 'sku' => 'INS-SAL-LENT', 'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO', 'category_id' => $this->categoria->id,
            'stock' => 1000, 'stock_minimo' => 50, 'precio_compra' => 10, 'precio_venta' => 0, 'activo' => true,
        ]);

        $dish = Product::create([
            'nombre' => 'Ejecutivo Salon', 'sku' => 'PLAT-SAL-EJ', 'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD', 'category_id' => $this->categoria->id,
            'stock' => 0, 'stock_minimo' => 0, 'precio_compra' => 0, 'precio_venta' => 20000, 'activo' => true,
        ]);

        $grp = ProductOptionGroup::create(['product_id' => $dish->id, 'nombre' => 'Proteina', 'requerido' => true, 'orden' => 0]);
        $optPollo = ProductOption::create(['group_id' => $grp->id, 'nombre' => 'Pollo Grill', 'precio_extra' => 1500, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optPollo->id, 'ingrediente_id' => $pollo->id, 'cantidad_por_porcion' => 150, 'unidad' => 'GRAMO']);

        $grp2 = ProductOptionGroup::create(['product_id' => $dish->id, 'nombre' => 'Grano', 'requerido' => true, 'orden' => 1]);
        $optLent = ProductOption::create(['group_id' => $grp2->id, 'nombre' => 'Lentejas Fit', 'precio_extra' => 0, 'activo' => true, 'orden' => 0]);
        ProductOptionIngredient::create(['option_id' => $optLent->id, 'ingrediente_id' => $lenteja->id, 'cantidad_por_porcion' => 120, 'unidad' => 'GRAMO']);

        $table = RestaurantTable::create(['name' => 'Mesa 5 Test', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);

        // 1. Verificar vistas de Salón y Despacho renderizan helper de opciones
        $this->get(route('restaurant.tables.index'))
            ->assertOk()
            ->assertSee('CALIFIT_DISH_OPTIONS_MAP')
            ->assertSee('Pollo Grill')
            ->assertSee('Lentejas Fit');

        $this->get(route('restaurant.dispatch.index'))
            ->assertOk()
            ->assertSee('CALIFIT_DISH_OPTIONS_MAP')
            ->assertSee('Pollo Grill');

        // 2. Abrir mesa con opciones seleccionadas
        $openRes = $this->post(route('restaurant.orders.open', $table), [
            'guest_count' => 1,
            'items' => json_encode([[
                'product_id' => $dish->id,
                'quantity' => 1,
                'options' => [$optPollo->id, $optLent->id],
            ]]),
        ]);
        $openRes->assertRedirect();

        $order = RestaurantOrder::where('table_id', $table->id)->latest('id')->firstOrFail();
        $this->assertEquals(21500.0, (float) $order->total); // 20000 + 1500 extra
        $this->assertDatabaseHas('restaurant_order_item_options', [
            'option_id' => $optPollo->id,
            'option_name' => 'Pollo Grill',
        ]);

        // 3. Vista de comanda muestra opciones elegidas
        $this->get(route('restaurant.orders.show', $order))
            ->assertOk()
            ->assertSee('Pollo Grill')
            ->assertSee('Lentejas Fit');

        // 4. Liquidar mesa descuenta exactamente 150g pollo + 120g lentejas
        $settleRes = $this->postJson(route('restaurant.orders.settle', $order), [
            'items' => [[
                'product_id' => $dish->id,
                'quantity' => 1,
                'options' => [$optPollo->id, $optLent->id],
            ]],
            'payments' => [['method' => 'cash', 'amount' => 21500, 'cash_received' => 21500]],
        ]);
        $settleRes->assertOk()->assertJsonPath('success', true);

        $this->assertEquals(850.0, (float) $pollo->fresh()->stock);
        $this->assertEquals(880.0, (float) $lenteja->fresh()->stock);

        // 5. Crear domicilio desde Despacho con opciones seleccionadas
        $dispRes = $this->postJson(route('restaurant.dispatch.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Maria Domicilio',
            'phone' => '3001112233',
            'address' => 'Cra 10 # 20-30',
            'delivery_fee' => 3000,
            'items' => [[
                'product_id' => $dish->id,
                'quantity' => 1,
                'options' => [$optPollo->id, $optLent->id],
            ]],
        ]);
        $dispRes->assertStatus(201)->assertJsonPath('success', true);

        $dispOrder = RestaurantOrder::findOrFail($dispRes->json('order_id'));
        $this->assertEquals(24500.0, (float) $dispOrder->total); // 20000 + 1500 + 3000 envio
    }
}
