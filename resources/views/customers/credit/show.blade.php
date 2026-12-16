@extends('layouts.app')

@section('title', 'Estado de Cuenta: ' . $customer->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <a href="{{ route('credit.index') }}" class="text-decoration-none text-muted small fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Volver a Cartera General
        </a>
        <h1 class="califit-page-title mt-1">
            <i class="bi bi-wallet2 text-success"></i> Estado de Cartera: {{ $customer->name }}
        </h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-person me-1"></i> Ficha Completa
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
            <h5 class="fw-bold text-dark mb-1">{{ $customer->name }}</h5>
            <div class="text-muted small font-monospace mb-2">{{ $customer->document ?: 'Sin documento' }}</div>
            <div class="small text-muted mb-3">
                <i class="bi bi-telephone me-1"></i> {{ $customer->phone ?: 'Sin teléfono' }}
            </div>

            <hr>

            @php
                $pendingBalance = $balance ?? $totalPending ?? 0;
            @endphp
            <div class="p-3 rounded-4 {{ $pendingBalance > 0 ? 'bg-danger bg-opacity-10 border border-danger border-opacity-25' : 'bg-success bg-opacity-10 border border-success border-opacity-25' }}">
                <span class="small fw-bold text-uppercase {{ $pendingBalance > 0 ? 'text-danger' : 'text-success' }}">Saldo Total Pendiente</span>
                <h2 class="fw-bold mb-0 mt-1 {{ $pendingBalance > 0 ? 'text-danger' : 'text-success' }}">
                    ${{ number_format($pendingBalance, 0, ',', '.') }}
                </h2>
            </div>

            @if($pendingBalance > 0)
                <button type="button" class="btn btn-success w-100 rounded-pill mt-3 fw-bold" onclick="openShowBulkPay(true)">
                    <i class="bi bi-cash-stack me-1"></i> Cobrar Todas (${{ number_format($pendingBalance, 0, ',', '.') }})
                </button>
                <button type="button" id="btnShowSelectedPay" class="btn btn-outline-success w-100 rounded-pill mt-2 fw-bold d-none" onclick="openShowBulkPay(false)">
                    <i class="bi bi-wallet2 me-1"></i> Cobrar Seleccionadas (<span id="showSelectedTotalLabel">$0</span>)
                </button>
            @endif
        </div>
    </div>

    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold text-dark mb-0">Facturas a Crédito del Cliente</h6>
                @if(session('credit_receipt_url'))
                    <a href="{{ session('credit_receipt_url') }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                        <i class="bi bi-printer me-1"></i> Imprimir / Compartir Comprobante
                    </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th class="ps-3" style="width: 36px;">
                                <input type="checkbox" class="form-check-input" id="showCreditMasterCheck" title="Seleccionar pendientes">
                            </th>
                            <th>Factura</th>
                            <th>Emisión</th>
                            <th>Vencimiento</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Abonado</th>
                            <th class="text-end">Saldo</th>
                            <th class="text-center">Estado / Recibo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($creditSales ?? $sales ?? []) as $sale)
                            <tr>
                                <td class="ps-3">
                                    @if(!$sale->isCancelled() && $sale->credit_status === 'pending' && $sale->credit_pending_amount > 0)
                                        <input type="checkbox" class="form-check-input show-credit-check" value="{{ $sale->id }}" data-pending="{{ (float)$sale->credit_pending_amount }}" data-invoice="{{ $sale->invoice_number }}">
                                    @endif
                                </td>
                                <td class="font-monospace fw-bold text-dark">{{ $sale->invoice_number }}</td>
                                <td><small class="text-muted">{{ $sale->created_at->format('d/m/Y') }}</small></td>
                                <td>
                                    @if($sale->credit_due_date)
                                        <span class="badge {{ \Carbon\Carbon::parse($sale->credit_due_date)->isPast() && $sale->credit_status === 'pending' ? 'bg-danger text-white' : 'bg-light text-dark border' }}">
                                            {{ \Carbon\Carbon::parse($sale->credit_due_date)->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">${{ number_format($sale->total, 0, ',', '.') }}</td>
                                <td class="text-end text-success">${{ number_format($sale->credit_paid_amount, 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-danger">
                                    @if($sale->isCancelled() || $sale->credit_status === 'cancelled')
                                        <span class="text-muted text-decoration-line-through">$0</span>
                                    @else
                                        ${{ number_format($sale->credit_pending_amount, 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($sale->isCancelled() || $sale->credit_status === 'cancelled')
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill">
                                            <i class="bi bi-x-circle me-1"></i>Anulada
                                        </span>
                                    @elseif($sale->credit_status === 'paid')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill">
                                            <i class="bi bi-check-circle me-1"></i>Saldada
                                        </span>
                                    @else
                                        <span class="badge bg-warning bg-opacity-25 text-dark border border-warning rounded-pill">
                                            <i class="bi bi-clock me-1"></i>Pendiente
                                        </span>
                                    @endif
                                    @if($sale->creditPayments && $sale->creditPayments->isNotEmpty())
                                        <div class="mt-1">
                                            <a href="{{ route('credit.receipt', ['payment_ids' => $sale->creditPayments->pluck('id')->implode(',')]) }}" target="_blank" class="small text-success text-decoration-none">
                                                <i class="bi bi-receipt"></i> Comprobante
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted small">No tiene facturas a crédito registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Cobro Rápido Cliente (Total, Parcial y Pagos Mixtos) --}}
<div class="modal fade" id="showBulkPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('credit.bulk-pay') }}" id="formShowBulkPay" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div id="showBulkIdsContainer"></div>
            <div id="showBulkHiddenInputs"></div>
            <div class="modal-header bg-dark text-white rounded-top-4 px-4 py-3">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-wallet2 text-success me-2"></i>Registrar Cobro - {{ $customer->name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="small text-muted mb-3">Facturas: <strong id="showBulkInvoicesText" class="text-dark font-monospace"></strong></div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold small mb-0">Monto a Pagar (Total o Abono Parcial)</label>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill py-0 px-2.5 fw-semibold" onclick="document.getElementById('showBulkAmountInput').value = window.CalifitPayUI.fmtInput(currentShowBulkTotal); window.CalifitPayUI.setTotal('creditShowBulk', currentShowBulkTotal, true);">
                            Pagar Todo
                        </button>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light fw-bold text-success">$</span>
                        <input type="text" inputmode="numeric" name="amount" id="showBulkAmountInput" class="form-control form-control-lg fw-bold text-success font-monospace cop-currency-input" required>
                    </div>
                </div>

                <div class="border-top pt-2.5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <label class="form-label fw-bold text-dark small mb-0">
                            <i class="bi bi-wallet2 text-success me-1"></i>Métodos de Pago *
                        </label>
                        <div class="d-flex gap-1.5 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.75rem;" onclick="window.CalifitPayUI.splitHalf('creditShowBulk')">
                                <i class="bi bi-columns-gap me-1"></i>50/50
                            </button>
                            <button type="button" id="btnAddShowBulkLine" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.75rem;" onclick="window.CalifitPayUI.addLine('creditShowBulk')">
                                <i class="bi bi-plus-circle me-1"></i>Agregar método
                            </button>
                        </div>
                    </div>

                    <div id="showBulkLinesContainer" class="vstack gap-1.5 mb-2"></div>

                    <div class="py-1.5 px-2.5 bg-light rounded-3 border small mb-2 d-flex justify-content-between align-items-center">
                        <span class="text-muted">Cubierto: <strong id="showBulkCovered" class="text-dark font-monospace">$0</strong></span>
                        <div id="showBulkDiff"><span class="fw-bold text-success font-monospace">$0 (Exacto)</span></div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1.5 pt-1.5 border-top mb-2">
                        <span class="small text-muted fw-semibold me-1" style="font-size: 0.73rem;"><i class="bi bi-lightning-charge text-warning me-1"></i>Efectivo:</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('creditShowBulk', 'exact')">Exacto</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('creditShowBulk', 10000)">$10.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('creditShowBulk', 20000)">$20.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('creditShowBulk', 50000)">$50.000</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 fw-semibold" style="font-size: 0.73rem;" onclick="window.CalifitPayUI.setCashQuick('creditShowBulk', 100000)">$100.000</button>
                    </div>

                    <div id="showBulkChangeBox" class="py-2 px-3 rounded-3 border"></div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Confirmar Cobro</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentShowBulkTotal = 0;

document.addEventListener('DOMContentLoaded', function () {
    if (window.CalifitPayUI) {
        window.CalifitPayUI.registerMixedForm({
            key: 'creditShowBulk',
            formId: 'formShowBulkPay',
            containerId: 'showBulkLinesContainer',
            hiddenContainerId: 'showBulkHiddenInputs',
            amountInputId: 'showBulkAmountInput',
            coveredId: 'showBulkCovered',
            diffId: 'showBulkDiff',
            changeBoxId: 'showBulkChangeBox',
            addBtnId: 'btnAddShowBulkLine'
        });
    }
});

function refreshShowCreditSelection() {
    const all = Array.from(document.querySelectorAll('.show-credit-check'));
    const checked = all.filter(c => c.checked);
    const total = checked.reduce((acc, c) => acc + (parseFloat(c.getAttribute('data-pending') || '0') || 0), 0);
    const btn = document.getElementById('btnShowSelectedPay');
    const lbl = document.getElementById('showSelectedTotalLabel');
    if (lbl) lbl.textContent = '$' + new Intl.NumberFormat('es-CO').format(Math.round(total));
    if (btn) btn.classList.toggle('d-none', checked.length === 0);
    const master = document.getElementById('showCreditMasterCheck');
    if (master) master.checked = all.length > 0 && checked.length === all.length;
}
document.getElementById('showCreditMasterCheck')?.addEventListener('change', function () {
    document.querySelectorAll('.show-credit-check').forEach(c => { c.checked = this.checked; });
    refreshShowCreditSelection();
});
document.addEventListener('change', function (e) {
    if (e.target.classList.contains('show-credit-check')) refreshShowCreditSelection();
});
function openShowBulkPay(selectAll) {
    if (selectAll) {
        document.querySelectorAll('.show-credit-check').forEach(c => { c.checked = true; });
        refreshShowCreditSelection();
    }
    const checked = Array.from(document.querySelectorAll('.show-credit-check:checked'));
    if (!checked.length) return;
    currentShowBulkTotal = Math.round(checked.reduce((acc, c) => acc + (parseFloat(c.getAttribute('data-pending') || '0') || 0), 0));
    const box = document.getElementById('showBulkIdsContainer');
    box.innerHTML = '';
    checked.forEach(c => {
        const i = document.createElement('input');
        i.type = 'hidden';
        i.name = 'sale_ids[]';
        i.value = c.value;
        box.appendChild(i);
    });
    document.getElementById('showBulkInvoicesText').textContent = checked.map(c => c.getAttribute('data-invoice')).join(', ');
    if (window.CalifitPayUI) {
        window.CalifitPayUI.reset('creditShowBulk', currentShowBulkTotal, 'cash');
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('showBulkPayModal')).show();
}
</script>
@endsection
