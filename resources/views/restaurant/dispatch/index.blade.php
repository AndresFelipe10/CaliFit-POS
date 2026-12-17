@extends('layouts.app')

@section('title', 'Despacho y Domicilios | SaborCaliFit')

@section('content')
<style>
    .califit-dispatch-col-body {
        min-height: 460px;
        max-height: calc(100vh - 200px);
        overflow-y: auto;
    }
    @media (max-width: 991.98px) {
        .califit-dispatch-col-body {
            min-height: 110px !important;
            max-height: none !important;
        }
    }
</style>
<div class="container-fluid px-2 px-md-3 py-3">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h1 class="califit-page-title">
                <i class="bi bi-bicycle text-success"></i> Tablero de Despacho y Domicilios
            </h1>
            <p class="califit-page-subtitle">Control operativo de pedidos para llevar y entregas a domicilio.</p>
        </div>
        <div class="califit-header-actions">
            <button type="button" class="btn btn-califit btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#newDeliveryModal">
                <i class="bi bi-plus-lg"></i> Nuevo Pedido Domicilio / Para Llevar
            </button>
        </div>
    </div>

    {{-- TABLERO KANBAN EN 3 COLUMNAS --}}
    <div id="dispatchLiveRegion">
    <div class="row g-3">
        {{-- COLUMNA 1: EN COCINA / PREPARACIÓN --}}
        <div class="col-lg-4">
            <div class="card bg-light border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">
                        <i class="bi bi-fire text-danger me-1"></i> 1. En Cocina / Preparación
                    </span>
                    <span class="badge bg-danger rounded-pill">{{ $inKitchen->count() }}</span>
                </div>
                <div class="card-body p-2 vstack gap-2 califit-dispatch-col-body">
                    @forelse($inKitchen as $order)
                        @include('restaurant.dispatch._card', ['order' => $order, 'nextStatus' => 'dispatched', 'nextLabel' => 'Despachar con Repartidor ->'])
                    @empty
                        <div class="text-center text-muted py-5 small">
                            <i class="bi bi-check2-circle fs-3 text-secondary opacity-50 d-block mb-1"></i>
                            No hay pedidos en preparación.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- COLUMNA 2: EN DESPACHO / CON REPARTIDOR --}}
        <div class="col-lg-4">
            <div class="card bg-light border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">
                        <i class="bi bi-bicycle text-primary me-1"></i> 2. En Camino / Despachado
                    </span>
                    <span class="badge bg-primary rounded-pill">{{ $dispatched->count() }}</span>
                </div>
                <div class="card-body p-2 vstack gap-2 califit-dispatch-col-body">
                    @forelse($dispatched as $order)
                        @include('restaurant.dispatch._card', ['order' => $order, 'nextStatus' => 'delivered', 'nextLabel' => 'Marcar Entregado ->'])
                    @empty
                        <div class="text-center text-muted py-5 small">
                            <i class="bi bi-bicycle fs-3 text-secondary opacity-50 d-block mb-1"></i>
                            No hay pedidos en ruta actualmente.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- COLUMNA 3: ENTREGADO (PENDIENTE LIQUIDAR) --}}
        <div class="col-lg-4">
            <div class="card bg-light border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">
                        <i class="bi bi-check-all text-success me-1"></i> 3. Entregado (Por Cobrar)
                    </span>
                    <span class="badge bg-success rounded-pill">{{ $delivered->count() }}</span>
                </div>
                <div class="card-body p-2 vstack gap-2 califit-dispatch-col-body">
                    @forelse($delivered as $order)
                        @include('restaurant.dispatch._card', ['order' => $order, 'nextStatus' => null, 'nextLabel' => 'Cobrar / Liquidar'])
                    @empty
                        <div class="text-center text-muted py-5 small">
                            <i class="bi bi-wallet2 fs-3 text-secondary opacity-50 d-block mb-1"></i>
                            No hay pedidos pendientes de liquidación.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    </div>
</div>

