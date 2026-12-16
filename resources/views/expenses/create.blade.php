@extends('layouts.app')

@section('title', 'Registrar Gasto o Factura')

@section('content')
<div class="container-fluid px-4 py-3" style="max-width: 900px;">
    {{-- Navegación / Breadcrumb --}}
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Volver a Gastos
        </a>
        <span class="text-muted">/</span>
        <span class="text-dark small fw-semibold">Nuevo Gasto o Factura</span>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="fw-bold mb-0">Registrar Nuevo Gasto / Factura de Compra</h5>
            <small class="text-muted">Registra egresos de operación o facturas de proveedores para <strong>SaborCaliFit</strong>.</small>
        </div>
        <div class="card-body p-4">
            {{-- Recordatorio contable --}}
            <div class="alert alert-light border border-secondary-subtle d-flex align-items-center gap-2 py-2 px-3 mb-4 rounded-3 small">
                <i class="bi bi-info-circle text-primary fs-5"></i>
                <span><strong>Aviso:</strong> Si el gasto corresponde a compra de mercancía, este registro es exclusivamente financiero. El ingreso físico de existencias se realiza mediante una entrada en el módulo de <strong>Inventario</strong>.</span>
            </div>

            @if($errors->any())
                <div class="alert alert-danger rounded-3 mb-4">
                    <ul class="mb-0 small ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    {{-- Proveedor --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Proveedor (Opcional)</label>
                        <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="">Sin proveedor / Gasto general</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" @selected(old('supplier_id') == $sup->id)>{{ $sup->name }} @if($sup->nit)({{ $sup->nit }})@endif</option>
                            @endforeach
                        </select>
                        @error('supplier_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- N° de Factura / Cuenta --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">N° de Factura / Referencia (Opcional)</label>
                        <input type="text" name="invoice_number" class="form-control @error('invoice_number') is-invalid @enderror" placeholder="Ej. FAC-10492 o REF-5544" value="{{ old('invoice_number') }}" maxlength="50">
                        @error('invoice_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Categoría --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Categoría <span class="text-danger">*</span></label>
                        <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Selecciona categoría...</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->value }}" @selected(old('category') === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Monto --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Monto Total ($ COP) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="text" inputmode="numeric" name="amount" class="form-control currency-input @error('amount') is-invalid @enderror" placeholder="0" value="{{ old('amount') ? number_format((float)old('amount'), 0, ',', '.') : '' }}" required>
                        </div>
                        @error('amount')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Fecha de Emisión --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Fecha de Emisión <span class="text-danger">*</span></label>
                        <input type="date" name="issue_date" id="issue_date" class="form-control @error('issue_date') is-invalid @enderror" value="{{ old('issue_date', date('Y-m-d')) }}" required>
                        @error('issue_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Fecha de Vencimiento --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Fecha de Vencimiento (Opcional)</label>
                        <input type="date" name="due_date" id="due_date" class="form-control @error('due_date') is-invalid @enderror" value="{{ old('due_date') }}">
                        <small class="text-muted">Si se deja vacío, la factura no computará fecha límite de vencimiento.</small>
                        @error('due_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Descripción / Notas --}}
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Descripción o Concepto (Opcional)</label>
                        <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="Ej. Pago de arriendo local comercial mes en curso..." value="{{ old('description') }}" maxlength="255">
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Estado de Pago --}}
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Estado de Pago <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4 p-2 bg-light rounded-3 border">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status_pending" value="pending" @checked(old('status', 'pending') === 'pending') onchange="togglePaymentFields()">
                                <label class="form-check-label fw-semibold" for="status_pending">
                                    <i class="bi bi-clock text-warning me-1"></i> Pendiente / Por Pagar
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status_paid" value="paid" @checked(old('status') === 'paid') onchange="togglePaymentFields()">
                                <label class="form-check-label fw-semibold" for="status_paid">
                                    <i class="bi bi-check-circle text-success me-1"></i> Ya Pagada / Liquidada
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Campos condicionales de pago --}}
                    <div id="paymentFields" class="col-12 p-3 bg-light rounded-3 border @if(old('status', 'pending') !== 'paid') d-none @endif">
                        <h6 class="fw-bold small text-uppercase text-secondary mb-3">Detalle del Pago Realizado</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Fecha en que se pagó <span class="text-danger">*</span></label>
                                <input type="date" name="paid_at" id="paid_at" class="form-control @error('paid_at') is-invalid @enderror" value="{{ old('paid_at', date('Y-m-d')) }}">
                                @error('paid_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Método de Pago <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                                    <option value="">Selecciona método de pago...</option>
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm->value }}" @selected(old('payment_method') === $pm->value)>{{ $pm->label() }}</option>
                                    @endforeach
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Ingreso opcional directo a Inventario con conversión de unidades (K1/K2) --}}
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="fw-bold small text-dark mb-2">
                                <i class="bi bi-boxes text-success me-1"></i> Sumar insumo al Inventario automáticamente (Opcional)
                            </div>
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <label class="form-label small text-muted mb-1">Insumo / Producto con stock</label>
                                    <select name="inventory_product_id" id="exp_inv_prod" class="form-select form-select-sm @error('inventory_product_id') is-invalid @enderror" onchange="syncExpenseUnitSelector('exp_inv_prod', 'exp_purchase_unit')">
                                        <option value="">Solo gasto financiero (no sumar inventario)</option>
                                        @foreach(($inventoryProducts ?? []) as $ip)
                                            <option value="{{ $ip->id }}" data-base="{{ $ip->unidad_base }}" data-unidad="{{ $ip->unidad ?? \App\Support\CatalogClassification::unitFromLegacy($ip->unidad_base) }}" @selected(old('inventory_product_id') == $ip->id)>
                                                {{ $ip->nombre }} ({{ $ip->unidad_base }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted mb-1">Cantidad comprada</label>
                                    <input type="text" inputmode="decimal" name="purchase_quantity" class="form-control form-control-sm font-monospace cop-qty-input @error('purchase_quantity') is-invalid @enderror" placeholder="Ej. 5 ó 5.000" value="{{ old('purchase_quantity') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">Unidad de compra</label>
                                    <select name="purchase_unit" id="exp_purchase_unit" class="form-select form-select-sm @error('purchase_unit') is-invalid @enderror">
                                        <option value="kilo" @selected(old('purchase_unit') === 'kilo')>Kilos (kg &rarr; 1000 g)</option>
                                        <option value="libra" @selected(old('purchase_unit') === 'libra')>Libras (lb &rarr; 500 g)</option>
                                        <option value="gramo" @selected(old('purchase_unit') === 'gramo')>Gramos (g)</option>
                                        <option value="litro" @selected(old('purchase_unit') === 'litro')>Litros (l &rarr; 1000 ml)</option>
                                        <option value="mililitro" @selected(old('purchase_unit') === 'mililitro')>Mililitros (ml)</option>
                                        <option value="unidad" @selected(old('purchase_unit', 'unidad') === 'unidad')>Unidades (und)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Comprobante Adjunto --}}
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Comprobante o Factura Adjunta (Opcional)</label>
                        <input type="file" name="attachment" class="form-control @error('attachment') is-invalid @enderror" accept=".pdf,.png,.jpg,.jpeg">
                        <small class="text-muted">Formatos admitidos: PDF, JPG, PNG (Máximo 3 MB). Se almacena de forma privada y segura.</small>
                        @error('attachment')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('expenses.index') }}" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i> Guardar Registro
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePaymentFields() {
    var isPaid = document.getElementById('status_paid').checked;
    var fields = document.getElementById('paymentFields');
    var paidAt = document.getElementById('paid_at');
    var paymentMethod = document.getElementById('payment_method');

    if (isPaid) {
        fields.classList.remove('d-none');
        paidAt.setAttribute('required', 'required');
        paymentMethod.setAttribute('required', 'required');
    } else {
        fields.classList.add('d-none');
        paidAt.removeAttribute('required');
        paymentMethod.removeAttribute('required');
    }
}

