@extends('layouts.app')

@section('title', 'Reporte de Ventas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1">Reporte de Ventas</h3>
        <p class="text-muted small mb-0">Desempeño comercial y análisis de transacciones en <strong>SABORCALIFIT | BOCHALEMA</strong>.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.sales.export', request()->all()) }}" class="btn btn-outline-success rounded-pill px-4 fw-semibold shadow-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Exportar a CSV
        </a>
    </div>
</div>

{{-- Pestañas de Reportes --}}
<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link rounded-pill px-4 {{ request()->routeIs('reports.index') ? 'active' : '' }}" href="{{ route('reports.index') }}">
            <i class="bi bi-grid me-1"></i> Centro
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link rounded-pill px-4 {{ request()->routeIs('reports.sales*') ? 'active' : '' }}" href="{{ route('reports.sales') }}">
            <i class="bi bi-graph-up-arrow me-1"></i> Ventas
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link rounded-pill px-4 {{ request()->routeIs('reports.inventory*') ? 'active' : '' }}" href="{{ route('reports.inventory') }}">
            <i class="bi bi-boxes me-1"></i> Valoración Inventario
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link rounded-pill px-4 {{ request()->routeIs('reports.top-products*') ? 'active' : '' }}" href="{{ route('reports.top-products') }}">
            <i class="bi bi-trophy me-1"></i> Top Productos
        </a>
    </li>
</ul>

{{-- Tarjetas KPI --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-custom p-3 bg-white h-100 border-0 shadow-sm border-start border-4 border-success">
            <span class="text-muted small fw-semibold text-uppercase">Ingresos Totales</span>
            <h3 class="fw-bold mb-0 mt-1 text-success">${{ number_format($total_revenue, 0, ',', '.') }}</h3>
            <small class="text-muted">{{ $sales_count }} {{ $sales_count === 1 ? 'venta' : 'ventas' }} en el período</small>
            @if(($total_delivery_fees ?? 0) > 0 || ($total_packaging_fees ?? 0) > 0)
                <div class="mt-1.5 pt-1 border-top d-flex flex-wrap gap-2" style="font-size: 0.72rem;">
                    @if(($total_delivery_fees ?? 0) > 0)
                        <span class="text-warning-emphasis fw-semibold">Domicilios: ${{ number_format($total_delivery_fees, 0, ',', '.') }}</span>
                    @endif
                    @if(($total_packaging_fees ?? 0) > 0)
                        <span class="text-info-emphasis fw-semibold">Desechables: ${{ number_format($total_packaging_fees, 0, ',', '.') }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-custom p-3 bg-white h-100 border-0 shadow-sm border-start border-4 border-primary">
            <span class="text-muted small fw-semibold text-uppercase">Ticket Promedio</span>
            <h3 class="fw-bold mb-0 mt-1 text-primary">${{ number_format($average_ticket, 0, ',', '.') }}</h3>
            <small class="text-muted">Monto promedio por factura</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-custom p-3 bg-white h-100 border-0 shadow-sm border-start border-4 border-secondary">
            <span class="text-muted small fw-semibold text-uppercase">Descuentos Otorgados</span>
            <h3 class="fw-bold mb-0 mt-1 text-dark">${{ number_format($total_discounts, 0, ',', '.') }}</h3>
            <small class="text-muted">Total rebajas aplicadas</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-custom p-3 bg-white h-100 border-0 shadow-sm border-start border-4 border-info">
            <span class="text-muted small fw-semibold text-uppercase">Transacciones</span>
            <h3 class="fw-bold mb-0 mt-1 text-info">{{ $sales_count }}</h3>
            <small class="text-muted">Ventas completadas</small>
        </div>
    </div>
</div>

{{-- Filtros --}}
<div class="card card-custom p-3 bg-white mb-4 border-0 shadow-sm">
    <form method="GET" action="{{ route('reports.sales') }}" class="row g-2 align-items-center">
        <div class="col-md-3">
            <label for="date_from" class="form-label small text-muted mb-1">Desde</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $date_from ?? $start_date }}">
        </div>
        <div class="col-md-3">
            <label for="date_to" class="form-label small text-muted mb-1">Hasta</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $date_to ?? $end_date }}">
        </div>
        <div class="col-md-2">
            <label for="payment_method" class="form-label small text-muted mb-1">Método</label>
            <select id="payment_method" name="payment_method" class="form-select">
                <option value="">Todos</option>
                <option value="cash" {{ ($selected_payment_method ?? '') === 'cash' ? 'selected' : '' }}>Efectivo</option>
                <option value="transfer" {{ ($selected_payment_method ?? '') === 'transfer' ? 'selected' : '' }}>Transferencia</option>
                <option value="card" {{ ($selected_payment_method ?? '') === 'card' ? 'selected' : '' }}>Tarjeta</option>
                <option value="other" {{ ($selected_payment_method ?? '') === 'other' ? 'selected' : '' }}>Otro</option>
                <option value="mixed" {{ ($selected_payment_method ?? '') === 'mixed' ? 'selected' : '' }}>Mixto</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="customer_id" class="form-label small text-muted mb-1">Cliente</label>
            <select id="customer_id" name="customer_id" class="form-select">
                <option value="">Todos</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (string)($selected_customer_id ?? '') === (string)$c->id ? 'selected' : '' }}>
                        {{ $c->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2 pt-4">
            <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 fw-semibold">
                <i class="bi bi-funnel me-1"></i> Filtrar
            </button>
            @if(request()->has('date_from') || request()->has('start_date') || request()->has('payment_method') || request()->has('customer_id'))
                <a href="{{ route('reports.sales') }}" class="btn btn-light rounded-pill text-secondary" title="Limpiar"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>
</div>

@include('components.bulk-select-bar', [
    'action' => route('sales.bulk-destroy'),
    'method' => 'POST',
    'scopeId' => 'bulkSales',
    'entityName' => 'venta(s)',
    'actionLabel' => 'Anular seleccionadas',
    'confirmTitle' => 'Anular ventas seleccionadas',
    'confirmHint' => 'Las ventas marcadas serán anuladas y su stock consumido será restaurado automáticamente. Desmarca cualquiera que NO quieras anular:',
])

{{-- Tabla de Ventas --}}
<div class="card card-custom p-0 bg-white border-0 shadow-sm overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" style="width: 38px;">
                        <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkSales" title="Seleccionar visibles">
                    </th>
                    <th>Factura</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Vendedor / Cajero</th>
                    <th class="text-center">Método</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">Descuento</th>
                    <th class="text-end">Domicilio</th>
                    <th class="text-end">Desechables</th>
                    <th class="text-end">Total</th>
                    <th class="text-end pe-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkSales" value="{{ $sale->id }}" data-bulk-label="{{ $sale->invoice_number }} - ${{ number_format($sale->total, 0, ',', '.') }}">
                        </td>
                        <td class="fw-bold">
                            <a href="{{ route('sales.show', $sale) }}" class="text-decoration-none fw-semibold" style="color: #10B981;" title="Ver detalle de {{ $sale->invoice_number }}">
                                {{ $sale->invoice_number }}
                            </a>
                        </td>
                        <td class="text-muted small">
                            {{ ($sale->sale_date ?? $sale->created_at)?->format('d/m/Y H:i') }}
                        </td>
                        <td>
                            @if($sale->customer)
                                <span class="fw-semibold text-dark">{{ $sale->customer->name }}</span>
                            @elseif(!empty($sale->customer_name))
                                <span class="fw-semibold text-dark">{{ $sale->customer_name }}</span>
                            @else
                                <span class="text-muted fst-italic">Consumidor Final</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $sale->user ? $sale->user->name : ($sale->waiter_name ?: 'N/A') }}</td>
                        <td class="text-center">
                            @php
                                $methods = ['cash' => 'Efectivo', 'transfer' => 'Transf.', 'card' => 'Tarjeta', 'other' => 'Otro', 'mixed' => 'Mixto'];
                            @endphp
                            <span class="badge bg-light text-dark border">
                                {{ $methods[$sale->payment_method] ?? $sale->payment_method }}
                            </span>
                        </td>
                        <td class="text-end text-muted">${{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                        <td class="text-end text-muted">
                            @if($sale->discount > 0)
                                {{ number_format($sale->discount_percentage, 1) }}% (${{ number_format($sale->discount, 0, ',', '.') }})
                            @else
                                $0
                            @endif
                        </td>
                        <td class="text-end text-muted">
                            @if(($sale->delivery_fee ?? 0) > 0)
                                <span class="text-warning-emphasis fw-semibold">${{ number_format($sale->delivery_fee, 0, ',', '.') }}</span>
                            @else
                                $0
                            @endif
                        </td>
                        <td class="text-end text-muted">
                            @if(($sale->packaging_fee ?? 0) > 0)
                                <span class="text-info-emphasis fw-semibold">${{ number_format($sale->packaging_fee, 0, ',', '.') }}</span>
                            @else
                                $0
                            @endif
                        </td>
                        <td class="text-end fw-bold text-dark">${{ number_format($sale->total, 0, ',', '.') }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('sales.show', $sale) }}" 
                               class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center" 
                               title="Ver detalle del comprobante / factura {{ $sale->invoice_number }}">
                                <i class="bi bi-eye me-1.5" style="margin-right: 6px;"></i>
                                <span>Ver</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-5 text-muted">
                            <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            No se encontraron ventas para el período o filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sales instanceof \Illuminate\Pagination\LengthAwarePaginator && $sales->hasPages())
        <div class="p-3 border-top d-flex justify-content-center">
            {{ $sales->links() }}
        </div>
    @endif
</div>
@endsection
