<?php

use App\Support\CatalogClassification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migración no destructiva (Sección 2):
     * agrega clasificación, control de stock, visibilidad por canal y unidad estándar
     * en `categories` y `products`, conservando íntegros `tipo_producto` y `unidad_base`.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'tipo')) {
                $table->string('tipo', 30)->default('plato')->after('description');
            }
            if (! Schema::hasColumn('categories', 'controla_stock')) {
                $table->boolean('controla_stock')->default(false)->after('tipo');
            }
            if (! Schema::hasColumn('categories', 'visible_en_mesas')) {
                $table->boolean('visible_en_mesas')->default(true)->after('controla_stock');
            }
            if (! Schema::hasColumn('categories', 'visible_en_mostrador')) {
                $table->boolean('visible_en_mostrador')->default(true)->after('visible_en_mesas');
            }
            if (! Schema::hasColumn('categories', 'visible_en_kova')) {
                $table->boolean('visible_en_kova')->default(true)->after('visible_en_mostrador');
            }
            if (! Schema::hasColumn('categories', 'usable_en_recetas')) {
                $table->boolean('usable_en_recetas')->default(false)->after('visible_en_kova');
            }
            if (! Schema::hasColumn('categories', 'descuenta_en_receta')) {
                $table->boolean('descuenta_en_receta')->default(false)->after('usable_en_recetas');
            }
            if (! Schema::hasColumn('categories', 'unidad')) {
                $table->string('unidad', 20)->default('unidad')->after('descuenta_en_receta');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'tipo')) {
                $table->string('tipo', 30)->default('plato')->after('tipo_producto');
            }
            if (! Schema::hasColumn('products', 'controla_stock')) {
                $table->boolean('controla_stock')->default(true)->after('tipo');
            }
            if (! Schema::hasColumn('products', 'visible_en_mesas')) {
                $table->boolean('visible_en_mesas')->default(true)->after('controla_stock');
            }
            if (! Schema::hasColumn('products', 'visible_en_mostrador')) {
                $table->boolean('visible_en_mostrador')->default(true)->after('visible_en_mesas');
            }
            if (! Schema::hasColumn('products', 'visible_en_kova')) {
                $table->boolean('visible_en_kova')->default(true)->after('visible_en_mostrador');
            }
            if (! Schema::hasColumn('products', 'usable_en_recetas')) {
                $table->boolean('usable_en_recetas')->default(false)->after('visible_en_kova');
            }
            if (! Schema::hasColumn('products', 'descuenta_en_receta')) {
                $table->boolean('descuenta_en_receta')->default(false)->after('usable_en_recetas');
            }
            if (! Schema::hasColumn('products', 'unidad')) {
                $table->string('unidad', 20)->default('unidad')->after('unidad_base');
            }
            if (! Schema::hasColumn('products', 'clasificacion_revision')) {
                $table->boolean('clasificacion_revision')->default(false)->after('activo');
            }
            if (! Schema::hasColumn('products', 'clasificacion_nota')) {
                $table->string('clasificacion_nota', 255)->nullable()->after('clasificacion_revision');
            }
        });

        $this->backfillCategories();
        $this->backfillProducts();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_values(array_filter([
                'tipo',
                'controla_stock',
                'visible_en_mesas',
                'visible_en_mostrador',
                'visible_en_kova',
                'usable_en_recetas',
                'descuenta_en_receta',
                'unidad',
                'clasificacion_revision',
                'clasificacion_nota',
            ], fn (string $c) => Schema::hasColumn('products', $c)));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            $cols = array_values(array_filter([
                'tipo',
                'controla_stock',
                'visible_en_mesas',
                'visible_en_mostrador',
                'visible_en_kova',
                'usable_en_recetas',
                'descuenta_en_receta',
                'unidad',
            ], fn (string $c) => Schema::hasColumn('categories', $c)));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }

    protected function backfillCategories(): void
    {
        $categories = DB::table('categories')->select('id', 'name')->get();
        foreach ($categories as $cat) {
            $inferred = CatalogClassification::inferCategoryClassification((string) $cat->name);
            $d = $inferred['defaults'];

            DB::table('categories')->where('id', $cat->id)->update([
                'tipo' => $d['tipo'],
                'controla_stock' => $d['controla_stock'],
                'visible_en_mesas' => $d['visible_en_mesas'],
                'visible_en_mostrador' => $d['visible_en_mostrador'],
                'visible_en_kova' => $d['visible_en_kova'],
                'usable_en_recetas' => $d['usable_en_recetas'],
                'descuenta_en_receta' => $d['descuenta_en_receta'],
                'unidad' => $d['unidad'],
            ]);
        }
    }

    protected function backfillProducts(): void
    {
        $categories = DB::table('categories')
            ->select('id', 'name', 'tipo', 'controla_stock')
            ->get()
            ->keyBy('id');

        $products = DB::table('products')
            ->select('id', 'nombre', 'tipo_producto', 'unidad_base', 'category_id')
            ->get();

        foreach ($products as $prod) {
            $cat = $prod->category_id ? $categories->get($prod->category_id) : null;
            $catArray = $cat ? [
                'tipo' => $cat->tipo,
                'controla_stock' => (bool) $cat->controla_stock,
            ] : null;

            $result = CatalogClassification::classifyExistingProduct(
                nombre: (string) $prod->nombre,
                legacyTipo: (string) $prod->tipo_producto,
                legacyUnidadBase: (string) $prod->unidad_base,
                categoryName: $cat?->name,
                categoryConfig: $catArray
            );

            $attrs = $result['attributes'];
            DB::table('products')->where('id', $prod->id)->update([
                'tipo' => $attrs['tipo'],
                'controla_stock' => $attrs['controla_stock'],
                'visible_en_mesas' => $attrs['visible_en_mesas'],
                'visible_en_mostrador' => $attrs['visible_en_mostrador'],
                'visible_en_kova' => $attrs['visible_en_kova'],
                'usable_en_recetas' => $attrs['usable_en_recetas'],
                'descuenta_en_receta' => $attrs['descuenta_en_receta'],
                'unidad' => $attrs['unidad'],
                'clasificacion_revision' => $result['needs_review'],
                'clasificacion_nota' => $result['note'],
            ]);
        }
    }
};
