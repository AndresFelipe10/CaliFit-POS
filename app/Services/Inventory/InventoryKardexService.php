<?php

namespace App\Services\Inventory;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\Excel\SimpleXlsxService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryKardexService
{
    public const TZ = 'America/Bogota';

    public function __construct(
        protected SimpleXlsxService $xlsxService
    ) {}

    /**
     * Calcula el Kardex completo (saldos iniciales, entradas, devoluciones, ventas, mermas,
     * ajustes, saldo final del período y auditoría de consistencia) para un rango de fechas.
     */
    public function buildKardex(array $filters = []): array
    {
        $range = $this->resolveDateRange($filters);
        /** @var Carbon $from */
        $from = $range['from'];
        /** @var Carbon $to */
        $to = $range['to'];

        // Buscar IDs de productos que tuvieron movimientos en el período (incluye soft-deleted para trazabilidad)
        $movedProductIds = InventoryMovement::whereBetween('created_at', [$from, $to])
            ->distinct()
            ->pluck('product_id')
            ->all();

        $productsQuery = Product::withTrashed()
            ->with('category')
            ->where(function ($q) use ($movedProductIds) {
                $q->where(function ($sub) {
                    $sub->where('activo', true)
                        ->whereNull('deleted_at')
                        ->where(function ($track) {
                            $track->where('controla_stock', true)
                                ->orWhere('usable_en_recetas', true);
                        })
                        ->whereNotIn('tipo', ['plato', 'batido']);
                });

                if (! empty($movedProductIds)) {
                    $q->orWhereIn('id', $movedProductIds);
                }
            });

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($catId = ($filters['category_id'] ?? null)) {
            $productsQuery->where('category_id', (int) $catId);
        }

        if ($tipo = ($filters['tipo'] ?? null)) {
            if ($tipo === 'bebida') {
                $productsQuery->whereIn('tipo', ['bebida', 'agua']);
            } elseif (in_array($tipo, ['plato', 'agua', 'batido', 'suplemento', 'insumo'], true)) {
                $productsQuery->where('tipo', $tipo);
            } elseif (in_array($tipo, ['INSUMO', 'SUPLEMENTO'], true)) {
                $productsQuery->where('tipo_producto', $tipo);
            }
        }

        $products = $productsQuery->orderBy('nombre')->get();
        $productIds = $products->pluck('id')->all();

        // Todos los movimientos del período ordenados cronológicamente
        $periodMovements = empty($productIds)
            ? collect()
            : InventoryMovement::with(['product', 'user'])
                ->whereIn('product_id', $productIds)
                ->whereBetween('created_at', [$from, $to])
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

        $periodByProduct = $periodMovements->groupBy('product_id');

        // Movimientos posteriores al cierre ($to) para reconstruir exactamente el stock al cierre del período
        $afterMovements = empty($productIds)
            ? collect()
            : InventoryMovement::whereIn('product_id', $productIds)
                ->where('created_at', '>', $to)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->groupBy('product_id');

        // Último movimiento inmediatamente anterior al período por producto (para verificación de auditoría)
        $lastBeforeByProduct = collect();
        if (! empty($productIds)) {
            $latestBeforeIds = InventoryMovement::whereIn('product_id', $productIds)
                ->where('created_at', '<', $from)
                ->selectRaw('MAX(id) as max_id')
                ->groupBy('product_id')
                ->pluck('max_id')
                ->all();

            if (! empty($latestBeforeIds)) {
                $lastBeforeByProduct = InventoryMovement::whereIn('id', $latestBeforeIds)
                    ->get()
                    ->keyBy('product_id');
            }
        }

        $onlyMoved = ! empty($filters['only_with_movements']);
        $rows = collect();

        foreach ($products as $product) {
            /** @var Collection<int, InventoryMovement> $pMovements */
            $pMovements = $periodByProduct->get($product->id, collect());
            if ($onlyMoved && $pMovements->isEmpty()) {
                continue;
            }

            $entradasCompra = 0.0;
            $devoluciones = 0.0;
            $salidasVenta = 0.0;
            $mermas = 0.0;
            $ajustesPos = 0.0;
            $ajustesNeg = 0.0;
            $ledgerRowErrors = 0;

            foreach ($pMovements as $m) {
                $delta = self::signedDelta($m);
                $recordedDiff = round((float) $m->new_stock - (float) $m->previous_stock, 3);
                if (abs($delta - $recordedDiff) > 0.01) {
                    $ledgerRowErrors++;
                }

                switch ($m->type) {
                    case InventoryMovement::TYPE_ENTRADA_COMPRA:
                        $entradasCompra += abs($delta);
                        break;
                    case InventoryMovement::TYPE_DEVOLUCION_ANULACION:
                        $devoluciones += abs($delta);
                        break;
                    case InventoryMovement::TYPE_SALIDA_VENTA:
                        $salidasVenta += abs($delta);
                        break;
                    case InventoryMovement::TYPE_MERMA:
                        $mermas += abs($delta);
                        break;
                    case InventoryMovement::TYPE_AJUSTE:
                        if ($delta >= 0) {
                            $ajustesPos += $delta;
                        } else {
                            $ajustesNeg += abs($delta);
                        }
                        break;
                    default:
                        if ($delta >= 0) {
                            $ajustesPos += $delta;
                        } else {
                            $ajustesNeg += abs($delta);
                        }
                        break;
                }
            }

            $entradasCompra = round($entradasCompra, 3);
            $devoluciones = round($devoluciones, 3);
            $salidasVenta = round($salidasVenta, 3);
            $mermas = round($mermas, 3);
            $ajustesPos = round($ajustesPos, 3);
            $ajustesNeg = round($ajustesNeg, 3);

            $postDelta = 0.0;
            foreach ($afterMovements->get($product->id, collect()) as $am) {
                $postDelta += self::signedDelta($am);
            }
            $postDelta = round($postDelta, 3);

            $stockActualHoy = round((float) $product->stock, 3);
            $stockCierrePeriodo = round($stockActualHoy - $postDelta, 3);
            $netPeriod = round(
                $entradasCompra + $devoluciones + $ajustesPos - $salidasVenta - $mermas - $ajustesNeg,
                3
            );
            $stockInicial = round($stockCierrePeriodo - $netPeriod, 3);

            // Verificación de auditoría contra snapshots históricos reales
            $auditOk = ($ledgerRowErrors === 0);
            $auditDiff = 0.0;

            /** @var InventoryMovement|null $lastBefore */
            $lastBefore = $lastBeforeByProduct->get($product->id);
            if ($lastBefore !== null) {
                $diffBefore = round($stockInicial - (float) $lastBefore->new_stock, 3);
                if (abs($diffBefore) > 0.01) {
                    $auditOk = false;
                    $auditDiff = $diffBefore;
                }
            }

            if ($pMovements->isNotEmpty()) {
                /** @var InventoryMovement $firstInPeriod */
                $firstInPeriod = $pMovements->first();
                $diffFirst = round($stockInicial - (float) $firstInPeriod->previous_stock, 3);
                if (abs($diffFirst) > 0.01) {
                    $auditOk = false;
                    $auditDiff = $diffFirst;
                }

                /** @var InventoryMovement $lastInPeriod */
                $lastInPeriod = $pMovements->last();
                $diffLast = round($stockCierrePeriodo - (float) $lastInPeriod->new_stock, 3);
                if (abs($diffLast) > 0.01) {
                    $auditOk = false;
                    $auditDiff = $diffLast;
                }
            }

            $controlaStock = $product->getAttribute('controla_stock') === null ? true : (bool) $product->controla_stock;
            $minStock = (float) $product->stock_minimo;
            $statusLabel = ! $controlaStock
                ? 'Sin control de stock'
                : ($stockCierrePeriodo <= 0
                    ? 'Agotado'
                    : ($minStock > 0 && $stockCierrePeriodo <= $minStock ? 'Bajo Stock' : 'Disponible'));

            $costUnit = round((float) $product->precio_compra, 2);
            $valorizadoFinal = round(max(0.0, $stockCierrePeriodo) * $costUnit, 2);
            $costoSalidasVenta = round($salidasVenta * $costUnit, 2);

            $rows->push([
                'product' => $product,
                'product_id' => $product->id,
                'sku' => $product->sku,
                'nombre' => $product->nombre,
                'categoria' => $product->category?->name ?? 'Sin categoría',
                'tipo_label' => match ($product->tipo ?? '') {
                    'agua' => 'Agua',
                    'bebida' => 'Bebida',
                    'suplemento' => 'Suplemento',
                    'insumo' => 'Insumo',
                    default => $product->tipo_producto,
                },
                'unidad' => $product->unidad_base ?? 'UNIDAD',
                'controla_stock' => $controlaStock,
                'stock_inicial' => $stockInicial,
                'entradas_compra' => $entradasCompra,
                'devoluciones' => $devoluciones,
                'ajustes_pos' => $ajustesPos,
                'salidas_venta' => $salidasVenta,
                'mermas' => $mermas,
                'ajustes_neg' => $ajustesNeg,
                'net_period' => $netPeriod,
                'stock_cierre' => $stockCierrePeriodo,
                'stock_actual' => $stockActualHoy,
                'costo_unitario' => $costUnit,
                'valorizado_final' => $valorizadoFinal,
                'costo_salidas_venta' => $costoSalidasVenta,
                'movimientos_count' => $pMovements->count(),
                'status_label' => $statusLabel,
                'audit_ok' => $auditOk,
                'audit_diff' => $auditDiff,
            ]);
        }

        // Totales globales del Kardex
        $summary = [
            'total_products' => $rows->count(),
            'moved_products' => $rows->where('movimientos_count', '>', 0)->count(),
            'total_movements' => $periodMovements->count(),
            'total_entradas_ops' => $periodMovements->where('type', InventoryMovement::TYPE_ENTRADA_COMPRA)->count(),
            'total_ventas_ops' => $periodMovements->where('type', InventoryMovement::TYPE_SALIDA_VENTA)->count(),
            'total_mermas_ops' => $periodMovements->where('type', InventoryMovement::TYPE_MERMA)->count(),
            'total_valorizado_final' => round($rows->sum('valorizado_final'), 2),
            'total_costo_vendido' => round($rows->sum('costo_salidas_venta'), 2),
            'audit_warnings_count' => $rows->where('audit_ok', false)->count(),
        ];

        $categories = Category::orderBy('name')->get();

        return [
            'rows' => $rows,
            'movements' => $periodMovements->sortByDesc('id')->values(),
            'summary' => $summary,
            'range' => $range,
            'categories' => $categories,
            'filters' => [
                'period' => $range['period'],
                'ref_date' => $range['ref_date'],
                'month_value' => $range['month_value'],
                'date_from' => $from->format('Y-m-d'),
                'date_to' => $to->format('Y-m-d'),
                'search' => (string) ($filters['search'] ?? ''),
                'category_id' => $filters['category_id'] ?? '',
                'tipo' => $filters['tipo'] ?? '',
                'only_with_movements' => $onlyMoved,
            ],
        ];
    }

