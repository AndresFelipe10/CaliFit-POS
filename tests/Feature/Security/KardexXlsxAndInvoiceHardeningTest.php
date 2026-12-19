<?php

namespace Tests\Feature\Security;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Excel\SimpleXlsxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class KardexXlsxAndInvoiceHardeningTest extends TestCase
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
            'name' => 'Admin Kardex Audit',
            'email' => 'admin-kardex@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = User::create([
            'role_id' => $roleEmployee->id,
            'name' => 'Mesero Kardex Audit',
            'email' => 'mesero-kardex@califit.com',
            'password' => bcrypt('password123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_employee_receives_403_on_kardex_xlsx_and_recipe_delete_routes(): void
    {
        $dish = Product::create([
            'sku' => 'PLA-RBAC-KDX',
            'nombre' => 'Plato RBAC Kardex',
            'tipo_producto' => 'PLATO',
            'tipo' => 'plato',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'precio_venta' => 22000,
            'activo' => true,
        ]);

        $this->actingAs($this->employee)->get(route('inventory.kardex'))->assertStatus(403);
        $this->actingAs($this->employee)->get(route('inventory.kardex.export', ['format' => 'xlsx']))->assertStatus(403);
        $this->actingAs($this->employee)->get(route('inventory.kardex.export', ['format' => 'csv']))->assertStatus(403);
        $this->actingAs($this->employee)->get(route('products.bulk.template'))->assertStatus(403);
        $this->actingAs($this->employee)->post(route('recipes.bulk-destroy'), ['ids' => [$dish->id]])->assertStatus(403);
        $this->actingAs($this->employee)->delete(route('recipes.destroy', $dish))->assertStatus(403);
    }

    public function test_simple_xlsx_service_blocks_xxe_doctype_and_double_extensions(): void
    {
        $xlsxService = app(SimpleXlsxService::class);
        $validBinary = $xlsxService->buildWorkbook([
            [
                'name' => 'Sheet1',
                'rows' => [
                    ['nombre', 'tipo_producto', 'unidad_base', 'precio_venta'],
                    ['Agua Segura', 'AGUA', 'UNIDAD', 3000],
                ],
            ],
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'xxe_test_') . '.xlsx';
        file_put_contents($tmpFile, $validBinary);

        // Inyectar <!DOCTYPE / <!ENTITY malicioso dentro de sheet1.xml
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);
        $maliciousXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<!DOCTYPE foo [ <!ENTITY xxe SYSTEM "file:///etc/passwd"> ]>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>&xxe;</t></is></c></row></sheetData>'
            . '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $maliciousXml);
        $zip->close();

        try {
            $uploadedXxe = new UploadedFile(
                $tmpFile,
                'plantilla_maliciosa.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->admin)
                ->post(route('products.bulk.store'), ['csv_file' => $uploadedXxe])
                ->assertRedirect()
                ->assertSessionHas('error');

            $this->assertDatabaseMissing('products', ['nombre' => 'Agua Segura']);
        } finally {
            @unlink($tmpFile);
        }

        // Doble extensión ejecutable rechazada
        $tmpClean = tempnam(sys_get_temp_dir(), 'clean_test_') . '.xlsx';
        file_put_contents($tmpClean, $validBinary);
        try {
            $uploadedDoubleExt = new UploadedFile(
                $tmpClean,
                'exploit.php.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->admin)
                ->post(route('products.bulk.store'), ['csv_file' => $uploadedDoubleExt])
                ->assertRedirect()
                ->assertSessionHas('error');
        } finally {
            @unlink($tmpClean);
        }
    }

    public function test_kardex_csv_and_xlsx_neutralize_formula_injection_while_preserving_summary_formulas(): void
    {
        Product::create([
            'sku' => 'INS-FINJ-01',
            'nombre' => '=CMD|\' /C calc\'!A0',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'insumo_tipo' => 'cocina',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'controla_stock' => true,
            'stock' => 500,
            'stock_minimo' => 100,
            'precio_compra' => 20,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        // 1. Exportar CSV y verificar prefijo protector "'"
        $csvResp = $this->actingAs($this->admin)
            ->get(route('inventory.kardex.export', ['format' => 'csv']))
            ->assertOk();

        $csvBody = $csvResp->streamedContent();
        $this->assertStringContainsString("'=CMD|", $csvBody);

        // 2. Exportar XLSX: texto libre lleva prefijo "'" y fórmulas legítimas (<f>ROUND / <f>SUM) siguen intactas
        $xlsxResp = $this->actingAs($this->admin)
            ->get(route('inventory.kardex.export', ['format' => 'xlsx']))
            ->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'kdx_out_') . '.xlsx';
        file_put_contents($tmpXlsx, $xlsxResp->getContent());
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpXlsx) === true);
            $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            $this->assertStringContainsString('<f>ROUND(', $sheet1Xml);
            $this->assertStringContainsString('<f>SUM(', $sheet1Xml);
            $this->assertStringContainsString('&apos;=CMD|', $sheet1Xml);
        } finally {
            @unlink($tmpXlsx);
        }
    }

    public function test_multi_product_invoice_handles_decimals_duplicates_overflow_and_preserves_attachment_on_failed_revert(): void
    {
        Storage::fake('local');

        $supplier = Supplier::create([
            'name' => 'Surtifamilia Audit',
            'nit' => '900123456-1',
            'contact_name' => 'Proveedor',
            'phone' => '3100001122',
            'is_active' => true,
        ]);

        $insumoKg = Product::create([
            'sku' => 'INS-DEC-KG',
            'nombre' => 'Arroz Integral Audit',
            'tipo_producto' => 'INSUMO',
            'tipo' => 'insumo',
            'insumo_tipo' => 'cocina',
            'unidad_base' => 'GRAMO',
            'unidad' => 'g',
            'controla_stock' => true,
            'stock' => 0,
            'stock_minimo' => 100,
            'precio_compra' => 10,
            'precio_venta' => 0,
            'activo' => true,
        ]);

        $bebidaPaca = Product::create([
            'sku' => 'BEB-PACA-01',
            'nombre' => 'Agua Cristal Paca Audit',
            'tipo_producto' => 'SUPLEMENTO',
            'tipo' => 'agua',
            'unidad_base' => 'UNIDAD',
            'unidad' => 'unidad',
            'controla_stock' => true,
            'stock' => 0,
            'stock_minimo' => 6,
            'precio_compra' => 1000,
            'precio_venta' => 3000,
            'activo' => true,
        ]);

        // 1. Overflow acumulado en dos filas del mismo producto responde 422
        $this->actingAs($this->admin)->postJson(route('expenses.store'), [
            'invoice_mode' => 'inventory',
            'category' => 'supplies',
            'supplier_id' => $supplier->id,
            'invoice_number' => 'FAC-OVF-99',
            'issue_date' => date('Y-m-d'),
            'status' => 'paid',
            'payment_method' => 'cash',
            'amount' => '1200000',
            'inventory_items' => [
                [
                    'product_id' => $insumoKg->id,
                    'purchase_unit' => 'kilo',
                    'quantity' => '600000', // 600,000,000 g
                    'unit_cost' => '1',
                    'line_total' => '600000',
                ],
                [
                    'product_id' => $insumoKg->id,
                    'purchase_unit' => 'kilo',
                    'quantity' => '600000', // +600,000,000 g = 1,200,000,000 g > DECIMAL(12,3)
                    'unit_cost' => '1',
                    'line_total' => '600000',
                ],
            ],
        ])->assertStatus(422);

        // 2. Crear factura válida con decimales con punto ("0.500" kg = 500 g) y coma ("23,45"), paca y adjunto PDF
        $pdfFile = UploadedFile::fake()->create('factura_022.pdf', 120, 'application/pdf');

        $this->actingAs($this->admin)->post(route('expenses.store'), [
            'invoice_mode' => 'inventory',
            'category' => 'supplies',
            'supplier_id' => $supplier->id,
            'invoice_number' => '  fac-022  ',
            'issue_date' => date('Y-m-d'),
            'status' => 'paid',
            'payment_method' => 'transfer',
            'amount' => '28151,73',
            'attachment' => $pdfFile,
            'inventory_items' => [
                [
                    'product_id' => $insumoKg->id,
                    'purchase_unit' => 'kilo',
                    'quantity' => '0.500', // 0.5 kg = 500 g (NO 500,000 g)
                    'unit_cost' => '23,45',
                    'line_total' => '11,73',
                ],
                [
                    'product_id' => $bebidaPaca->id,
                    'purchase_unit' => 'paca',
                    'quantity' => '2',
                    'pack_size' => '12', // 24 unidades
                    'unit_cost' => '1172,50',
                    'line_total' => '28140',
                ],
            ],
        ])->assertRedirect(route('expenses.index'))->assertSessionHas('success');

        $this->assertEquals(500.0, (float) $insumoKg->fresh()->stock);
        $this->assertEquals(24.0, (float) $bebidaPaca->fresh()->stock);

        $expense = Expense::where('supplier_id', $supplier->id)->firstOrFail();
        $this->assertSame('fac-022', $expense->invoice_number);
        $this->assertNotNull($expense->attachment_path);
        Storage::disk('local')->assertExists($expense->attachment_path);
        $originalAttachment = $expense->attachment_path;

        // 3. Bloquear duplicado (mismo proveedor + mismo número en mayúsculas)
        $this->actingAs($this->admin)->postJson(route('expenses.store'), [
            'invoice_mode' => 'business_expense',
            'category' => 'utilities',
            'supplier_id' => $supplier->id,
            'invoice_number' => 'FAC-022',
            'issue_date' => date('Y-m-d'),
            'status' => 'pending',
            'amount' => '50000',
        ])->assertStatus(422)->assertJsonValidationErrors(['invoice_number']);

        // 4. Editar la MISMA factura con su propio invoice_number SÍ está permitido
        $this->actingAs($this->admin)->put(route('expenses.update', $expense), [
            'invoice_mode' => 'inventory',
            'category' => 'supplies',
            'supplier_id' => $supplier->id,
            'invoice_number' => 'FAC-022',
            'issue_date' => date('Y-m-d'),
            'description' => 'Descripción editada sin duplicar stock',
            'status' => 'paid',
            'payment_method' => 'transfer',
            'amount' => '28151,73',
            'inventory_items' => [
                [
                    'product_id' => $insumoKg->id,
                    'purchase_unit' => 'gramo',
                    'quantity' => '500',
                    'unit_cost' => '0,02',
                    'line_total' => '11,73',
                ],
                [
                    'product_id' => $bebidaPaca->id,
                    'purchase_unit' => 'unidad',
                    'quantity' => '24',
                    'unit_cost' => '1172,50',
                    'line_total' => '28140',
                ],
            ],
        ])->assertRedirect(route('expenses.index'))->assertSessionHas('success');

        $this->assertEquals(500.0, (float) $insumoKg->fresh()->stock);
        $this->assertEquals(24.0, (float) $bebidaPaca->fresh()->stock);

        // 5. Si el stock ya se consumió y falla la reversión en update con remove_attachment=1, el adjunto original NO se pierde del disco
        $bebidaPaca->update(['stock' => 2]); // ya se vendieron 22 unidades

        $this->actingAs($this->admin)->put(route('expenses.update', $expense), [
            'invoice_mode' => 'business_expense',
            'category' => 'supplies',
            'supplier_id' => $supplier->id,
            'invoice_number' => 'FAC-022',
            'issue_date' => date('Y-m-d'),
            'status' => 'paid',
            'payment_method' => 'transfer',
            'amount' => '28151,73',
            'remove_attachment' => '1',
            'inventory_items' => [],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame($originalAttachment, $expense->fresh()->attachment_path);
        Storage::disk('local')->assertExists($originalAttachment);
    }
}