{{-- MODAL NUEVO PEDIDO A DOMICILIO O PARA LLEVAR --}}
<div class="modal fade" id="newDeliveryModal" tabindex="-1" aria-labelledby="newDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-2.5 px-4">
                <h6 class="modal-title fw-bold mb-0" id="newDeliveryModalLabel">
                    <i class="bi bi-bicycle text-success me-1"></i> Registrar Pedido de Despacho / Domicilio
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 p-lg-4 bg-light bg-opacity-50">
                <div class="row g-3 align-items-start">
                    {{-- COLUMNA IZQUIERDA: SELECCIÓN Y CONFIGURACIÓN DE PLATOS --}}
                    <div class="col-lg-7">
                        <div class="bg-white border rounded-4 p-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="bi bi-1-circle-fill text-success me-1"></i>Elige y Personaliza Productos del Pedido
                                </span>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">Paso 1</span>
                            </div>

                            @include('restaurant.partials.product-picker', [
                                'prefix' => 'dispatch',
                                'products' => $products ?? collect(),
                                'categories' => $categories ?? collect(),
                                'onChangeFn' => 'onDispatchProductChange',
                                'placeholder' => 'Buscar plato, batido o categoría...',
                            ])

                            {{-- Tarjeta contextual de configuración cuando hay producto elegido --}}
                            <div id="dispatchSelectedConfigCard" class="mt-3 p-3 rounded-4 border border-success border-opacity-50 bg-success bg-opacity-10 d-none">
                                <div class="d-flex justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom border-success border-opacity-25">
                                    <div class="min-w-0">
                                        <span class="badge bg-success text-white mb-1" style="font-size: 0.68rem;">Configurando para Domicilio / Llevar</span>
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" id="dispatchConfigDishTitle">Producto</h6>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 shrink-0">
                                        <span class="fw-black text-success font-monospace" id="dispatchConfigDishBasePrice">$0</span>
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;" onclick="clearDispatchProductSearch()">
                                            <i class="bi bi-x-lg me-1"></i>Cambiar
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2.5 mb-2.5 align-items-end">
                                    <div class="col-12 col-sm-auto">
                                        <label class="form-label small fw-semibold text-dark mb-1 d-block">Cantidad:</label>
                                        <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden" style="height: 36px;">
                                            <button type="button" class="btn btn-light border-0 border-end rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('dispatch', -1)" aria-label="Disminuir cantidad">
                                                <i class="bi bi-dash-lg"></i>
                                            </button>
                                            <input type="number" id="dispatchProductQty" class="form-control border-0 rounded-0 text-center fw-bold no-spinners bg-white px-1" style="width: 48px; min-width: 48px; flex: 0 0 48px; height: 34px;" value="1" min="1" step="1" oninput="window.CALIFIT_STAGE_UX.syncSelectedCard('dispatch')">
                                            <button type="button" class="btn btn-light border-0 border-start rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('dispatch', 1)" aria-label="Aumentar cantidad">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Opciones seleccionables del plato (Proteína, Grano, Bebida) --}}
                                <div id="dispatchOptionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none"></div>

                                {{-- Adiciones del plato --}}
                                <div id="dispatchAdditionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-bold text-success mb-0">
                                            <i class="bi bi-plus-square-dotted me-1"></i>Adiciones para este plato:
                                        </label>
                                        <small class="text-muted" style="font-size: 0.72rem;">Ajusta cantidades con + / -</small>
                                    </div>
                                    <div class="d-flex flex-column gap-1.5" style="max-height: 210px; overflow-y: auto; overflow-x: hidden;">
                                        @foreach($adiciones as $add)
                                            <div class="d-flex justify-content-between align-items-center gap-2 bg-light bg-opacity-75 px-2.5 py-2 rounded-3 border stage-addition-row">
                                                <div style="min-width: 0; flex: 1;">
                                                    <div class="small fw-semibold text-dark lh-sm">{{ $add->nombre }}</div>
                                                    <small class="text-success fw-bold">+${{ number_format($add->precio, 0, ',', '.') }}</small>
                                                </div>
                                                <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden shrink-0" style="height: 30px;">
                                                    <button type="button" class="btn btn-light border-0 border-end rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold" style="width: 30px; height: 28px;" onclick="adjustDispatchAddQty({{ $add->id }}, -1)" aria-label="Quitar {{ $add->nombre }}">-</button>
                                                    <span class="small fw-bold text-center dispatch-add-qty" style="min-width: 28px;" id="dispatchAddQty_{{ $add->id }}" data-id="{{ $add->id }}" data-name="{{ $add->nombre }}" data-price="{{ $add->precio }}">0</span>
                                                    <button type="button" class="btn btn-light border-0 border-start rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold text-success" style="width: 30px; height: 28px;" onclick="adjustDispatchAddQty({{ $add->id }}, 1)" aria-label="Agregar {{ $add->nombre }}">+</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <button type="button" id="btnAddDispatchItem" class="btn btn-success w-100 py-2.5 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-between gap-2 px-3 mt-2 text-start lh-sm" onclick="addDispatchStagedItem()">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <i class="bi bi-plus-circle-fill shrink-0"></i>
                                        <span>Añadir "<span id="dispatchAddBtnDishName">Plato</span>" al Pedido</span>
                                    </span>
                                    <span class="badge bg-white text-success font-monospace fs-6 px-2.5 py-1 shrink-0 text-nowrap" id="dispatchAddBtnLivePrice">$0</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: DATOS DE ENTREGA + RESUMEN DE ÍTEMS --}}
                    <div class="col-lg-5">
                        <div class="bg-white border rounded-4 p-3 shadow-xs mb-3">
                            <div class="small fw-bold text-dark mb-2">
                                <i class="bi bi-person-lines-fill text-success me-1"></i>Datos del Cliente y Entrega
                            </div>
                            <div class="row g-2">
                                <div class="col-12">
                                    <div class="input-group input-group-sm mb-1">
                                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                        <input type="text" id="dispatchCustomerSearch" class="form-control" placeholder="Filtrar cliente guardado..." oninput="filterDispatchCustomerSelect(this.value)" autocomplete="off">
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <select id="dispatchCustomerSelect" class="form-select form-select-sm border-success-subtle" onchange="onDispatchCustomerSelect()">
                                            <option value="">-- Seleccionar cliente o ingresar abajo --</option>
                                            @if(isset($customers))
                                                @foreach($customers as $c)
                                                    <option value="{{ $c->id }}"
                                                            data-name="{{ $c->name }}"
                                                            data-doc="{{ $c->document ?? '' }}"
                                                            data-phone="{{ $c->phone ?? '' }}"
                                                            data-address="{{ $c->address ?? '' }}">
                                                        {{ $c->name }} {{ $c->document ? '('.$c->document.')' : '' }} {{ $c->phone ? '| Tel: '.$c->phone : '' }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                        <button type="button" class="btn btn-outline-success" onclick="openDispatchQuickCustomerModal()" title="Crear Cliente Rápido">
                                            <i class="bi bi-person-plus-fill"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label small fw-semibold mb-1">Canal:</label>
                                    <select id="dispatchOrderType" class="form-select form-select-sm" onchange="toggleAddressField()">
                                        <option value="delivery">Domicilio</option>
                                        <option value="takeout">Para Llevar / Recoger</option>
                                    </select>
                                </div>
                                <div class="col-sm-7">
                                    <label class="form-label small fw-semibold mb-1">Nombre Cliente: <span class="text-danger">*</span></label>
                                    <input type="text" id="dispatchCustName" class="form-control form-control-sm" placeholder="Ej: Andrea Gómez" required oninput="this.classList.remove('is-invalid')">
                                    <div class="invalid-feedback small">Obligatorio.</div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Teléfono / WhatsApp: <span class="text-danger">*</span></label>
                                    <input type="text" id="dispatchPhone" class="form-control form-control-sm" placeholder="Ej: 312 770 4455" required oninput="this.classList.remove('is-invalid')">
                                    <div class="invalid-feedback small">Obligatorio.</div>
                                </div>
                                <div class="col-sm-6" id="dispatchDeliveryFeeCol">
                                    <label class="form-label small fw-semibold mb-1">Flete Domicilio ($):</label>
                                    <input type="number" id="dispatchDeliveryFee" class="form-control form-control-sm" value="0" min="0" step="500" placeholder="0">
                                </div>
                                <div class="col-12" id="dispatchAddressCol">
                                    <label class="form-label small fw-semibold mb-1">Dirección de Entrega: <span class="text-danger">*</span></label>
                                    <input type="text" id="dispatchAddress" class="form-control form-control-sm" placeholder="Ej: Cra 105 # 45-20 Apto 302" oninput="this.classList.remove('is-invalid')">
                                    <div class="invalid-feedback small">Obligatoria para domicilios.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Observaciones:</label>
                                    <input type="text" id="dispatchNotes" class="form-control form-control-sm" placeholder="Ej: Pago contraentrega con $50.000">
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border rounded-4 p-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="bi bi-2-circle-fill text-success me-1"></i>Platos del Pedido
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" id="dispatchStagedCountBadge">0 ítems</span>
                            </div>
                            <div class="table-responsive border rounded-3 bg-white" style="max-height: 220px; overflow-y: auto;">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light small sticky-top">
                                        <tr>
                                            <th>Ítem</th>
                                            <th class="text-center">Cant.</th>
                                            <th>Adiciones</th>
                                            <th class="text-end">Quitar</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dispatchStagedTbody">
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3 small">Aún no has añadido platos al pedido.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span id="dispatchStageFooterStatus" class="badge bg-light text-secondary border px-2.5 py-1.5">Selecciona productos a la izquierda y pulsa + Añadir</span>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-califit btn-sm px-4 fw-bold shadow-sm" id="btnSubmitDispatch" onclick="submitDispatchOrder()">
                        <i class="bi bi-check-circle me-1"></i> Guardar y Despachar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('restaurant.partials.dish-options-helper', ['products' => $products ?? collect()])

<script>
let dispatchStagedItems = [];

function toggleAddressField() {
    const orderTypeSelect = document.getElementById('dispatchOrderType');
    const type = orderTypeSelect ? orderTypeSelect.value : 'delivery';
    const addrCol = document.getElementById('dispatchAddressCol');
    const feeCol = document.getElementById('dispatchDeliveryFeeCol');
    const feeInput = document.getElementById('dispatchDeliveryFee');
    const addrInput = document.getElementById('dispatchAddress');

    if (type === 'takeout') {
        if (addrCol) addrCol.classList.add('d-none');
        if (feeCol) feeCol.classList.add('d-none');
        if (feeInput) {
            feeInput.value = '0';
            feeInput.disabled = true;
        }
        if (addrInput) {
            addrInput.classList.remove('is-invalid');
        }
    } else {
        if (addrCol) addrCol.classList.remove('d-none');
        if (feeCol) feeCol.classList.remove('d-none');
        if (feeInput) {
            feeInput.disabled = false;
        }
    }
}

let allDispatchOptions = [];

document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('dispatchProductSelect');
    if (sel) {
        allDispatchOptions = Array.from(sel.querySelectorAll('option')).map(opt => ({
            value: opt.value,
            text: opt.textContent.trim(),
            name: opt.dataset.name || opt.textContent.split(' - ')[0].trim(),
            price: opt.dataset.price || '0',
            isDish: opt.dataset.isDish || '0'
        }));
    }

    const orderTypeSelect = document.getElementById('dispatchOrderType');
    if (orderTypeSelect) {
        orderTypeSelect.addEventListener('change', toggleAddressField);
    }

    const modalEl = document.getElementById('newDeliveryModal');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', () => {
            toggleAddressField();
        });
    }

    toggleAddressField();
});