    /**
     * Calcula el delta con signo exacto de un movimiento de inventario.
     */
    public static function signedDelta(InventoryMovement $movement): float
    {
        $qty = (float) $movement->quantity;

        return match ($movement->type) {
            InventoryMovement::TYPE_ENTRADA_COMPRA,
            InventoryMovement::TYPE_DEVOLUCION_ANULACION => round(abs($qty), 3),
            InventoryMovement::TYPE_SALIDA_VENTA,
            InventoryMovement::TYPE_MERMA => -round(abs($qty), 3),
            InventoryMovement::TYPE_AJUSTE => round($qty, 3),
            default => round((float) $movement->new_stock - (float) $movement->previous_stock, 3),
        };
    }

    /**
     * Resuelve el rango horario exacto en zona horaria America/Bogota según el filtro (día/semana/mes/rango).
     */
    public function resolveDateRange(array $filters): array
    {
        $period = strtolower(trim((string) ($filters['period'] ?? 'day')));
        if (! in_array($period, ['day', 'week', 'month', 'custom'], true)) {
            $period = 'day';
        }

        $todayStr = now(self::TZ)->toDateString();
        $refDateStr = (string) ($filters['ref_date'] ?? $filters['date_from'] ?? $todayStr);
        $monthValue = (string) ($filters['month_value'] ?? '');

        try {
            $ref = Carbon::parse($refDateStr, self::TZ);
        } catch (\Throwable) {
            $ref = now(self::TZ);
        }

        if ($period === 'week') {
            $from = $ref->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $to = $ref->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $label = 'Semana del ' . $from->format('d/m/Y') . ' al ' . $to->format('d/m/Y');
            $prevLabel = 'Saldo previo a la semana (' . $from->copy()->subDay()->format('d/m') . ')';
        } elseif ($period === 'month') {
            if (preg_match('/^\d{4}-\d{2}$/', $monthValue)) {
                $ref = Carbon::createFromFormat('Y-m', $monthValue, self::TZ)->startOfMonth();
            }
            $from = $ref->copy()->startOfMonth()->startOfDay();
            $to = $ref->copy()->endOfMonth()->endOfDay();
            $monthValue = $from->format('Y-m');
            $label = 'Mes ' . ucfirst($from->locale('es')->translatedFormat('F Y'));
            $prevLabel = 'Saldo cierre mes anterior (' . $from->copy()->subDay()->format('d/m/Y') . ')';
        } elseif ($period === 'custom' && ! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $from = Carbon::parse((string) $filters['date_from'], self::TZ)->startOfDay();
            $to = Carbon::parse((string) $filters['date_to'], self::TZ)->endOfDay();
            if ($to->lt($from)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }
            $label = 'Del ' . $from->format('d/m/Y') . ' al ' . $to->format('d/m/Y');
            $prevLabel = 'Saldo cierre anterior (' . $from->copy()->subDay()->format('d/m/Y') . ')';
        } else {
            $period = 'day';
            $from = $ref->copy()->startOfDay();
            $to = $ref->copy()->endOfDay();
            $isToday = $from->toDateString() === $todayStr;
            $label = ($isToday ? 'Hoy · ' : 'Día · ') . $from->format('d/m/Y');
            $prevLabel = 'Saldo cierre día anterior (' . $from->copy()->subDay()->format('d/m/Y') . ')';
        }

        if ($monthValue === '') {
            $monthValue = $from->format('Y-m');
        }

        return [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'ref_date' => $ref->toDateString(),
            'month_value' => $monthValue,
            'label' => $label,
            'previous_label' => $prevLabel,
        ];
    }