const EXPENSE_UNITS = {
    GRAMO: [
        { value: 'gramo', label: 'Gramos (g)' },
        { value: 'libra', label: 'Libras (1 lb = 500 g)' },
        { value: 'kilo', label: 'Kilos (1 kg = 1.000 g)' },
    ],
    MILILITRO: [
        { value: 'mililitro', label: 'Mililitros (ml)' },
        { value: 'litro', label: 'Litros (1 lt = 1.000 ml)' },
    ],
    UNIDAD: [
        { value: 'unidad', label: 'Unidades (und)' },
    ],
};

function syncExpenseUnitSelector(prodId, unitId) {
    const prodSel = document.getElementById(prodId);
    const unitSel = document.getElementById(unitId);
    if (!prodSel || !unitSel) return;
    const opt = prodSel.options[prodSel.selectedIndex];
    const hasProd = Boolean(opt && opt.value);
    const baseUnit = hasProd ? (opt.dataset.base || 'UNIDAD').toUpperCase() : null;
    const prodUnidad = hasProd ? (opt.dataset.unidad || '').toLowerCase() : '';
    const opts = !baseUnit
        ? [...EXPENSE_UNITS.UNIDAD, ...EXPENSE_UNITS.GRAMO, ...EXPENSE_UNITS.MILILITRO]
        : (EXPENSE_UNITS[baseUnit] || EXPENSE_UNITS.UNIDAD);
    const prev = unitSel.value;
    unitSel.innerHTML = opts.map(o => `<option value="${o.value}">${o.label}</option>`).join('');
    if (baseUnit === 'GRAMO') {
        unitSel.value = prodUnidad === 'kg' ? 'kilo' : (opts.some(o => o.value === prev) ? prev : 'gramo');
    } else if (baseUnit === 'MILILITRO') {
        unitSel.value = prodUnidad === 'l' ? 'litro' : (opts.some(o => o.value === prev) ? prev : 'mililitro');
    } else if (baseUnit === 'UNIDAD') {
        unitSel.value = 'unidad';
    } else if (opts.some(o => o.value === prev)) {
        unitSel.value = prev;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    syncExpenseUnitSelector('exp_inv_prod', 'exp_purchase_unit');
});
</script>
@endsection