function filterDispatchProducts() {
    if (window.CALIFIT_PICKER) window.CALIFIT_PICKER.filter('dispatch');
}

function clearDispatchProductSearch() {
    if (window.CALIFIT_PICKER) {
        window.CALIFIT_PICKER.clear('dispatch');
        return;
    }
    const sel = document.getElementById('dispatchProductSelect');
    if (sel) {
        sel.value = '';
        onDispatchProductChange(false);
    }
}

function onDispatchProductChange(syncInput = true) {
    const sel = document.getElementById('dispatchProductSelect');
    const opt = sel.options[sel.selectedIndex];
    const isDish = opt ? opt.dataset.isDish === '1' : false;
    const sec = document.getElementById('dispatchAdditionsSection');

    if (syncInput && opt && opt.value) {
        const searchInput = document.getElementById('dispatchProductSearch');
        if (searchInput) {
            searchInput.value = opt.dataset.name || opt.text.split(' - ')[0].trim();
        }
    }

    if (isDish) {
        sec.classList.remove('d-none');
    } else {
        sec.classList.add('d-none');
        document.querySelectorAll('.dispatch-add-qty').forEach(el => el.textContent = '0');
    }

    if (typeof window.renderDishOptionGroupsUI === 'function') {
        window.renderDishOptionGroupsUI('dispatchOptionsSection', opt ? opt.value : '', 'dispatch');
    }
    if (window.CALIFIT_STAGE_UX) {
        window.CALIFIT_STAGE_UX.syncSelectedCard('dispatch');
    }
}

