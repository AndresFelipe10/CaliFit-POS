<?php

namespace Tests\Feature\Sales;

use App\Models\Category;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class KovaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected string $validToken = 'kova_secret_test_token_2026';
    protected Category $categoria;
    protected Product $pollo;
    protected Product $platoFit;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.kova.enabled', true);
        Config::set('services.kova.token', $this->validToken);
        Config::set('services.print.enabled', true);

        $roleAdmin = Role::firstOrCreate(
            ['slug' => Role::ROLE_ADMIN],
            ['name' => 'Administrador']
        );

        User::create([
            'role_id' => $roleAdmin->id,
            'name' => 'Admin CaliFit',
            'email' => 'admin.kova@saborcalifit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->categoria = Category::firstOrCreate(
            ['slug' => 'platos-kova'],
            ['name' => 'Platos KOVA']
        );

        $this->pollo = Product::create([
            'sku' => 'INS-POLLO',
            'nombre' => 'Pechuga de Pollo',
            'tipo_producto' => 'INSUMO',
            'unidad_base' => 'GRAMO',
            'category_id' => $this->categoria->id,
            'stock' => 1000,
            'stock_minimo' => 100,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $this->platoFit = Product::create([
            'sku' => 'PLATO-FIT-01',
            'nombre' => 'Plato Fit Pollo',
            'tipo_producto' => 'PLATO',
            'unidad_base' => 'UNIDAD',
            'category_id' => $this->categoria->id,
            'stock' => 0,
            'stock_minimo' => 0,
            'precio_compra' => 0,
            'precio_venta' => 24000,
            'activo' => true,
        ]);

        $recipe = Recipe::create([
            'producto_plato_id' => $this->platoFit->id,
            'nombre' => 'Receta Plato Fit Pollo',
            'activa' => true,
        ]);

        RecipeItem::create([
            'receta_id' => $recipe->id,
            'ingrediente_id' => $this->pollo->id,
            'cantidad_por_porcion' => 200,
            'unidad' => 'GRAMO',
        ]);
    }

    public function test_endpoints_require_valid_kova_token(): void
    {
        $this->getJson('/api/integrations/kova/catalog')->assertStatus(401);
        $this->postJson('/api/integrations/kova/orders', [])->assertStatus(401);

        $this->getJson('/api/integrations/kova/catalog', ['X-Kova-Token' => 'wrong'])
            ->assertStatus(401);

        $this->getJson('/api/integrations/kova/catalog', ['X-Kova-Token' => $this->validToken])
            ->assertStatus(200)
            ->assertJsonPath('ok', true);
    }

    public function test_kova_order_deducts_inventory_without_printing_and_is_idempotent(): void
    {
        $payload = [
            'external_reference' => 'DOM-9001',
            'order_type' => 'delivery',
            'payment_method' => 'cash',
            'delivery_fee' => 4000,
            'customer_name' => 'Carlos Perez',
            'omit_unmapped_packaging' => true,
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 2],
                ['sku' => 'DESECHABLE', 'nombre' => 'Desechable', 'cantidad' => 2, 'tipo_item' => 'empaque'],
            ],
        ];

        $headers = ['X-Kova-Token' => $this->validToken];

        // 1. Primera sincronización: descuenta 400g de Pollo (2 * 200g) y NO crea ningún PrintJob
        $res1 = $this->postJson('/api/integrations/kova/orders', $payload, $headers);
        $res1->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('skip_print', true)
            ->assertJsonPath('external_reference', 'DOM-9001');

        $this->assertEquals(600.0, (float) $this->pollo->fresh()->stock);
        $this->assertEquals(0, PrintJob::count(), 'KOVA no debe encolar impresión térmica en CaliFit-POS.');

        // 2. Reintento con mismo external_reference: idempotente, NO vuelve a descontar
        $res2 = $this->postJson('/api/integrations/kova/orders', $payload, $headers);
        $res2->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('idempotent', true);

        $this->assertEquals(600.0, (float) $this->pollo->fresh()->stock);

        // 3. Anulación desde KOVA: devuelve simétricamente los 400g de pollo
        $resCancel = $this->postJson('/api/integrations/kova/orders/DOM-9001/cancel', ['reason' => 'Cliente canceló'], $headers);
        $resCancel->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'cancelled');

        $this->assertEquals(1000.0, (float) $this->pollo->fresh()->stock);
        $this->assertDatabaseHas('sales', ['external_reference' => 'DOM-9001', 'status' => 'cancelled']);
    }

    public function test_kova_order_rejects_insufficient_stock_atomically(): void
    {
        $headers = ['X-Kova-Token' => $this->validToken];
        $res = $this->postJson('/api/integrations/kova/orders', [
            'external_reference' => 'DOM-9002',
            'items' => [
                ['sku' => 'PLATO-FIT-01', 'nombre' => 'Plato Fit Pollo', 'cantidad' => 10], // Requiere 2000g > 1000g
            ],
        ], $headers);

        $res->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertEquals(1000.0, (float) $this->pollo->fresh()->stock);
        $this->assertEquals(0, Sale::where('external_reference', 'DOM-9002')->count());
    }
}
