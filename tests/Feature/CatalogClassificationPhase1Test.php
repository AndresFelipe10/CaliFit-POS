<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\CatalogClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogClassificationPhase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_categories_and_products_have_section_2_classification_columns(): void
    {
        foreach ([
            'tipo',
            'controla_stock',
            'visible_en_mesas',
            'visible_en_mostrador',
            'visible_en_kova',
            'usable_en_recetas',
            'descuenta_en_receta',
            'unidad',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('categories', $column), "Missing column categories.{$column}");
            $this->assertTrue(Schema::hasColumn('products', $column), "Missing column products.{$column}");
        }

        $this->assertTrue(Schema::hasColumn('products', 'clasificacion_revision'));
        $this->assertTrue(Schema::hasColumn('products', 'clasificacion_nota'));
        $this->assertTrue(Schema::hasColumn('products', 'tipo_producto'));
        $this->assertTrue(Schema::hasColumn('products', 'unidad_base'));
    }

    public function test_category_creation_populates_section_2_defaults_by_type(): void
    {
        $agua = Category::create(['name' => 'Aguas Minerales', 'tipo' => 'agua']);
        $this->assertSame('agua', $agua->tipo);
        $this->assertTrue($agua->controla_stock);
        $this->assertTrue($agua->visible_en_mesas);
        $this->assertTrue($agua->visible_en_mostrador);
        $this->assertTrue($agua->visible_en_kova);
        $this->assertFalse($agua->usable_en_recetas);
        $this->assertFalse($agua->descuenta_en_receta);

        $insumo = Category::create(['name' => 'Insumos de Cocina']);
        $this->assertSame('insumo', $insumo->tipo);
        $this->assertTrue($insumo->controla_stock);
        $this->assertFalse($insumo->visible_en_mesas);
        $this->assertFalse($insumo->visible_en_mostrador);
        $this->assertFalse($insumo->visible_en_kova);
        $this->assertTrue($insumo->usable_en_recetas);
        $this->assertTrue($insumo->descuenta_en_receta);
        $this->assertSame('g', $insumo->unidad);

        $batido = Category::create(['name' => 'Batidos Fit']);
        $this->assertSame('batido', $batido->tipo);
        $this->assertFalse($batido->controla_stock);
        $this->assertTrue($batido->visible_en_kova);
    }

    public function test_existing_product_classification_identifies_ambiguous_items_without_mutating_legacy_fields(): void
    {
        $mismatch = CatalogClassification::classifyExistingProduct(
            nombre: 'Carne de Res Magra',
            legacyTipo: 'PLATO',
            legacyUnidadBase: 'GRAMO',
            categoryName: 'Insumos de Cocina',
            categoryConfig: ['tipo' => 'insumo', 'controla_stock' => true]
        );

        $this->assertSame('insumo', $mismatch['attributes']['tipo']);
        $this->assertSame('g', $mismatch['attributes']['unidad']);
        $this->assertFalse($mismatch['attributes']['visible_en_kova']);
        $this->assertTrue($mismatch['needs_review']);
        $this->assertNotNull($mismatch['note']);

        $uncategorized = CatalogClassification::classifyExistingProduct(
            nombre: 'Batido Proteico',
            legacyTipo: 'PLATO',
            legacyUnidadBase: 'UNIDAD',
            categoryName: null,
            categoryConfig: null
        );

        $this->assertSame('batido', $uncategorized['attributes']['tipo']);
        $this->assertFalse($uncategorized['attributes']['controla_stock']);
        $this->assertTrue($uncategorized['needs_review']);
        $this->assertNotNull($uncategorized['note']);

        $agua = CatalogClassification::classifyExistingProduct(
            nombre: 'Agua Cristal 600ml',
            legacyTipo: 'SUPLEMENTO',
            legacyUnidadBase: 'UNIDAD',
            categoryName: 'Bebidas y Aguas',
            categoryConfig: ['tipo' => 'agua', 'controla_stock' => true]
        );

        $this->assertSame('agua', $agua['attributes']['tipo']);
        $this->assertTrue($agua['attributes']['controla_stock']);
        $this->assertFalse($agua['needs_review']);

        // Crear producto preservando tipo_producto legado
        $prod = Product::create([
            'sku' => 'TST-FASE1-01',
            'nombre' => 'Agua Brisa 600ml',
            'tipo' => 'agua',
            'unidad' => 'unidad',
            'precio_venta' => 3500,
        ]);

        $this->assertSame('SUPLEMENTO', $prod->tipo_producto);
        $this->assertSame('UNIDAD', $prod->unidad_base);
        $this->assertTrue($prod->controla_stock);
    }
}