function adjustDispatchAddQty(id, delta) {
    const el = document.getElementById(`dispatchAddQty_${id}`);
    if (!el) return;
    let qty = parseInt(el.textContent) || 0;
    qty = Math.max(0, qty + delta);
    el.textContent = qty;
    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncSelectedCard('dispatch');
}

function onDispatchCustomerSelect() {
    const sel = document.getElementById('dispatchCustomerSelect');
    if (!sel || !sel.value) return;
    const opt = sel.options[sel.selectedIndex];
    if (opt) {
        const name = opt.getAttribute('data-name') || '';
        const phone = opt.getAttribute('data-phone') || '';
        const address = opt.getAttribute('data-address') || '';

        const nameInput = document.getElementById('dispatchCustName');
        const phoneInput = document.getElementById('dispatchPhone');
        const addrInput = document.getElementById('dispatchAddress');

        if (name && nameInput) {
            nameInput.value = name;
            nameInput.classList.remove('is-invalid');
        }
        if (phone && phoneInput) {
            phoneInput.value = phone;
            phoneInput.classList.remove('is-invalid');
        }
        if (address && addrInput) {
            addrInput.value = address;
            addrInput.classList.remove('is-invalid');
        }
    }
}

function addDispatchStagedItem() {
    const sel = document.getElementById('dispatchProductSelect');
    const pid = parseInt(sel.value);
    if (!pid) {
        califitNotify('Por favor selecciona un producto o plato para agregar al pedido.', 'warning', 'Plato Requerido');
        return;
    }

    const optRes = typeof window.collectDishOptionGroupsSelection === 'function'
        ? window.collectDishOptionGroupsSelection('dispatchOptionsSection')
        : { ok: true, optionIds: [], labels: [] };
    if (!optRes.ok) return;

    const opt = sel.options[sel.selectedIndex];
    const name = opt.text.split(' - ')[0];
    const qty = parseFloat(document.getElementById('dispatchProductQty').value) || 1;

    const adds = [];
    document.querySelectorAll('.dispatch-add-qty').forEach(el => {
        const q = parseInt(el.textContent) || 0;
        if (q > 0) {
            adds.push({
                addition_id: parseInt(el.dataset.id),
                name: el.dataset.name,
                quantity: q
            });
        }
    });

    dispatchStagedItems.push({
        product_id: pid,
        name: name,
        quantity: qty,
        notes: optRes.skipNote || null,
        additions: adds,
        options: optRes.optionIds,
        optionLabels: optRes.labels
    });

    clearDispatchProductSearch();
    document.getElementById('dispatchProductQty').value = 1;
    document.querySelectorAll('.dispatch-add-qty').forEach(el => el.textContent = '0');
    document.getElementById('dispatchAdditionsSection').classList.add('d-none');
    if (typeof window.clearDishOptionGroupsUI === 'function') {
        window.clearDishOptionGroupsUI('dispatchOptionsSection');
    }

    renderDispatchStagedTable();
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function renderDispatchStagedTable() {
    const tbody = document.getElementById('dispatchStagedTbody');
    const countBadge = document.getElementById('dispatchStagedCountBadge');
    tbody.innerHTML = '';

    if (countBadge) {
        countBadge.textContent = `${dispatchStagedItems.length} ítem(s)`;
    }

    if (dispatchStagedItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3 small">Aún no has añadido platos al pedido.</td></tr>';
        if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('dispatch', 0);
        return;
    }

    dispatchStagedItems.forEach((item, index) => {
        const tr = document.createElement('tr');
        const addsStr = item.additions.map(a => `+ ${escapeHtml(a.name)} (x${escapeHtml(a.quantity)})`).join(', ') || '-';
        const optsStr = item.optionLabels && item.optionLabels.length > 0
            ? '<div class="d-flex flex-wrap gap-1 mt-1">' + item.optionLabels.map(o => `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">${escapeHtml(o)}</span>`).join('') + '</div>'
            : '';
        tr.innerHTML = `
            <td class="fw-semibold">${escapeHtml(item.name)}${optsStr}</td>
            <td class="text-center fw-bold">${escapeHtml(item.quantity)}</td>
            <td class="small text-muted">${addsStr}</td>
            <td class="text-end">
                <button type="button" class="btn btn-link text-danger p-0" onclick="removeDispatchStagedItem(${index})"><i class="bi bi-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('dispatch', dispatchStagedItems.length);
}

function removeDispatchStagedItem(index) {
    dispatchStagedItems.splice(index, 1);
    renderDispatchStagedTable();
}

async function submitDispatchOrder() {
    if (window.CALIFIT_STAGE_UX && !window.CALIFIT_STAGE_UX.guardBeforeSubmit('dispatch', 'btnAddDispatchItem', 'el pedido')) {
        return;
    }
    const custNameInput = document.getElementById('dispatchCustName');
    const phoneInput = document.getElementById('dispatchPhone');
    const addressInput = document.getElementById('dispatchAddress');

    const custName = custNameInput.value.trim();
    const phone = phoneInput.value.trim();
    const orderType = document.getElementById('dispatchOrderType').value;
    const address = addressInput.value.trim();
    const fee = orderType === 'takeout' ? 0 : (parseFloat(document.getElementById('dispatchDeliveryFee').value) || 0);
    const notes = document.getElementById('dispatchNotes').value.trim();

    let hasError = false;
    if (!custName) {
        custNameInput.classList.add('is-invalid');
        hasError = true;
    }
    if (!phone) {
        phoneInput.classList.add('is-invalid');
        hasError = true;
    }
    if (orderType === 'delivery' && !address) {
        addressInput.classList.add('is-invalid');
        hasError = true;
    }

    if (hasError) {
        califitNotify('Por favor completa los campos requeridos marcados en rojo.', 'warning', 'Datos Obligatorios');
        return;
    }

    if (dispatchStagedItems.length === 0) {
        califitNotify('Debes incluir al menos un producto o plato en el pedido para despachar.', 'warning', 'Pedido Vacío');
        return;
    }

    const payload = {
        order_type: orderType,
        customer_name: custName,
        phone: phone,
        address: address || null,
        delivery_fee: fee,
        notes: notes || null,
        items: dispatchStagedItems.map(i => ({
            product_id: i.product_id,
            quantity: i.quantity,
            notes: i.notes || null,
            additions: i.additions.map(a => ({
                addition_id: a.addition_id,
                quantity: a.quantity
            })),
            options: i.options || []
        }))
    };

    const btn = document.getElementById('btnSubmitDispatch');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creando...';

    try {
        const res = await fetch("{{ route('restaurant.dispatch.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            window.open(data.print_url || `/prints/orders/${data.order_id}/kitchen`, '_blank', 'width=450,height=680');
            location.reload();
        } else {
            califitNotify('Error: ' + (data.message || JSON.stringify(data.errors || data)), 'danger', 'Error al Guardar');
        }
    } catch (e) {
        console.error(e);
        califitNotify('Error en la comunicación con el servidor.', 'danger', 'Error de Red');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Guardar y Despachar';
    }
}

async function advanceOrderStatus(orderId, newStatus, btn) {
    if (btn) {
        if (btn.disabled) return;
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Procesando...';
    }

    try {
        const res = await fetch(`/restaurant/orders/${orderId}/status`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ status: newStatus })
        });

        const data = await res.json();
        if (res.ok && data.success) {
            location.reload();
        } else {
            califitNotify('Error al actualizar estado: ' + (data.message || ''), 'danger', 'Error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = btn.dataset.originalHtml;
            }
        }
    } catch (e) {
        console.error(e);
        califitNotify('Error al comunicar cambio de estado con el servidor.', 'danger', 'Error de Red');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalHtml;
        }
    }
}
window.updateOrderStatus = advanceOrderStatus;

function filterDispatchCustomerSelect(query) {
    const sel = document.getElementById('dispatchCustomerSelect');
    if (!sel) return;
    const q = (query || '').toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    let firstMatched = -1;
    for (let i = 0; i < sel.options.length; i++) {
        const opt = sel.options[i];
        const text = (opt.text || '').toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
        const doc = (opt.dataset.doc || '').toLowerCase();
        const phone = (opt.dataset.phone || '').toLowerCase();
        const matches = text.includes(q) || doc.includes(q) || phone.includes(q);
        opt.style.display = matches ? '' : 'none';
        if (matches && firstMatched === -1 && q !== '') {
            firstMatched = i;
        }
    }
    if (firstMatched !== -1) {
        sel.selectedIndex = firstMatched;
        onDispatchCustomerSelect();
    }
}

function openDispatchQuickCustomerModal() {
    const form = document.getElementById('dispatchQuickCustomerForm');
    if (form) form.reset();
    const modal = new bootstrap.Modal(document.getElementById('dispatchQuickCustomerModal'));
    modal.show();
}

async function submitDispatchQuickCustomer(e) {
    e.preventDefault();
    const name = document.getElementById('dispatchQuickCustName').value.trim();
    const doc = document.getElementById('dispatchQuickCustDoc').value.trim();
    const phone = document.getElementById('dispatchQuickCustPhone').value.trim();
    const address = document.getElementById('dispatchQuickCustAddress').value.trim();

    if (!name) {
        califitNotify('El nombre es obligatorio.', 'warning', 'Validación');
        return;
    }

    const btn = document.getElementById('btnSubmitDispatchQuickCustomer');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    try {
        const res = await fetch("{{ route('customers.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                name: name,
                document: doc || null,
                document_number: doc || null,
                phone: phone || null,
                address: address || null
            })
        });

        const data = await res.json();
        if (res.ok && data.success && data.customer) {
            const newCust = data.customer;
            const sel = document.getElementById('dispatchCustomerSelect');
            if (sel) {
                const optText = `${newCust.name} (${newCust.document_number || newCust.document || 'S/D'}) | Tel: ${newCust.phone || 'S/T'}`;
                const newOpt = new Option(optText, newCust.id, true, true);
                newOpt.dataset.name = newCust.name;
                newOpt.dataset.doc = newCust.document_number || newCust.document || '';
                newOpt.dataset.phone = newCust.phone || '';
                newOpt.dataset.address = newCust.address || '';
                sel.add(newOpt);
                sel.value = newCust.id;
                onDispatchCustomerSelect();
            }

            const modalEl = document.getElementById('dispatchQuickCustomerModal');
            const bsModal = bootstrap.Modal.getInstance(modalEl);
            if (bsModal) bsModal.hide();

            setTimeout(() => {
                if (document.querySelector('#newDeliveryModal.show')) {
                    document.body.classList.add('modal-open');
                }
            }, 300);

            califitNotify(`Cliente '${newCust.name}' registrado exitosamente.`, 'success', 'Cliente Registrado');
        } else {
            const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Error al registrar cliente');
            califitNotify(errMsg, 'danger', 'Error');
        }
    } catch (err) {
        console.error(err);
        califitNotify('Error de conexión al registrar cliente.', 'danger', 'Error de Red');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Guardar y Asignar';
    }
}

async function printDispatchTicket(orderId, fallbackUrl) {
    try {
        const res = await fetch('/print-jobs/enqueue', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
            },
            body: JSON.stringify({ tipo: 'despacho', id: orderId })
        });
        const data = await res.json();
        if (data.success) {
            califitNotify('Tirilla de despacho enviada a la impresora térmica POS', 'success', 'Impresora 80mm');
        } else {
            window.open(fallbackUrl, '_blank', 'width=450,height=680');
        }
    } catch (err) {
        window.open(fallbackUrl, '_blank', 'width=450,height=680');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.califitStartLiveSectionRefresh === 'function') {
        window.califitStartLiveSectionRefresh('dispatchLiveRegion', { intervalMs: 4000 });
    }
});
</script>

{{-- Modal Rápido de Cliente para Despachos --}}
<div class="modal fade" id="dispatchQuickCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form id="dispatchQuickCustomerForm" onsubmit="submitDispatchQuickCustomer(event)" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header py-2 px-3 text-white" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bi bi-person-plus text-success me-1"></i>Nuevo Cliente Rápido
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 bg-white">
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Nombre: <span class="text-danger">*</span></label>
                    <input type="text" id="dispatchQuickCustName" class="form-control form-control-sm" required placeholder="Nombre completo">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Cédula / Documento:</label>
                    <input type="text" id="dispatchQuickCustDoc" class="form-control form-control-sm" placeholder="Ej. 1144...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Teléfono:</label>
                    <input type="tel" id="dispatchQuickCustPhone" class="form-control form-control-sm" placeholder="Ej. 312...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Dirección:</label>
                    <input type="text" id="dispatchQuickCustAddress" class="form-control form-control-sm" placeholder="Ej. Cra 105 # 45-20">
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm px-3 fw-bold" style="background-color: #10B981; border-color: #10B981;" id="btnSubmitDispatchQuickCustomer">
                    Guardar y Asignar
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
