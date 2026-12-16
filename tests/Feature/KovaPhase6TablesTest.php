<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\RestaurantOrder;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\User;
use App\Services\Printing\EscPosTicketBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KovaPhase6TablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.kova.enabled' => true, 'services.kova.token' => 'kova-test-secret']);

        $role = Role::firstOrCreate(['slug' => Role::ROLE_ADMIN], ['name' => 'Administrador']);
        User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    protected function makePlato(): Product
    {
        $cat = Category::create([
            'name' => 'Platos Kova',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_kova' => true,
            'is_active' => true,
        ]);

        return Product::create([
            'sku' => 'PLA-KV-01',
            'nombre' => 'Bowl Kova Fit',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_kova' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $cat->id,
            'precio_venta' => 25000,
            'activo' => true,
        ]);
    }

    public function test_p1_to_p5_kova_tables_provisioning_named_tables_and_occupied_fallback(): void
    {
        $plato = $this->makePlato();

        // P2: Mesa con nombre propio ("Terraza VIP") y mesa ocupada ("Mesa 1")
        $terraza = RestaurantTable::create(['name' => 'Terraza VIP', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);
        $mesa1 = RestaurantTable::create(['name' => 'Mesa 1', 'capacity' => 4, 'status' => 'occupied', 'is_active' => true]);
        RestaurantOrder::create([
            'table_id' => $mesa1->id,
            'user_id' => User::first()->id,
            'order_number' => 'ORD-REAL-POS-1',
            'order_type' => 'table',
            'status' => 'in_kitchen',
            'customer_name' => 'Cliente Presencial',
            'subtotal' => 25000,
            'total' => 25000,
        ]);

        // P3: Crear mesas dedicadas Kova 1, Kova 2
        $prov = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/tables/provision', ['cantidad' => 2]);
        $prov->assertOk()->assertJsonPath('ok', true);
        $this->assertDatabaseHas('restaurant_tables', ['name' => 'Kova 1', 'status' => 'available']);
        $this->assertDatabaseHas('restaurant_tables', ['name' => 'Kova 2', 'status' => 'available']);

        // P2: Asignar mesa con nombre ("Terraza VIP") por nombre o ID funciona y queda ocupada
        $resNamed = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/orders', [
                'external_reference' => 'KV-NAMED-01',
                'order_type' => 'table',
                'table_name' => 'Terraza VIP',
                'customer_name' => 'Ana Terraza',
                'items' => [['sku' => 'PLA-KV-01', 'nombre' => 'Bowl Kova Fit', 'cantidad' => 1, 'precio' => 25000]],
            ]);
        $resNamed->assertCreated()
            ->assertJsonPath('table_id', $terraza->id)
            ->assertJsonPath('table_name', 'Terraza VIP')
            ->assertJsonPath('table_reassigned', false);
        $this->assertEquals('occupied', $terraza->fresh()->status);

        // P1 + P4: Si se pide la mesa ocupada ("Mesa 1"), NO pisa ORD-REAL-POS-1; asigna Kova 1 y avisa
        $resOccupied = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/orders', [
                'external_reference' => 'KV-FALLBACK-02',
                'order_type' => 'table',
                'table_id' => $mesa1->id,
                'table_name' => 'Mesa 1',
                'customer_name' => 'Luis Reasignado',
                'items' => [['sku' => 'PLA-KV-01', 'nombre' => 'Bowl Kova Fit', 'cantidad' => 1, 'precio' => 25000]],
            ]);
        $resOccupied->assertCreated()
            ->assertJsonPath('table_reassigned', true)
            ->assertJsonPath('table_name', 'Kova 1');
        $this->assertStringContainsString('Kova 1', (string) $resOccupied->json('assignment_notice'));
        $this->assertEquals(0, RestaurantOrder::where('table_id', $mesa1->id)->where('external_reference', 'KV-FALLBACK-02')->count());

        // P5: Segundo pedido consecutivo sin especificar mesa toma Kova 2 (no repite Kova 1)
        $resNext = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/orders', [
                'external_reference' => 'KV-AUTO-03',
                'order_type' => 'table',
                'customer_name' => 'Sofia Auto',
                'items' => [['sku' => 'PLA-KV-01', 'nombre' => 'Bowl Kova Fit', 'cantidad' => 1, 'precio' => 25000]],
            ]);
        $resNext->assertCreated()->assertJsonPath('table_name', 'Kova 2');

        // P4: Con todas ocupadas, el siguiente pedido queda en espera (table_id null) sin perderse
        $resWait = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/orders', [
                'external_reference' => 'KV-WAIT-04',
                'order_type' => 'table',
                'customer_name' => 'Pedro Espera',
                'items' => [['sku' => 'PLA-KV-01', 'nombre' => 'Bowl Kova Fit', 'cantidad' => 1, 'precio' => 25000]],
            ]);
        $resWait->assertCreated()
            ->assertJsonPath('waiting_for_table', true)
            ->assertJsonPath('table_id', null);
        $this->assertDatabaseHas('restaurant_orders', [
            'external_reference' => 'KV-WAIT-04',
            'table_id' => null,
        ]);
    }

    public function test_admin_can_edit_and_delete_available_tables_but_cannot_delete_occupied_table(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => Role::ROLE_ADMIN], ['name' => 'Administrador']);
        $empRole = Role::firstOrCreate(['slug' => Role::ROLE_EMPLOYEE], ['name' => 'Empleado']);
        $admin = User::factory()->create(['role_id' => $adminRole->id, 'is_active' => true, 'must_change_password' => false]);
        $emp = User::factory()->create(['role_id' => $empRole->id, 'is_active' => true, 'must_change_password' => false]);

        $freeTable = RestaurantTable::create(['name' => 'Terraza A', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);
        $busyTable = RestaurantTable::create(['name' => 'VIP 9', 'capacity' => 6, 'status' => 'occupied', 'is_active' => true]);

        // Empleado no puede editar ni eliminar mesas (403)
        $this->actingAs($emp)->put(route('restaurant.tables.update', $freeTable), ['name' => 'Hack', 'capacity' => 2])->assertStatus(403);
        $this->actingAs($emp)->delete(route('restaurant.tables.destroy', $freeTable))->assertStatus(403);

        // Admin edita mesa libre
        $upRes = $this->actingAs($admin)->put(route('restaurant.tables.update', $freeTable), [
            'name' => 'Terraza Renovada',
            'capacity' => 8,
            'is_active' => '1',
        ]);
        $upRes->assertRedirect(route('restaurant.tables.index'));
        $this->assertDatabaseHas('restaurant_tables', [
            'id' => $freeTable->id,
            'name' => 'Terraza Renovada',
            'capacity' => 8,
            'is_active' => true,
        ]);

        // Admin no puede eliminar mesa ocupada
        $delBusy = $this->actingAs($admin)->delete(route('restaurant.tables.destroy', $busyTable));
        $delBusy->assertRedirect(route('restaurant.tables.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('restaurant_tables', ['id' => $busyTable->id]);

        // Admin sí puede eliminar mesa disponible
        $delFree = $this->actingAs($admin)->delete(route('restaurant.tables.destroy', $freeTable));
        $delFree->assertRedirect(route('restaurant.tables.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('restaurant_tables', ['id' => $freeTable->id]);
    }

    public function test_kova_order_and_dish_notes_appear_cleanly_in_kitchen_comandas_and_pos(): void
    {
        $plato = $this->makePlato();
        $grpProteina = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Proteina',
            'es_obligatorio' => true,
            'max_seleccion' => 1,
            'orden' => 1,
        ]);
        ProductOption::create([
            'group_id' => $grpProteina->id,
            'nombre' => 'Pollo',
            'precio_extra' => 0,
            'activo' => true,
            'orden' => 1,
        ]);
        $grpGrano = ProductOptionGroup::create([
            'product_id' => $plato->id,
            'nombre' => 'Acompanante',
            'es_obligatorio' => true,
            'max_seleccion' => 1,
            'orden' => 2,
        ]);
        ProductOption::create([
            'group_id' => $grpGrano->id,
            'nombre' => 'Frijoles',
            'precio_extra' => 0,
            'activo' => true,
            'orden' => 1,
        ]);

        RestaurantTable::create(['name' => 'Kova 1', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);

        $res = $this->withHeader('X-Kova-Token', 'kova-test-secret')
            ->postJson('/api/integrations/kova/orders', [
                'external_reference' => 'DOM-NOTES-901',
                'order_type' => 'table',
                'customer_name' => 'Iker Notas',
                'notes' => 'Nota cliente: Todo bien caliente por favor | PEDIDO KOVA EN RESTAURANTE | #DOM-NOTES-901',
                'items' => [[
                    'sku' => 'PLA-KV-01',
                    'nombre' => 'Bowl Kova Fit',
                    'cantidad' => 1,
                    'precio' => 25000,
                    'selected_options' => ['Proteina: Pollo', 'Acompanante: Frijoles'],
                    'notas' => 'Proteina: Pollo | Acompanante: Frijoles • Sin cebolla ni salsas',
                ]],
            ]);

        $res->assertCreated()->assertJsonPath('ok', true);

        $order = RestaurantOrder::with(['items.options', 'table'])->where('external_reference', 'DOM-NOTES-901')->firstOrFail();
        $item = $order->items->firstOrFail();

        $this->assertEquals('Sin cebolla ni salsas', $item->clean_note);
        $this->assertStringContainsString('Sin cebolla ni salsas', (string) $item->notes);
        $this->assertStringNotContainsString('Pedido desde KOVA', (string) $item->notes);
        $this->assertCount(2, $item->options);
        $this->assertStringContainsString('Todo bien caliente por favor', (string) $order->clean_notes);

        $admin = User::firstOrFail();
        $htmlRes = $this->actingAs($admin)->get(route('prints.orders.kitchen', [
            'order' => $order->id,
            'batch' => 1,
            'preview' => 1,
        ]));
        $htmlRes->assertOk()
            ->assertSee('Sin cebolla ni salsas')
            ->assertSee('Todo bien caliente por favor')
            ->assertSee('Pollo')
            ->assertSee('Frijoles')
            ->assertDontSee('Pedido desde KOVA');

        $escPosRaw = base64_decode(app(EscPosTicketBuilder::class)->comanda($order, 1, false), true);
        $this->assertIsString($escPosRaw);
        $this->assertStringContainsString('Sin cebolla ni salsas', $escPosRaw);
        $this->assertStringContainsString('Todo bien caliente por favor', $escPosRaw);
        $this->assertStringNotContainsString('Pedido desde KOVA', $escPosRaw);
    }
}
