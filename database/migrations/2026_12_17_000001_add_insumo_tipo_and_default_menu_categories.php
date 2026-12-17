<?php

use App\Support\CatalogClassification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Migración no destructiva:
     * 1) Agrega `insumo_tipo` nullable (`cocina`, `bebidas`, `deportivo`) en `products`
     *    y clasifica automáticamente los insumos existentes sin tocar productos vendibles.
     * 2) Garantiza las 5 categorías estándar de carta (Ejecutivos, Bandejas, Bebidas,
     *    Batidos, Platos Especiales) sin sobrescribir ni borrar categorías existentes.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'insumo_tipo')) {
                $table->string('insumo_tipo', 30)->nullable()->after('tipo');
            }
        });

        $this->backfillInsumoTipos();
        $this->ensureDefaultMenuCategories();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'insumo_tipo')) {
                $table->dropColumn('insumo_tipo');
            }
        });
    }

    protected function backfillInsumoTipos(): void
    {
        $categoriesById = DB::table('categories')->pluck('name', 'id');

        $rows = DB::table('products')
            ->where(function ($q) {
                $q->where('tipo', 'insumo')
                    ->orWhere('tipo_producto', 'INSUMO');
            })
            ->select(['id', 'nombre', 'category_id', 'insumo_tipo'])
            ->get();

        foreach ($rows as $row) {
            if (! empty($row->insumo_tipo)) {
                continue;
            }

            $catName = $row->category_id ? (string) ($categoriesById[$row->category_id] ?? '') : '';
            $inferred = CatalogClassification::inferInsumoTipo((string) $row->nombre, $catName);

            DB::table('products')
                ->where('id', $row->id)
                ->update(['insumo_tipo' => $inferred]);
        }
    }

    protected function ensureDefaultMenuCategories(): void
    {
        $defaults = [
            [
                'name' => 'Ejecutivos',
                'description' => 'Menús ejecutivos diarios preparados por receta.',
                'tipo' => 'plato',
                'controla_stock' => false,
            ],
            [
                'name' => 'Bandejas',
                'description' => 'Bandejas armadas del día preparadas por receta.',
                'tipo' => 'plato',
                'controla_stock' => false,
            ],
            [
                'name' => 'Bebidas',
                'description' => 'Bebidas frías, aguas, gaseosas e hidratantes.',
                'tipo' => 'bebida',
                'controla_stock' => true,
            ],
            [
                'name' => 'Batidos',
                'description' => 'Batidos proteicos y smoothies preparados por receta.',
                'tipo' => 'batido',
                'controla_stock' => false,
            ],
            [
                'name' => 'Platos Especiales',
                'description' => 'Platos especiales de carta preparados por receta.',
                'tipo' => 'plato',
                'controla_stock' => false,
            ],
        ];

        $existingNormalized = DB::table('categories')
            ->pluck('name')
            ->map(fn ($name) => Str::lower(Str::ascii(trim((string) $name))))
            ->flip();

        $now = now();
        foreach ($defaults as $cat) {
            $normalizedName = Str::lower(Str::ascii(trim($cat['name'])));
            if ($existingNormalized->has($normalizedName)) {
                continue;
            }

            DB::table('categories')->insert([
                'name' => $cat['name'],
                'description' => $cat['description'],
                'is_active' => true,
                'tipo' => $cat['tipo'],
                'controla_stock' => $cat['controla_stock'],
                'visible_en_mesas' => true,
                'visible_en_mostrador' => true,
                'visible_en_kova' => true,
                'usable_en_recetas' => false,
                'descuenta_en_receta' => false,
                'unidad' => 'unidad',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $existingNormalized->put($normalizedName, true);
        }
    }
};