    /**
     * Genera y descarga el libro Excel (.xlsx) estilizado del Kardex (2 hojas con fórmulas).
     */
    public function exportXlsx(array $filters): Response
    {
        $kardex = $this->buildKardex($filters);
        $range = $kardex['range'];
        $summary = $kardex['summary'];

        $sheet1Rows = [];
        $sheet1Rows[] = [
            ['v' => 'SABORCALIFIT · REPORTE KARDEX E INVENTARIO VALORIZADO', 's' => SimpleXlsxService::STYLE_TITLE_DARK],
        ];
        $sheet1Rows[] = [
            ['v' => "Período: {$range['label']} | Generado: " . now(self::TZ)->format('d/m/Y H:i') . " | Consistencia contable: " . ($summary['audit_warnings_count'] === 0 ? '100% CUADRADO' : "{$summary['audit_warnings_count']} alerta(s)"), 's' => SimpleXlsxService::STYLE_SUBTITLE],
        ];
        $sheet1Rows[] = [
            ['v' => 'SKU', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Producto / Insumo', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Categoría', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Tipo', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Unidad', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Saldo Anterior (Inicial)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '+ Entradas Compra', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '+ Devoluciones', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '+ Ajustes (+)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '- Vendido / Receta', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '- Mermas', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => '- Ajustes (-)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Saldo Cierre Período', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Stock Actual Hoy', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Costo Unitario ($)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Valorizado Cierre ($)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Estado', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Auditoría Matemática', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
        ];

        $firstDataRow = 4;
        foreach ($kardex['rows'] as $idx => $r) {
            $excelRow = $firstDataRow + $idx;
            $textStyle = ($idx % 2 === 1) ? SimpleXlsxService::STYLE_ZEBRA : SimpleXlsxService::STYLE_DEFAULT;
            $sheet1Rows[] = [
                ['v' => self::sanitizeSpreadsheetText($r['sku']), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($r['nombre']), 's' => SimpleXlsxService::STYLE_BOLD],
                ['v' => self::sanitizeSpreadsheetText($r['categoria']), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($r['tipo_label']), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($r['unidad']), 's' => $textStyle],
                ['v' => $r['stock_inicial'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['entradas_compra'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['devoluciones'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['ajustes_pos'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['salidas_venta'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['mermas'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['ajustes_neg'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['stock_cierre'], 'f' => "ROUND(F{$excelRow}+G{$excelRow}+H{$excelRow}+I{$excelRow}-J{$excelRow}-K{$excelRow}-L{$excelRow},3)", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $r['stock_actual'], 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $r['costo_unitario'], 't' => 'n', 's' => SimpleXlsxService::STYLE_CURRENCY],
                ['v' => $r['valorizado_final'], 'f' => "MAX(0,M{$excelRow})*O{$excelRow}", 's' => SimpleXlsxService::STYLE_CURRENCY],
                ['v' => $r['status_label'], 's' => $textStyle],
                ['v' => $r['audit_ok'] ? 'EXACTO' : ('DESCUADRE (' . $r['audit_diff'] . ')'), 's' => $r['audit_ok'] ? SimpleXlsxService::STYLE_BADGE_OK : SimpleXlsxService::STYLE_BADGE_WARN],
            ];
        }

        if ($kardex['rows']->isNotEmpty()) {
            $lastDataRow = $firstDataRow + $kardex['rows']->count() - 1;
            $sheet1Rows[] = [
                ['v' => 'TOTALES', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $summary['total_products'] . ' producto(s)', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => '', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => '', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => '', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('stock_inicial'), 'f' => "SUM(F{$firstDataRow}:F{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('entradas_compra'), 'f' => "SUM(G{$firstDataRow}:G{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('devoluciones'), 'f' => "SUM(H{$firstDataRow}:H{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('ajustes_pos'), 'f' => "SUM(I{$firstDataRow}:I{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('salidas_venta'), 'f' => "SUM(J{$firstDataRow}:J{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('mermas'), 'f' => "SUM(K{$firstDataRow}:K{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('ajustes_neg'), 'f' => "SUM(L{$firstDataRow}:L{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('stock_cierre'), 'f' => "SUM(M{$firstDataRow}:M{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $kardex['rows']->sum('stock_actual'), 'f' => "SUM(N{$firstDataRow}:N{$lastDataRow})", 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => '', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $summary['total_valorizado_final'], 'f' => "SUM(P{$firstDataRow}:P{$lastDataRow})", 's' => SimpleXlsxService::STYLE_CURRENCY],
                ['v' => '', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
                ['v' => $summary['audit_warnings_count'] === 0 ? 'TODO EXACTO' : 'REVISAR', 's' => SimpleXlsxService::STYLE_TOTAL_ROW],
            ];
        }

        // Hoja 2: Movimientos detallados cronológicos
        $sheet2Rows = [];
        $sheet2Rows[] = [
            ['v' => "SABORCALIFIT · DETALLE CRONOLÓGICO DE MOVIMIENTOS ({$range['label']})", 's' => SimpleXlsxService::STYLE_TITLE_DARK],
        ];
        $sheet2Rows[] = [
            ['v' => 'Fecha y Hora', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'SKU', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Producto', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Tipo Movimiento', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Entrada (+)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Salida (-)', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Stock Anterior', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Nuevo Stock', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Unidad', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Motivo / Referencia', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ['v' => 'Responsable', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
        ];

        foreach ($kardex['movements'] as $idx => $m) {
            $delta = self::signedDelta($m);
            $textStyle = ($idx % 2 === 1) ? SimpleXlsxService::STYLE_ZEBRA : SimpleXlsxService::STYLE_DEFAULT;
            $typeLabel = match ($m->type) {
                InventoryMovement::TYPE_ENTRADA_COMPRA => 'Entrada por Compra',
                InventoryMovement::TYPE_SALIDA_VENTA => 'Salida por Venta / Receta',
                InventoryMovement::TYPE_MERMA => 'Merma / Pérdida',
                InventoryMovement::TYPE_AJUSTE => 'Ajuste Conteo Físico',
                InventoryMovement::TYPE_DEVOLUCION_ANULACION => 'Devolución por Anulación',
                default => $m->type,
            };

            $sheet2Rows[] = [
                ['v' => $m->created_at->timezone(self::TZ)->format('d/m/Y H:i:s'), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($m->product?->sku ?? 'N/A'), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($m->product?->nombre ?? 'Producto Eliminado'), 's' => SimpleXlsxService::STYLE_BOLD],
                ['v' => self::sanitizeSpreadsheetText($typeLabel), 's' => $textStyle],
                ['v' => $delta > 0 ? $delta : 0.0, 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => $delta < 0 ? abs($delta) : 0.0, 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => (float) $m->previous_stock, 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => (float) $m->new_stock, 't' => 'n', 's' => SimpleXlsxService::STYLE_NUMBER_DEC],
                ['v' => self::sanitizeSpreadsheetText($m->product?->unidad_base ?? ''), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText((string) ($m->reason ?? '')), 's' => $textStyle],
                ['v' => self::sanitizeSpreadsheetText($m->user?->name ?? 'Sistema'), 's' => $textStyle],
            ];
        }

        $binary = $this->xlsxService->buildWorkbook([
            [
                'name' => '1_Resumen_Kardex',
                'freezeRow' => 3,
                'colWidths' => [14, 30, 18, 13, 11, 16, 16, 14, 14, 16, 13, 14, 17, 16, 15, 18, 14, 18],
                'rows' => $sheet1Rows,
            ],
            [
                'name' => '2_Movimientos_Kardex',
                'freezeRow' => 2,
                'colWidths' => [20, 14, 30, 24, 14, 14, 16, 16, 11, 40, 20],
                'rows' => $sheet2Rows,
            ],
        ]);

        $filename = 'kardex_inventario_califit_' . $range['from']->format('Ymd') . '_' . $range['to']->format('Ymd') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Genera descarga CSV del Kardex con BOM UTF-8.
     */
    public function streamCsv(array $filters): StreamedResponse
    {
        $kardex = $this->buildKardex($filters);
        $range = $kardex['range'];
        $filename = 'kardex_inventario_califit_' . $range['from']->format('Ymd') . '_' . $range['to']->format('Ymd') . '.csv';

        return response()->stream(function () use ($kardex, $range) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ["KARDEX INVENTARIO SABORCALIFIT", $range['label'], "Desde: " . $range['from']->format('d/m/Y'), "Hasta: " . $range['to']->format('d/m/Y')], ';');
            fputcsv($out, [
                'SKU', 'Producto', 'Categoria', 'Tipo', 'Unidad',
                'Saldo Anterior', 'Entradas Compra (+)', 'Devoluciones (+)', 'Ajustes (+)',
                'Vendido / Receta (-)', 'Mermas (-)', 'Ajustes (-)',
                'Saldo Cierre Periodo', 'Stock Actual Hoy', 'Costo Unitario', 'Valorizado Cierre', 'Estado', 'Auditoria',
            ], ';');

            foreach ($kardex['rows'] as $r) {
                fputcsv($out, [
                    self::sanitizeSpreadsheetText($r['sku']),
                    self::sanitizeSpreadsheetText($r['nombre']),
                    self::sanitizeSpreadsheetText($r['categoria']),
                    self::sanitizeSpreadsheetText($r['tipo_label']),
                    self::sanitizeSpreadsheetText($r['unidad']),
                    $r['stock_inicial'],
                    $r['entradas_compra'],
                    $r['devoluciones'],
                    $r['ajustes_pos'],
                    $r['salidas_venta'],
                    $r['mermas'],
                    $r['ajustes_neg'],
                    $r['stock_cierre'],
                    $r['stock_actual'],
                    $r['costo_unitario'],
                    $r['valorizado_final'],
                    self::sanitizeSpreadsheetText($r['status_label']),
                    $r['audit_ok'] ? 'EXACTO' : ('DESCUADRE ' . $r['audit_diff']),
                ], ';');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Neutraliza inyección de fórmulas en celdas de texto libre al exportar a CSV / Excel.
     */
    public static function sanitizeSpreadsheetText(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }

        if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $str) || str_starts_with($str, "\t") || str_starts_with($str, "\r")) {
            return "'" . $str;
        }

        return $str;
    }
}
