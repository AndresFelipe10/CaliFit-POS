<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Taxonomía unificada para categorías y productos (Sección 2):
 * separa qué es el ítem (`tipo`), si controla stock (`controla_stock`)
 * y en qué canales/procesos aplica (`visible_en_*`, `usable_en_recetas`, `descuenta_en_receta`).
 */
class CatalogClassification
{
    public const TIPOS = ['plato', 'bebida', 'agua', 'batido', 'suplemento', 'insumo'];

    public const INSUMO_TIPOS = ['cocina', 'bebidas', 'deportivo'];

    public const INSUMO_TIPO_LABELS = [
        'cocina' => 'Insumos de Cocina',
        'bebidas' => 'Insumos de Bebidas',
        'deportivo' => 'Insumos Deportivos',
    ];

    public const UNIDADES = ['g', 'kg', 'ml', 'l', 'unidad'];

    public const LEGACY_TIPO_MAP = [
        'plato' => 'PLATO',
        'batido' => 'PREPARACION',
        'bebida' => 'SUPLEMENTO',
        'agua' => 'SUPLEMENTO',
        'suplemento' => 'SUPLEMENTO',
        'insumo' => 'INSUMO',
    ];

    /**
     * Reglas por defecto según tipo de ítem o categoría.
     *
     * @return array<string, mixed>
     */
    public static function defaultsForType(string $tipo, ?string $unidad = null): array
    {
        $tipoNorm = self::normalizeTipo($tipo);

        return match ($tipoNorm) {
            'plato', 'batido' => [
                'tipo' => $tipoNorm,
                'controla_stock' => false,
                'visible_en_mesas' => true,
                'visible_en_mostrador' => true,
                'visible_en_kova' => true,
                'usable_en_recetas' => false,
                'descuenta_en_receta' => false,
                'unidad' => self::normalizeUnidad($unidad ?? 'unidad'),
            ],
            'bebida', 'agua', 'suplemento' => [
                'tipo' => $tipoNorm,
                'controla_stock' => true,
                'visible_en_mesas' => true,
                'visible_en_mostrador' => true,
                'visible_en_kova' => true,
                'usable_en_recetas' => false,
                'descuenta_en_receta' => false,
                'unidad' => self::normalizeUnidad($unidad ?? 'unidad'),
            ],
            'insumo' => [
                'tipo' => 'insumo',
                'controla_stock' => true,
                'visible_en_mesas' => false,
                'visible_en_mostrador' => false,
                'visible_en_kova' => false,
                'usable_en_recetas' => true,
                'descuenta_en_receta' => true,
                'unidad' => self::normalizeUnidad($unidad ?? 'g'),
            ],
        };
    }

    public static function normalizeTipo(?string $tipo): string
    {
        $clean = Str::lower(Str::ascii(trim((string) $tipo)));

        return in_array($clean, self::TIPOS, true) ? $clean : 'plato';
    }

    public static function normalizeUnidad(?string $unidad): string
    {
        $clean = Str::lower(Str::ascii(trim((string) $unidad)));

        return match ($clean) {
            'g', 'gr', 'gramo', 'gramos' => 'g',
            'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kg',
            'ml', 'mililitro', 'mililitros' => 'ml',
            'l', 'lt', 'litro', 'litros' => 'l',
            default => 'unidad',
        };
    }

    public static function unitFromLegacy(?string $unidadBase): string
    {
        return match (strtoupper(trim((string) $unidadBase))) {
            'GRAMO' => 'g',
            'MILILITRO' => 'ml',
            default => 'unidad',
        };
    }

    public static function legacyUnidadFromUnidad(?string $unidad): string
    {
        return match (self::normalizeUnidad($unidad)) {
            'g', 'kg' => 'GRAMO',
            'ml', 'l' => 'MILILITRO',
            default => 'UNIDAD',
        };
    }

    /**
     * Lista de unidades de compra compatibles con una unidad base de inventario.
     *
     * @return list<string>
     */
    public static function compatiblePurchaseUnitsForBaseUnit(?string $unidadBase): array
    {
        return match (strtoupper(trim((string) $unidadBase))) {
            'GRAMO' => ['g', 'gramo', 'gramos', 'libra', 'libras', 'lb', 'lbs', 'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos'],
            'MILILITRO' => ['ml', 'mililitro', 'mililitros', 'l', 'lt', 'litro', 'litros'],
            default => ['unidad', 'unidades', 'und', 'un'],
        };
    }

