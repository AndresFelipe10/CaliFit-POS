@extends('layouts.app')

@section('title', 'Kardex de Inventario y Saldos | SaborCaliFit')

@section('content')
<style>
.kardex-period-pills .btn {
    border-radius: 999px;
    font-weight: 600;
    font-size: 0.84rem;
    padding: 0.42rem 0.95rem;
}
.kardex-table th {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #475569;
    white-space: nowrap;
}
.kardex-table td {
    font-size: 0.83rem;
    vertical-align: middle;
}
.kardex-tabs-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    padding: 0.75rem 1rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.kardex-tabs-bar .nav-link {
    border-radius: 999px;
    padding: 0.45rem 0.95rem;
    font-size: 0.84rem;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    border: 1px solid #e2e8f0;
}
.kardex-tabs-bar .nav-link.active {
    background: #0f172a !important;
    color: #ffffff !important;
    border-color: #0f172a !important;
}
@media print {
    .no-print, .navbar, .sidebar-desktop, .offcanvas { display: none !important; }
    .main-content, .container { max-width: 100% !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
    .tab-pane { display: block !important; opacity: 1 !important; }
}
</style>

@php
    $exportParams = array_filter([
        'period' => $filters['period'],
        'ref_date' => $filters['ref_date'],
        'month_value' => $filters['month_value'],
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'search' => $filters['search'],
        'category_id' => $filters['category_id'],
        'tipo' => $filters['tipo'],
        'only_with_movements' => $filters['only_with_movements'] ? '1' : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="container-fluid px-2 px-md-3 py-3">
    {{-- Encabezado --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="califit-page-title">
                <i class="bi bi-journal-check text-success"></i> Kardex de Inventario
            </h1>
            <p class="califit-page-subtitle mb-0">
                Control contable exacto por período (<strong>{{ $range['label'] }}</strong>): saldo anterior, compras, salidas por venta/receta, mermas, ajustes y cierre.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('inventory.kardex.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
               class="btn btn-califit btn-sm rounded-pill px-3 fw-bold shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Descargar Excel (.xlsx)
            </a>
            <a href="{{ route('inventory.kardex.export', array_merge($exportParams, ['format' => 'csv'])) }}"
               class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-filetype-csv me-1"></i> CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-printer me-1"></i> Imprimir / PDF
            </button>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-boxes me-1"></i> Inventario
            </a>
        </div>
    </div>

    {{-- Filtros Día / Semana / Mes / Personalizado --}}
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-3 no-print">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('inventory.kardex') }}" id="kardexFilterForm">
                <input type="hidden" name="period" id="kardexPeriodInput" value="{{ $filters['period'] }}">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="kardex-period-pills d-flex flex-wrap gap-1.5">
                        <button type="button" onclick="selectKardexPeriod('day')"
                                class="btn {{ $filters['period'] === 'day' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            <i class="bi bi-calendar-day me-1"></i> Día
                        </button>
                        <button type="button" onclick="selectKardexPeriod('week')"
                                class="btn {{ $filters['period'] === 'week' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            <i class="bi bi-calendar-week me-1"></i> Semana
                        </button>
                        <button type="button" onclick="selectKardexPeriod('month')"
                                class="btn {{ $filters['period'] === 'month' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            <i class="bi bi-calendar-month me-1"></i> Mes
                        </button>
                        <button type="button" onclick="selectKardexPeriod('custom')"
                                class="btn {{ $filters['period'] === 'custom' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            <i class="bi bi-calendar-range me-1"></i> Rango Libre
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill">
                            <i class="bi bi-clock-history me-1"></i>{{ $range['previous_label'] }}
                        </span>
                    </div>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-2 {{ in_array($filters['period'], ['day', 'week'], true) ? '' : 'd-none' }}" id="kardexRefDateCol">
                        <label class="form-label small fw-semibold text-muted mb-1">{{ $filters['period'] === 'week' ? 'Fecha dentro de la semana' : 'Fecha del día' }}</label>
                        <input type="date" name="ref_date" class="form-control form-control-sm" value="{{ $filters['ref_date'] }}" onchange="document.getElementById('kardexFilterForm').submit()">
                    </div>

                    <div class="col-6 col-md-2 {{ $filters['period'] === 'month' ? '' : 'd-none' }}" id="kardexMonthCol">
                        <label class="form-label small fw-semibold text-muted mb-1">Mes</label>
                        <input type="month" name="month_value" class="form-control form-control-sm" value="{{ $filters['month_value'] }}" onchange="document.getElementById('kardexFilterForm').submit()">
                    </div>

                    <div class="col-6 col-md-2 {{ $filters['period'] === 'custom' ? '' : 'd-none' }}" id="kardexFromCol">
                        <label class="form-label small fw-semibold text-muted mb-1">Desde</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] }}">
                    </div>

                    <div class="col-6 col-md-2 {{ $filters['period'] === 'custom' ? '' : 'd-none' }}" id="kardexToCol">
                        <label class="form-label small fw-semibold text-muted mb-1">Hasta</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] }}">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Buscar Producto / SKU</label>
                        <input type="text" name="search" class="form-control form-control-sm" value="{{ $filters['search'] }}" placeholder="Ej: Pechuga, Agua, INS-...">
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Categoría</label>
                        <select name="category_id" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string)$filters['category_id'] === (string)$cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Tipo</label>
                        <select name="tipo" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <option value="insumo" {{ $filters['tipo'] === 'insumo' ? 'selected' : '' }}>Insumos</option>
                            <option value="bebida" {{ $filters['tipo'] === 'bebida' ? 'selected' : '' }}>Bebidas y Aguas</option>
                            <option value="suplemento" {{ $filters['tipo'] === 'suplemento' ? 'selected' : '' }}>Suplementos</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-auto d-flex align-items-center gap-2 ms-auto">
                        <div class="form-check form-switch mb-0 me-1">
                            <input class="form-check-input" type="checkbox" name="only_with_movements" value="1" id="onlyMovedCheck"
                                   {{ $filters['only_with_movements'] ? 'checked' : '' }} onchange="document.getElementById('kardexFilterForm').submit()">
                            <label class="form-check-label small fw-semibold text-dark" for="onlyMovedCheck">Solo con movimientos</label>
                        </div>
                        <button type="submit" class="btn btn-califit btn-sm px-3 fw-bold">
                            <i class="bi bi-funnel me-1"></i> Aplicar
                        </button>
                        <a href="{{ route('inventory.kardex') }}" class="btn btn-outline-secondary btn-sm" title="Volver a Hoy">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- KPIs Resumen --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block">Valorizado al Cierre</span>
                        <div class="califit-kpi-value text-success">${{ number_format($summary['total_valorizado_final'], 0, ',', '.') }}</div>
                        <small class="text-muted">{{ $summary['total_products'] }} ítem(s) en Kardex</small>
                    </div>
                    <div class="califit-kpi-icon" style="background: rgba(16,185,129,0.14); color: #059669;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-danger">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block">Salidas por Ventas / Receta</span>
                        <div class="califit-kpi-value text-danger">{{ $summary['total_ventas_ops'] }}</div>
                        <small class="text-muted">Costo est.: ${{ number_format($summary['total_costo_vendido'], 0, ',', '.') }}</small>
                    </div>
                    <div class="califit-kpi-icon" style="background: rgba(220,38,38,0.12); color: #dc2626;">
                        <i class="bi bi-cart-dash"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block">Entradas y Movimientos</span>
                        <div class="califit-kpi-value text-dark">{{ $summary['total_movements'] }}</div>
                        <small class="text-muted">{{ $summary['total_entradas_ops'] }} compras · {{ $summary['total_mermas_ops'] }} mermas</small>
                    </div>
                    <div class="califit-kpi-icon" style="background: rgba(37,99,235,0.12); color: #1d4ed8;">
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 {{ $summary['audit_warnings_count'] === 0 ? 'border-success' : 'border-warning' }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block">Auditoría Matemática</span>
                        <div class="califit-kpi-value {{ $summary['audit_warnings_count'] === 0 ? 'text-success' : 'text-warning' }}">
                            {{ $summary['audit_warnings_count'] === 0 ? '100% Exacto' : $summary['audit_warnings_count'] . ' Alerta(s)' }}
                        </div>
                        <small class="text-muted">{{ $summary['audit_warnings_count'] === 0 ? 'Todas las sumas y restas cuadran' : 'Revisar filas marcadas' }}</small>
                    </div>
                    <div class="califit-kpi-icon" style="{{ $summary['audit_warnings_count'] === 0 ? 'background: rgba(16,185,129,0.14); color: #059669;' : 'background: rgba(245,158,11,0.16); color: #b45309;' }}">
                        <i class="bi {{ $summary['audit_warnings_count'] === 0 ? 'bi-shield-check' : 'bi-exclamation-triangle' }}"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ecuación contable visible --}}
    <div class="alert alert-light border rounded-4 py-2 px-3 mb-3 small d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            <i class="bi bi-calculator text-success me-1"></i>
            <strong>Fórmula Kardex:</strong>
            <span class="font-monospace">Saldo Cierre = Saldo Anterior + Entradas Compra + Devoluciones + Ajustes(+) − Vendido/Receta − Mermas − Ajustes(−)</span>
        </span>
        <span class="badge bg-light text-secondary border">Descuento automático de platos, adiciones, domicilios y ventas directas</span>
    </div>

    {{-- Pestañas Resumen vs Movimientos Cronológicos --}}
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <ul class="nav nav-pills kardex-tabs-bar m-0 no-print" id="kardexTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="kardex-resumen-tab" data-bs-toggle="tab" data-bs-target="#kardex-resumen-pane" type="button" role="tab">
                    <i class="bi bi-table me-1"></i> Resumen por Producto ({{ $rows->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="kardex-movs-tab" data-bs-toggle="tab" data-bs-target="#kardex-movs-pane" type="button" role="tab">
                    <i class="bi bi-list-check me-1"></i> Trazabilidad Cronológica ({{ $movements->count() }})
                </button>
            </li>
        </ul>

        <div class="tab-content" id="kardexTabsContent">
            {{-- Tab 1: Resumen Kardex --}}
            <div class="tab-pane fade show active" id="kardex-resumen-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 kardex-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Producto / SKU</th>
                                <th class="text-center">Unidad</th>
                                <th class="text-end" title="Stock al inicio del período / cierre del día anterior">Saldo Anterior</th>
                                <th class="text-end text-success">+ Entradas</th>
                                <th class="text-end text-secondary">+ Dev.</th>
                                <th class="text-end text-danger">− Vendido / Receta</th>
                                <th class="text-end text-warning-emphasis">− Mermas</th>
                                <th class="text-end">+/− Ajustes</th>
                                <th class="text-end bg-success-subtle text-success-emphasis">Saldo Cierre</th>
                                <th class="text-end">Actual Hoy</th>
                                <th class="text-end">Valorizado ($)</th>
                                <th class="text-center pe-3 no-print">Auditoría / Ver</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                @php
                                    $netAdjust = round($r['ajustes_pos'] - $r['ajustes_neg'], 3);
                                    $dec = ($r['unidad'] === 'UNIDAD') ? 2 : 2;
                                    $fmtQty = function ($val) {
                                        $rounded = round((float) $val, 3);
                                        return abs($rounded - round($rounded)) < 0.001
                                            ? number_format($rounded, 0, ',', '.')
                                            : rtrim(rtrim(number_format($rounded, 3, ',', '.'), '0'), ',');
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $r['nombre'] }}</div>
                                        <div class="d-flex flex-wrap gap-1 mt-0.5">
                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">{{ $r['sku'] }}</span>
                                            <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">{{ $r['categoria'] }}</span>
                                            @if(!$r['controla_stock'])
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Sin control</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border font-monospace">{{ $r['unidad'] }}</span>
                                    </td>
                                    <td class="text-end font-monospace fw-semibold text-muted">{{ $fmtQty($r['stock_inicial']) }}</td>
                                    <td class="text-end font-monospace {{ $r['entradas_compra'] > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                                        {{ $r['entradas_compra'] > 0 ? '+' . $fmtQty($r['entradas_compra']) : '0' }}
                                    </td>
                                    <td class="text-end font-monospace {{ $r['devoluciones'] > 0 ? 'text-success fw-semibold' : 'text-muted' }}">
                                        {{ $r['devoluciones'] > 0 ? '+' . $fmtQty($r['devoluciones']) : '0' }}
                                    </td>
                                    <td class="text-end font-monospace {{ $r['salidas_venta'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                        {{ $r['salidas_venta'] > 0 ? '-' . $fmtQty($r['salidas_venta']) : '0' }}
                                    </td>
                                    <td class="text-end font-monospace {{ $r['mermas'] > 0 ? 'text-warning-emphasis fw-bold' : 'text-muted' }}">
                                        {{ $r['mermas'] > 0 ? '-' . $fmtQty($r['mermas']) : '0' }}
                                    </td>
                                    <td class="text-end font-monospace {{ $netAdjust > 0 ? 'text-primary fw-bold' : ($netAdjust < 0 ? 'text-danger fw-bold' : 'text-muted') }}">
                                        {{ $netAdjust > 0 ? '+' . $fmtQty($netAdjust) : ($netAdjust < 0 ? $fmtQty($netAdjust) : '0') }}
                                    </td>
                                    <td class="text-end font-monospace fw-black bg-success-subtle text-dark">
                                        {{ $fmtQty($r['stock_cierre']) }}
                                    </td>
                                    <td class="text-end font-monospace text-dark">
                                        {{ $fmtQty($r['stock_actual']) }}
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-dark">
                                        ${{ number_format($r['valorizado_final'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-center pe-3 no-print">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            @if($r['audit_ok'])
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" title="Ecuación Kardex cuadrada contra historial">
                                                    <i class="bi bi-check2-circle"></i> Exacto
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" title="Descuadre detectado: {{ $r['audit_diff'] }}">
                                                    <i class="bi bi-exclamation-triangle"></i> {{ $r['audit_diff'] }}
                                                </span>
                                            @endif
                                            <a href="{{ route('inventory.movements', ['product_id' => $r['product_id'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']]) }}"
                                               class="btn btn-sm btn-light border rounded-pill px-2" title="Ver movimientos detallados">
                                                <i class="bi bi-clock-history text-secondary"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                        No hay productos que coincidan con los filtros seleccionados en el Kardex.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab 2: Movimientos Cronológicos --}}
            <div class="tab-pane fade" id="kardex-movs-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 kardex-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Fecha y Hora</th>
                                <th>Producto</th>
                                <th>Tipo Movimiento</th>
                                <th class="text-end">Movimiento (+ / −)</th>
                                <th class="text-end">Stock Anterior</th>
                                <th class="text-end">Nuevo Stock</th>
                                <th>Motivo / Referencia</th>
                                <th class="pe-3">Responsable</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $m)
                                @php
                                    $delta = \App\Services\Inventory\InventoryKardexService::signedDelta($m);
                                    $badgeClass = match($m->type) {
                                        'ENTRADA_COMPRA' => 'bg-success text-white',
                                        'SALIDA_VENTA' => 'bg-danger text-white',
                                        'MERMA' => 'bg-warning text-dark',
                                        'AJUSTE' => 'bg-primary text-white',
                                        'DEVOLUCION_ANULACION' => 'bg-secondary text-white',
                                        default => 'bg-dark text-white',
                                    };
                                    $typeLabel = match($m->type) {
                                        'ENTRADA_COMPRA' => 'Entrada Compra',
                                        'SALIDA_VENTA' => 'Salida Venta / Receta',
                                        'MERMA' => 'Merma / Pérdida',
                                        'AJUSTE' => 'Ajuste Conteo',
                                        'DEVOLUCION_ANULACION' => 'Dev. Anulación',
                                        default => $m->type,
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-3 text-muted font-monospace" style="font-size: 0.78rem;">
                                        {{ $m->created_at->timezone('America/Bogota')->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $m->product?->nombre ?? 'Producto Eliminado' }}</div>
                                        <small class="text-muted font-monospace">{{ $m->product?->sku ?? '' }}</small>
                                    </td>
                                    <td><span class="badge {{ $badgeClass }} rounded-pill">{{ $typeLabel }}</span></td>
                                    <td class="text-end font-monospace fw-bold {{ $delta < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $delta >= 0 ? '+' : '-' }}{{ rtrim(rtrim(number_format(abs($delta), 3, ',', '.'), '0'), ',') }}
                                        <small class="text-muted">{{ $m->product?->unidad_base ?? '' }}</small>
                                    </td>
                                    <td class="text-end font-monospace text-muted">{{ rtrim(rtrim(number_format((float)$m->previous_stock, 3, ',', '.'), '0'), ',') }}</td>
                                    <td class="text-end font-monospace fw-bold text-dark">{{ rtrim(rtrim(number_format((float)$m->new_stock, 3, ',', '.'), '0'), ',') }}</td>
                                    <td><span class="text-dark">{{ $m->reason ?: '—' }}</span></td>
                                    <td class="pe-3 text-muted">{{ $m->user?->name ?? 'Sistema' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        No se registraron movimientos en el período seleccionado ({{ $range['label'] }}).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function selectKardexPeriod(period) {
    const pInp = document.getElementById('kardexPeriodInput');
    if (pInp) pInp.value = period;

    document.getElementById('kardexRefDateCol')?.classList.toggle('d-none', !['day', 'week'].includes(period));
    document.getElementById('kardexMonthCol')?.classList.toggle('d-none', period !== 'month');
    document.getElementById('kardexFromCol')?.classList.toggle('d-none', period !== 'custom');
    document.getElementById('kardexToCol')?.classList.toggle('d-none', period !== 'custom');

    if (period !== 'custom') {
        document.getElementById('kardexFilterForm')?.submit();
    }
}
</script>
@endpush
@endsection
