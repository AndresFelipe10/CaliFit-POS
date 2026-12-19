@extends('layouts.app')

@section('title', 'Ficha y Cartera: ' . $customer->name)

@section('content')
<style>
.back-nav-btn:hover {
    border-color: #10B981 !important;
    transform: translateX(-2px);
    box-shadow: 0 .125rem .25rem rgba(16, 185, 129, 0.15) !important;
}
.customer-kpi-card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 1rem 1.1rem;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .04);
}
.customer-kpi-card.kpi-debt {
    background: #fef2f2;
    border-color: #fecaca;
}
.customer-kpi-text {
    min-width: 0;
    flex: 1 1 auto;
}
.customer-kpi-label {
    display: block;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #64748b;
    margin-bottom: .2rem;
}
.customer-kpi-val {
    font-size: clamp(1.15rem, 1.45vw, 1.45rem);
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: .2rem;
    word-break: break-word;
}
.customer-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.2rem;
}
.customer-tabs-bar {
    display: flex;
    flex-wrap: wrap;
    gap: .45rem;
    padding: .75rem 1rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.customer-tabs-bar .nav-link {
    border-radius: 999px;
    padding: .45rem .9rem;
    font-size: .84rem;
    font-weight: 600;
    color: #475569;
    background: #fff;
    border: 1px solid #e2e8f0;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    white-space: nowrap;
}
.customer-tabs-bar .nav-link:hover {
    border-color: #cbd5e1;
    color: #0f172a;
}
.customer-tabs-bar .nav-link.active {
    background: #0f172a !important;
    color: #fff !important;
    border-color: #0f172a !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .12);
}
.customer-tabs-bar .nav-link.active i {
    color: #fff !important;
}
</style>

<div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-3 mb-2">
            <a href="{{ route('customers.index') }}" class="btn btn-white border rounded-pill px-3 py-2 fw-semibold text-dark shadow-sm d-inline-flex align-items-center gap-2 back-nav-btn" style="transition: all 0.2s ease;">
                <i class="bi bi-arrow-left-circle-fill text-success fs-5"></i>
                <span>Volver al Directorio de Clientes</span>
            </a>
        </div>
        <h3 class="fw-bold mb-0 text-dark">
            Ficha del Cliente y Cartera
        </h3>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($customer->credit_balance > 0)
            <a href="{{ route('customers.credit', $customer) }}" class="btn btn-success rounded-pill px-3 fw-bold">
                <i class="bi bi-check2-square me-1"></i> Cobro Múltiple
            </a>
        @endif
        <a href="{{ route('credit.index') }}" class="btn btn-outline-dark rounded-pill px-3">
            <i class="bi bi-wallet2 me-1"></i> Ver Cartera General
        </a>
        <form action="{{ route('customers.toggle-status', $customer) }}" method="POST" class="d-inline">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-repeat me-1"></i> {{ $customer->is_active ? 'Desactivar' : 'Activar' }}
            </button>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    {{-- Tarjeta de Perfil --}}
    <div class="col-12 col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 h-100">
            <div class="text-center mb-3">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold mb-2" style="width: 68px; height: 68px; background-color: #10B981; font-size: 1.65rem;">
                    {{ strtoupper(substr($customer->name, 0, 2)) }}
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $customer->name }}</h5>
                <span class="badge bg-light text-secondary border font-monospace">{{ $customer->document ?: 'Sin documento' }}</span>
                <div class="mt-2">
                    @if ($customer->is_active)
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill small">Activo</span>
                    @else
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill small">Inactivo</span>
                    @endif
                </div>
            </div>

            <hr class="my-3">

            <div class="d-flex flex-column gap-2 small">
                <div>
                    <span class="text-muted d-block">Teléfono / WhatsApp:</span>
                    <strong class="text-dark">{{ $customer->phone ?: 'No registrado' }}</strong>
                </div>
                <div>
                    <span class="text-muted d-block">Correo Electrónico:</span>
                    <strong class="text-dark text-break">{{ $customer->email ?: 'No registrado' }}</strong>
                </div>
                <div>
                    <span class="text-muted d-block">Dirección de Despacho:</span>
                    <strong class="text-dark text-break">{{ $customer->address ?: 'No registrada' }}</strong>
                </div>
                <div>
                    <span class="text-muted d-block">Fecha de Registro:</span>
                    <strong class="text-dark">{{ $customer->created_at ? $customer->created_at->format('d/m/Y H:i') : '—' }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Resumen de Consumo y Cartera --}}
    <div class="col-12 col-lg-8 col-xl-9">
        <div class="row g-3 mb-4">
            {{-- Cartera Pendiente --}}
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="customer-kpi-card {{ $customer->credit_balance > 0 ? 'kpi-debt' : '' }}">
                    <div class="customer-kpi-text">
                        <span class="customer-kpi-label">Saldo en Cartera</span>
                        <div class="customer-kpi-val {{ $customer->credit_balance > 0 ? 'text-danger' : 'text-success' }}">
                            ${{ number_format($customer->credit_balance, 0, ',', '.') }}
                        </div>
                        <small class="text-muted d-block">{{ $customer->pending_credit_sales_count }} factura(s) pendiente(s)</small>
                    </div>
                    <div class="customer-kpi-icon" style="{{ $customer->credit_balance > 0 ? 'background: #dc2626; color: #fff;' : 'background: rgba(16,185,129,0.14); color: #059669;' }}">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>

            {{-- Facturas Totales --}}
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="customer-kpi-card">
                    <div class="customer-kpi-text">
                        <span class="customer-kpi-label">Total Facturas</span>
                        <div class="customer-kpi-val text-dark">{{ $customer->sales->count() }}</div>
                        <small class="text-muted d-block">Historial global</small>
                    </div>
                    <div class="customer-kpi-icon" style="background: rgba(37, 99, 235, 0.12); color: #1d4ed8;">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>

            {{-- Volumen Comprado --}}
            <div class="col-12 col-sm-12 col-xl-4">
                <div class="customer-kpi-card">
                    <div class="customer-kpi-text">
                        <span class="customer-kpi-label">Volumen Total</span>
                        <div class="customer-kpi-val text-success">
                            ${{ number_format($customer->sales->where('status', 'completed')->sum('total'), 0, ',', '.') }}
                        </div>
                        <small class="text-muted d-block">Facturación acumulada</small>
                    </div>
                    <div class="customer-kpi-icon" style="background: rgba(16, 185, 129, 0.14); color: #059669;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pestañas de Historial y Cartera --}}
        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
            <ul class="nav nav-pills customer-tabs-bar m-0" id="customerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="credit-tab" data-bs-toggle="tab" data-bs-target="#credit-pane" type="button" role="tab">
                        <i class="bi bi-clock-history text-danger"></i>
                        <span>Cuentas por Cobrar / Fiados</span>
                        @if($customer->pending_credit_sales_count > 0)
                            <span class="badge bg-danger rounded-pill ms-1">{{ $customer->pending_credit_sales_count }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-pane" type="button" role="tab">
                        <i class="bi bi-receipt text-primary"></i>
                        <span>Historial General de Ventas</span>
                        <span class="badge bg-light text-secondary border rounded-pill ms-1">{{ $customer->sales->count() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-pane" type="button" role="tab">
                        <i class="bi bi-cash-coin text-success"></i>
                        <span>Abonos y Recaudos Recibidos</span>
                    </button>
                </li>
            </ul>

            <div class="card-body p-0">
                <div class="tab-content" id="customerTabsContent">
                    {{-- Pestaña 1: Facturas a Crédito / Fiadas --}}
                    <div class="tab-pane fade show active p-3 p-md-4" id="credit-pane" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">Facturas Otorgadas a Crédito</h6>
                                <small class="text-muted">Gestiona abonos individuales o liquida varias facturas en un solo recaudo.</small>
                            </div>
                            @if($customer->credit_balance > 0)
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('customers.credit', $customer) }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">
                                        <i class="bi bi-check2-square me-1"></i> Elegir Facturas / Cobrar Todo
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold" onclick="openPaymentModal({{ $customer->creditSales->where('credit_status', 'pending')->first()->id ?? 'null' }}, {{ $customer->creditSales->where('credit_status', 'pending')->first()->credit_pending_amount ?? $customer->credit_balance }}, '{{ $customer->creditSales->where('credit_status', 'pending')->first()->invoice_number ?? 'VARIAS' }}')">
                                        <i class="bi bi-cash me-1"></i> Abonar / Liquidar Deuda
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase text-muted">
                                        <th class="ps-2">Factura</th>
                                        <th>Fecha Emisión</th>
                                        <th>Vencimiento</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Abonado</th>
                                        <th class="text-end">Saldo Pendiente</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-end pe-2">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer->creditSales as $cSale)
                                        <tr>
                                            <td class="ps-2">
                                                <span class="font-monospace fw-bold text-dark">{{ $cSale->invoice_number }}</span>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $cSale->created_at->format('d/m/Y H:i') }}</small>
                                            </td>
                                            <td>
                                                @if($cSale->credit_due_date)
                                                    <span class="badge {{ \Carbon\Carbon::parse($cSale->credit_due_date)->isPast() && $cSale->credit_status === 'pending' ? 'bg-danger text-white' : 'bg-light text-dark border' }}">
                                                        {{ \Carbon\Carbon::parse($cSale->credit_due_date)->format('d/m/Y') }}
                                                    </span>
                                                @else
                                                    <span class="text-muted small">Sin plazo</span>
                                                @endif
                                            </td>
                                            <td class="text-end fw-bold">
                                                ${{ number_format($cSale->total, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end text-success">
                                                ${{ number_format($cSale->credit_paid_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end fw-bold {{ $cSale->credit_pending_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                                @if($cSale->isCancelled() || $cSale->credit_status === 'cancelled')
                                                    <span class="text-muted text-decoration-line-through">$0</span>
                                                @else
                                                    ${{ number_format($cSale->credit_pending_amount, 0, ',', '.') }}
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($cSale->isCancelled() || $cSale->credit_status === 'cancelled')
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-2 py-1">
                                                        <i class="bi bi-x-circle me-1"></i>Anulada
                                                    </span>
                                                @elseif($cSale->credit_status === 'paid')
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1">
                                                        <i class="bi bi-check-circle me-1"></i>Saldada
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning bg-opacity-25 text-dark border border-warning rounded-pill px-2 py-1">
                                                        <i class="bi bi-clock me-1"></i>Pendiente
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-2">
                                                <div class="d-flex justify-content-end gap-1">
                                                    @if(! $cSale->isCancelled() && $cSale->credit_status !== 'cancelled' && $cSale->credit_pending_amount > 0)
                                                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold" 
                                                                onclick="openPaymentModal({{ $cSale->id }}, {{ $cSale->credit_pending_amount }}, '{{ $cSale->invoice_number }}')">
                                                            <i class="bi bi-wallet2 me-1"></i> Abonar
                                                        </button>
                                                    @endif
                                                    <a href="{{ route('prints.sales.receipt', $cSale) }}" target="_blank" class="btn btn-sm btn-light border rounded-pill px-2" title="Imprimir Tirilla 80mm">
                                                        <i class="bi bi-printer text-secondary"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted small">
                                                Este cliente no tiene facturas otorgadas a crédito.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Pestaña 2: Historial General de Ventas --}}
                    <div class="tab-pane fade p-3" id="sales-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase text-muted">
                                        <th class="ps-2">Factura</th>
                                        <th>Fecha</th>
                                        <th>Canal</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-center">Tipo</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-end pe-2">Tirilla</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($customer->sales as $sale)
                                        <tr>
                                            <td class="ps-2">
                                                <span class="font-monospace fw-bold text-dark">{{ $sale->invoice_number }}</span>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $sale->created_at->format('d/m/Y H:i') }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border small">{{ strtoupper($sale->order_type ?? 'DIRECT') }}</span>
                                            </td>
                                            <td class="text-end">
                                                <span class="fw-bold text-dark">${{ number_format($sale->total, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="text-center">
                                                @if($sale->is_credit)
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 small">Crédito</span>
                                                @else
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 small">Contado</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($sale->status === 'completed')
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 small">Completada</span>
                                                @elseif ($sale->status === 'cancelled')
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 small">Anulada</span>
                                                @else
                                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 small">{{ $sale->status }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-2">
                                                <a href="{{ route('prints.sales.receipt', $sale) }}" target="_blank" class="btn btn-sm btn-light border rounded-pill px-3" title="Ver tirilla 80mm">
                                                    <i class="bi bi-printer text-secondary"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted small">
                                                El cliente no tiene compras registradas en el sistema.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Pestaña 3: Historial de Abonos Recibidos --}}
                    <div class="tab-pane fade p-3" id="payments-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase text-muted">
                                        <th class="ps-2">ID Pago</th>
                                        <th>Fecha y Hora</th>
                                        <th>Factura Asociada</th>
                                        <th>Método</th>
                                        <th>Recibido Por</th>
                                        <th class="text-end pe-2">Monto Abonado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer->creditPayments as $cp)
                                        <tr>
                                            <td class="ps-2 font-monospace fw-bold">#{{ $cp->id }}</td>
                                            <td>{{ $cp->paid_at ? $cp->paid_at->format('d/m/Y H:i:s') : '—' }}</td>
                                            <td>
                                                <span class="font-monospace text-dark">{{ $cp->sale->invoice_number ?? 'Venta #' . $cp->sale_id }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    {{ match($cp->method) {
                                                        'cash' => 'Efectivo',
                                                        'transfer' => 'Transferencia / Nequi',
                                                        'card' => 'Tarjeta',
                                                        default => ucfirst($cp->method)
                                                    } }}
                                                    {{ $cp->reference ? "({$cp->reference})" : '' }}
                                                </span>
                                            </td>
                                            <td>{{ $cp->user->name ?? 'Cajero' }}</td>
                                            <td class="text-end pe-2 fw-bold text-success fs-6">
                                                +${{ number_format($cp->amount, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted small">
                                                No se han registrado abonos de cartera para este cliente.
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
    </div>
</div>

{{-- MODAL PARA REGISTRAR ABONO / LIQUIDAR DEUDA --}}
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('credit.pay') }}" method="POST" id="formCreditPayment" class="modal-content rounded-4 border-0 shadow-lg">
            @csrf
            <input type="hidden" name="sale_id" id="modal_sale_id" value="">
            <div id="customerShowCreditHiddenInputs"></div>

            <div class="modal-header border-bottom px-4 py-3 bg-dark text-white rounded-top-4">
                <h5 class="modal-title fw-bold mb-0" id="paymentModalLabel">
                    <i class="bi bi-wallet2 text-success me-2"></i>Registrar Abono a Cartera
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 py-3 bg-white">
                <div class="p-3 bg-light rounded-4 mb-3 border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Cliente:</span>
                        <strong class="text-dark">{{ $customer->name }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Factura Fiada:</span>
                        <span class="font-monospace fw-bold text-dark" id="modal_invoice_display">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">Saldo Pendiente:</span>
                        <span class="fw-bold text-danger fs-6 font-monospace" id="modal_pending_display">$0</span>
                    </div>
                </div>

                {{-- Monto a Abonar --}}
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0">Monto del Abono ($) *</label>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill py-0 px-2.5 fw-semibold" id="btnPayFull">
                            Pagar Todo
                        </button>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light fw-bold text-success">$</span>
                        <input type="text" inputmode="numeric" name="amount" id="modal_amount" class="form-control form-control-lg fw-bold text-success font-monospace cop-currency-input" required>
                    </div>
                </div>

                {{-- Métodos de Pago Múltiples (mismo flujo unificado que Cobros POS) --}}
                <div class="border-top pt-2.5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <label class="form-label fw-bold text-dark small mb-0">
                            <i class="bi bi-wallet2 text-success me-1"></i>Métodos de Pago *
                        </label>
                        <div class="d-flex gap-1.5 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.75rem;" onclick="window.CalifitPayUI.splitHalf('customerShowCredit')">
                                <i class="bi bi-columns-gap me-1"></i>50/50
                            </button>
                            <button type="button" id="btnAddCustomerShowCreditLine" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.75rem;" onclick="window.CalifitPayUI.addLine('customerShowCredit')">
                                <i class="bi bi-plus-circle me-1"></i>Agregar método
                            </button>
                        </div>
                    </div>

                    <div id="customerShowCreditLinesContainer" class="vstack gap-1.5 mb-2"></div>

                    <div class="py-1.5 px-2.5 bg-light rounded-3 border small mb-2 d-flex justify-content-between align-items-center">
                        <span class="text-muted">Cubierto: <strong id="customerShowCreditCovered" class="text-dark font-monospace">$0</strong></span>
                        <div id="customerShowCreditDiff"><span class="fw-bold text-success font-monospace">$0 (Exacto)</span></div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1.5 pt-1.5 border-top mb-2">
                        <span class="small text-muted fw-semibold me-1" style="font-size: 0.73rem;"><i class="bi bi-lightning-charge text-warning me-1"></i>Efectivo:</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('customerShowCredit', 'exact')">Exacto</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('customerShowCredit', 10000)">$10.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('customerShowCredit', 20000)">$20.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('customerShowCredit', 50000)">$50.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('customerShowCredit', 100000)">$100.000</button>
                    </div>

                    <div id="customerShowCreditChangeBox" class="py-2 px-3 rounded-3 border mb-2"></div>
                </div>

                <div class="alert alert-info py-2 px-3 rounded-3 small mb-0 mt-2 d-flex align-items-center">
                    <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                    <div>
                        Este recaudo ingresará de inmediato al <strong>Cuadre de Caja de hoy</strong> discriminado por cada método elegido.
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top px-4 py-3 bg-light">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold" style="background-color: #10B981; border-color: #10B981;">
                    <i class="bi bi-check-lg me-1"></i> Confirmar Recaudo
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentPendingAmount = 0;

document.addEventListener('DOMContentLoaded', function () {
    if (window.CalifitPayUI) {
        window.CalifitPayUI.registerMixedForm({
            key: 'customerShowCredit',
            formId: 'formCreditPayment',
            containerId: 'customerShowCreditLinesContainer',
            hiddenContainerId: 'customerShowCreditHiddenInputs',
            amountInputId: 'modal_amount',
            coveredId: 'customerShowCreditCovered',
            diffId: 'customerShowCreditDiff',
            changeBoxId: 'customerShowCreditChangeBox',
            addBtnId: 'btnAddCustomerShowCreditLine'
        });
    }
});

function openPaymentModal(saleId, pendingAmount, invoiceNumber) {
    currentPendingAmount = Math.round(parseFloat(pendingAmount) || 0);
    document.getElementById('modal_sale_id').value = saleId;
    document.getElementById('modal_invoice_display').innerText = invoiceNumber;
    document.getElementById('modal_pending_display').innerText = '$' + new Intl.NumberFormat('es-CO').format(currentPendingAmount);

    if (window.CalifitPayUI) {
        window.CalifitPayUI.reset('customerShowCredit', currentPendingAmount, 'cash');
    }

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('paymentModal'));
    modal.show();
}

document.getElementById('btnPayFull').addEventListener('click', function () {
    const amountInput = document.getElementById('modal_amount');
    if (window.CalifitPayUI) {
        amountInput.value = window.CalifitPayUI.fmtInput(currentPendingAmount);
        window.CalifitPayUI.setTotal('customerShowCredit', currentPendingAmount, true);
    }
});
</script>
@endsection