    public static function isPurchaseUnitCompatible(?string $unidadBase, ?string $purchaseUnit): bool
    {
        $unit = strtolower(trim((string) $purchaseUnit));

        return in_array($unit, self::compatiblePurchaseUnitsForBaseUnit($unidadBase), true);
    }

    public static function legacyTipoFromTipo(?string $tipo): string
    {
        $norm = self::normalizeTipo($tipo);

        return self::LEGACY_TIPO_MAP[$norm] ?? 'PLATO';
    }

    public static function defaultTipoFromLegacy(?string $legacyTipo, ?string $nombre = null, ?string $categoryName = null): string
    {
        $haystack = Str::lower(Str::ascii(trim(($categoryName ?? '') . ' ' . ($nombre ?? ''))));

        return match (strtoupper(trim((string) $legacyTipo))) {
            'INSUMO' => 'insumo',
            'PREPARACION' => 'batido',
            'SUPLEMENTO' => self::detectLiquidOrSupplementType($haystack),
            'PLATO' => preg_match('/\b(batido|batidos|smoothie|shake|malteada)\b/', $haystack) ? 'batido' : 'plato',
            default => 'plato',
        };
    }

    /**
     * Infiere la clasificación de una categoría a partir de su nombre actual.
     *
     * @return array{tipo: string, matched: bool, defaults: array<string, mixed>}
     */
    public static function inferCategoryClassification(string $name): array
    {
        $norm = Str::lower(Str::ascii(trim($name)));

        $tipo = null;
        if (preg_match('/\b(insumo|insumos|materia prima|materias primas|ingrediente|ingredientes|despensa)\b/', $norm)) {
            $tipo = 'insumo';
        } elseif (preg_match('/\b(agua|aguas)\b/', $norm)) {
            $tipo = 'agua';
        } elseif (preg_match('/\b(bebida|bebidas|gaseosa|gaseosas|soda|jugo|jugos|hidratacion|infusion)\b/', $norm)) {
            $tipo = 'bebida';
        } elseif (preg_match('/\b(batido|batidos|smoothie|smoothies|shake)\b/', $norm)) {
            $tipo = 'batido';
        } elseif (preg_match('/\b(suplemento|suplementos|suplementacion|proteina en polvo|creatina)\b/', $norm)) {
            $tipo = 'suplemento';
        } elseif (preg_match('/\b(plato|platos|ejecutivo|ejecutivos|bandeja|bandejas|especial|especiales|almuerzo|almuerzos|desayuno|desayunos|cena|bowl|bowls|combo|menu|comida)\b/', $norm)) {
            $tipo = 'plato';
        }

        $matched = $tipo !== null;
        $resolvedTipo = $tipo ?? 'plato';

        return [
            'tipo' => $resolvedTipo,
            'matched' => $matched,
            'defaults' => self::defaultsForType($resolvedTipo),
        ];
    }

