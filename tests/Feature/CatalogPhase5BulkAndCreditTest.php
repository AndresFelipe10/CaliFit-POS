<?php

namespace Tests\Feature;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPhase5BulkAndCreditTest extends TestCase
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

    public function test_h1_h2_h3_filters_and_bulk_delete_work_safely_across_modules(): void
    {
        $admin = $this->makeAdmin();

        $catEmpty = Category::create([
            'name' => 'Temporal',
            'tipo' => 'suplemento',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'is_active' => true,
        ]);
        $catUsed = Category::create([
            'name' => 'Con Productos',
            'tipo' => 'bebida',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'is_active' => true,
        ]);

        $prodA = Product::create([
            'sku' => 'SUP-BULK-1',
            'nombre' => 'Bebida Agotada Test',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'bebida',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catUsed->id,
            'stock' => 0,
            'stock_minimo' => 5,
            'precio_venta' => 5000,
            'activo' => true,
        ]);

        $prodB = Product::create([
            'sku' => 'SUP-BULK-2',
            'nombre' => 'Bebida Disponible Test',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'bebida',
            'controla_stock' => true,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $catUsed->id,
            'stock' => 20,
            'stock_minimo' => 5,
            'precio_venta' => 5000,
            'activo' => true,
        ]);

        // H1: Filtros consistentes en productos e inventario
        $this->actingAs($admin)->get(route('products.index', ['stock_state' => 'agotado']))
            ->assertOk()
            ->assertSee('Bebida Agotada Test')
            ->assertDontSee('Bebida Disponible Test');

        $invHtml = $this->actingAs($admin)->get(route('inventory.index', ['stock_state' => 'agotado']))
            ->assertOk()
            ->getContent();
        preg_match('/<table[^>]*id="inventoryTable"[^>]*>.*?<\/table>/s', $invHtml, $m);
        $tableHtml = $m[0] ?? '';
        $this->assertStringContainsString('Bebida Agotada Test', $tableHtml);
        $this->assertStringNotContainsString('Bebida Disponible Test', $tableHtml);

        // H2: Categorías bulk-destroy borra vacía pero protege la que tiene productos
        $this->actingAs($admin)->post(route('categories.bulk-destroy'), [
            'ids' => [$catEmpty->id, $catUsed->id],
        ])->assertRedirect(route('categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $catEmpty->id]);
        $this->assertDatabaseHas('categories', ['id' => $catUsed->id]);

        // H2: Productos bulk-destroy (soft-delete, preservando filtro activo)
        $this->actingAs($admin)->post(route('products.bulk-destroy'), [
            'ids' => [$prodA->id],
        ])->assertRedirect(route('products.index', ['stock_state' => 'agotado']));
        $this->assertSoftDeleted('products', ['id' => $prodA->id]);

        // H3: Adiciones bulk-destroy
        $add1 = Addition::create(['nombre' => 'Extra Limón Bulk', 'precio' => 1000, 'activo' => true]);
        $this->actingAs($admin)->post(route('additions.bulk-destroy'), [
            'ids' => [$add1->id],
        ])->assertRedirect(route('additions.index'));
        $this->assertDatabaseMissing('adiciones', ['id' => $add1->id]);

        // H3: Gastos bulk-destroy
        $exp = Expense::create([
            'created_by' => $admin->id,
            'category' => 'supplies',
            'amount' => 15000,
            'issue_date' => now()->toDateString(),
            'status' => 'paid',
        ]);
        $this->actingAs($admin)->post(route('expenses.bulk-destroy'), [
            'ids' => [$exp->id],
        ])->assertRedirect(route('expenses.index'));
        $this->assertSoftDeleted('expenses', ['id' => $exp->id]);

        // H3: Clientes bulk-destroy protege Consumidor Final y borra cliente libre
        $cf = Customer::create(['name' => 'CONSUMIDOR FINAL', 'document' => '222222222222', 'is_active' => true]);
        $cli = Customer::create(['name' => 'Cliente Temporal', 'document' => '99887766', 'is_active' => true]);
        $this->actingAs($admin)->post(route('customers.bulk-destroy'), [
            'ids' => [$cf->id, $cli->id],
        ])->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['id' => $cf->id]);
        $this->assertDatabaseMissing('customers', ['id' => $cli->id]);
    }

    public function test_i1_i2_j1_bulk_and_partial_credit_payment_and_shareable_receipt(): void
    {
        $admin = $this->makeAdmin();

        $cat = Category::create([
            'name' => 'Platos Crédito',
            'tipo' => 'plato',
            'unidad' => 'unidad',
            'controla_stock' => false,
            'visible_en_mesas' => true,
            'visible_en_mostrador' => true,
            'is_active' => true,
        ]);

        $plato = Product::create([
            'sku' => 'PLA-CRD-1',
            'nombre' => 'Almuerzo Fiado Fit',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'controla_stock' => false,
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'category_id' => $cat->id,
            'precio_venta' => 20000,
            'activo' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Carlos Deudor',
            'document' => '1098765432',
            'phone' => '3005559999',
            'is_active' => true,
        ]);

        $sale1 = Sale::create([
            'invoice_number' => 'FAC-CRD-001',
            'user_id' => $admin->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_document' => $customer->document,
            'subtotal' => 20000,
            'total' => 20000,
            'payment_method' => 'other',
            'is_credit' => true,
            'credit_status' => 'pending',
            'status' => 'completed',
        ]);
        SaleDetail::create([
            'sale_id' => $sale1->id,
            'product_id' => $plato->id,
            'quantity' => 1,
            'unit_price' => 20000,
            'subtotal' => 20000,
        ]);

        $sale2 = Sale::create([
            'invoice_number' => 'FAC-CRD-002',
            'user_id' => $admin->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_document' => $customer->document,
            'subtotal' => 20000,
            'total' => 20000,
            'payment_method' => 'other',
            'is_credit' => true,
            'credit_status' => 'pending',
            'status' => 'completed',
        ]);
        SaleDetail::create([
            'sale_id' => $sale2->id,
            'product_id' => $plato->id,
            'quantity' => 1,
            'unit_price' => 20000,
            'subtotal' => 20000,
        ]);

        // I2: Pago parcial de $25.000 sobre ambas ($40.000 total) -> salda sale1 ($20k) y abona $5k a sale2
        $resPartial = $this->actingAs($admin)->postJson(route('credit.bulk-pay'), [
            'sale_ids' => [$sale1->id, $sale2->id],
            'amount' => '25.000',
            'method' => 'transfer',
            'reference' => 'NEQUI-5050',
        ]);
        $resPartial->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_applied', 25000)
            ->assertJsonPath('total_pending_after', 15000);

        $this->assertEquals('paid', $sale1->fresh()->credit_status);
        $this->assertEquals('pending', $sale2->fresh()->credit_status);
        $this->assertEquals(15000.0, (float) $sale2->fresh()->credit_pending_amount);

        // J1: Comprobante de recaudo renderiza detalle e ítems y botón compartir/imprimir
        $receiptUrl = $resPartial->json('receipt_url');
        $this->actingAs($admin)->get($receiptUrl)
            ->assertOk()
            ->assertSee('FAC-CRD-001')
            ->assertSee('Almuerzo Fiado Fit')
            ->assertSee('NEQUI-5050')
            ->assertSee('Compartir')
            ->assertSee('Imprimir');

        // I1: Cobrar saldo restante ($15.000)
        $resFull = $this->actingAs($admin)->postJson(route('credit.bulk-pay'), [
            'sale_ids' => [$sale2->id],
            'amount' => 15000,
            'method' => 'cash',
            'cash_received' => 20000,
        ]);
        $resFull->assertOk()->assertJsonPath('total_pending_after', 0);
        $this->assertEquals('paid', $sale2->fresh()->credit_status);
    }
}