    /**
     * Clasifica un producto existente sin perder compatibilidad con su categoría ni tipo legado.
     * Devuelve también `needs_review` y `note` cuando no es posible clasificarlo sin ambigüedad.
     *
     * @return array{attributes: array<string, mixed>, needs_review: bool, note: ?string}
     */
    public static function classifyExistingProduct(
        string $nombre,
        string $legacyTipo,
        string $legacyUnidadBase,
        ?string $categoryName = null,
        ?array $categoryConfig = null
    ): array {
        $unit = self::unitFromLegacy($legacyUnidadBase);
        $legacyUpper = strtoupper(trim($legacyTipo));
        $catText = Str::lower(Str::ascii(trim((string) $categoryName)));
        $prodText = Str::lower(Str::ascii(trim($nombre)));
        $needsReview = false;
        $notes = [];

        if ($categoryName === null || trim($categoryName) === '') {
            $needsReview = true;
            $notes[] = 'Sin categoría asignada; clasificado usando tipo heredado/nombre.';
        }

        // Caso especial detectado en datos reales: ítem en categoría de insumos marcado como PLATO/PREPARACION o con unidad GRAMO/MILILITRO.
        $catIsInsumo = $catText !== '' && preg_match('/\b(insumo|insumos|materia prima|ingrediente)\b/', $catText);
        if ($catIsInsumo && $legacyUpper !== 'INSUMO') {
            $needsReview = true;
            $notes[] = "Categoría '{$categoryName}' indica insumo, pero tipo_producto actual es {$legacyUpper}.";
            $attrs = self::defaultsForType('insumo', $unit);

            return [
                'attributes' => $attrs,
                'needs_review' => true,
                'note' => implode(' ', $notes),
            ];
        }

        if ($legacyUpper === 'INSUMO') {
            $attrs = self::defaultsForType('insumo', $unit);

            return [
                'attributes' => $attrs,
                'needs_review' => $needsReview,
                'note' => empty($notes) ? null : implode(' ', $notes),
            ];
        }

        if ($legacyUpper === 'PREPARACION') {
            $tipo = preg_match('/\b(agua|aguas)\b/', $catText . ' ' . $prodText)
                ? 'agua'
                : (preg_match('/\b(bebida|jugo|limonada|soda)\b/', $catText . ' ' . $prodText) ? 'bebida' : 'batido');
            $attrs = self::defaultsForType($tipo, $unit);
            // Preparaciones con receta no controlan stock propio
            $attrs['controla_stock'] = false;

            return [
                'attributes' => $attrs,
                'needs_review' => $needsReview,
                'note' => empty($notes) ? null : implode(' ', $notes),
            ];
        }

        if ($legacyUpper === 'SUPLEMENTO') {
            $tipo = self::detectLiquidOrSupplementType(trim($catText . ' ' . $prodText));
            $attrs = self::defaultsForType($tipo, $unit);
            // Todo SUPLEMENTO legado mantiene control de stock propio
            $attrs['controla_stock'] = true;

            return [
                'attributes' => $attrs,
                'needs_review' => $needsReview,
                'note' => empty($notes) ? null : implode(' ', $notes),
            ];
        }

        // PLATO
        if ($categoryConfig && isset($categoryConfig['tipo']) && in_array($categoryConfig['tipo'], ['batido', 'bebida', 'agua', 'suplemento'], true)) {
            $attrs = self::defaultsForType($categoryConfig['tipo'], $unit);
            $attrs['controla_stock'] = (bool) ($categoryConfig['controla_stock'] ?? $attrs['controla_stock']);
        } else {
            $inferredType = preg_match('/\b(batido|smoothie|shake)\b/', $prodText) ? 'batido' : 'plato';
            $attrs = self::defaultsForType($inferredType, $unit);
        }

        return [
            'attributes' => $attrs,
            'needs_review' => $needsReview,
            'note' => empty($notes) ? null : implode(' ', $notes),
        ];
    }

    protected static function detectLiquidOrSupplementType(string $text): string
    {
        if (preg_match('/\b(agua|aguas|brisa|cristal|manantial|h2o)\b/', $text)) {
            return 'agua';
        }
        if (preg_match('/\b(bebida|bebidas|gaseosa|soda|te|tea|hatsub|jugo|limonada|hidratante|electrolit)\b/', $text)) {
            return 'bebida';
        }
        if (preg_match('/\b(batido|batidos|smoothie)\b/', $text)) {
            return 'batido';
        }

        return 'suplemento';
    }

    public static function normalizeInsumoTipo(?string $insumoTipo): string
    {
        $clean = Str::lower(Str::ascii(trim((string) $insumoTipo)));

        return match ($clean) {
            'bebida', 'bebidas' => 'bebidas',
            'deportivo', 'deportivos', 'suplemento', 'suplementos' => 'deportivo',
            default => 'cocina',
        };
    }

    public static function insumoTipoLabel(?string $insumoTipo): ?string
    {
        if (! $insumoTipo) {
            return null;
        }

        return self::INSUMO_TIPO_LABELS[self::normalizeInsumoTipo($insumoTipo)] ?? 'Insumos de Cocina';
    }

    public static function inferInsumoTipo(string $nombre, ?string $categoryName = null): string
    {
        $text = Str::lower(Str::ascii(trim(($categoryName ?? '') . ' ' . $nombre)));

        if (preg_match('/\b(whey|proteina|creatina|bcaa|aminoacido|aminoacidos|glutamina|colageno|pre.?entreno|deportiv|suplement)\b/', $text)) {
            return 'deportivo';
        }

        if (preg_match('/\b(bebida|bebidas|jugo|pulpa|limon|limonada|naranja|maracuya|mora|fresa|lulo|mango|agua|gaseosa|soda|infusion|cafe|te\b|panela|hielo|almendra)\b/', $text)) {
            return 'bebidas';
        }

        return 'cocina';
    }
}
