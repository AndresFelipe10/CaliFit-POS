@extends('layouts.app')

@section('title', 'Adiciones y Extras Reutilizables')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
        <h1 class="califit-page-title">
            <i class="bi bi-plus-square-fill text-success"></i> Adiciones y Extras Reutilizables
        </h1>
        <p class="califit-page-subtitle">
            Gestión de porciones adicionales con precio de venta al público y descuento opcional de insumos.
        </p>
    </div>
    <div class="califit-header-actions">
        <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-journal-text text-success"></i> Ver Recetas de Platos
        </a>
        <a href="{{ route('additions.create') }}" class="btn btn-califit rounded-pill px-3 shadow-sm">
            <i class="bi bi-plus-circle-fill"></i> Nueva Adición
        </a>
    </div>
</div>

<div class="alert alert-light border rounded-4 py-2 px-3 mb-3 small d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill text-success fs-5"></i>
    <span><strong>¿Cómo funcionan las adiciones?</strong> Son ítems opcionales con precio que se suman a un producto (ej. <em>"Extra queso +$2.000"</em>) y pueden o no descontar insumos del inventario al venderse.</span>
</div>

<!-- Barra de Búsqueda y Filtros -->
<div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
    <form method="GET" action="{{ route('additions.index') }}" class="row g-2 align-items-center" data-sticky-filter="additions">
        <div class="col-12 col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text"
                       name="search"
                       class="form-control border-start-0 ps-0"
                       placeholder="Buscar adición por nombre, insumo o plato autorizado..."
                       value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select name="status" class="form-select">
                <option value="">Todos los estados</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Activas</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactivas</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button type="submit" class="btn text-white rounded-pill flex-grow-1 fw-semibold" style="background-color: #10B981;">
                <i class="bi bi-search me-1"></i> Buscar
            </button>
            @if (request()->hasAny(['search', 'status']))
                <a href="{{ route('additions.index', ['clear_filters' => 1]) }}" class="btn btn-light rounded-pill text-secondary" title="Limpiar búsqueda" data-clear-sticky-filters="additions">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Banner Informativo --}}
<div class="card border-0 shadow-sm rounded-4 bg-white p-3 mb-4 border-start border-4 border-emerald" style="border-left-color: #10B981 !important;">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success fs-4">
            <i class="bi bi-patch-check"></i>
        </div>
        <div>
            <h6 class="fw-bold mb-1 text-dark">Adiciones con Precio y Consumo de Stock Propio</h6>
            <p class="text-muted small mb-0">
                Cada adición suma su valor al pedido del cliente y descuenta automáticamente del inventario los gramos o mililitros de insumo configurados, mostrándose únicamente en los platos autorizados de la carta.
            </p>
        </div>
    </div>
</div>

@push('bulk_extra_bulkAdditions')
    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBulkAssignAdditions" onclick="prepareAdditionsBulkModal('bulkAssignSummary')">
        <i class="bi bi-diagram-3 me-1"></i>Asignar a Platos
    </button>
    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBulkEditAdditions" onclick="prepareAdditionsBulkModal('bulkEditSummary')">
        <i class="bi bi-pencil-square me-1"></i>Editar seleccionadas
    </button>
@endpush

@include('components.bulk-select-bar', [
    'action' => route('additions.bulk-destroy'),
    'method' => 'POST',
    'scopeId' => 'bulkAdditions',
    'entityName' => 'adición(es)',
    'actionLabel' => 'Eliminar seleccionadas',
    'confirmTitle' => 'Eliminar / desactivar adiciones seleccionadas',
    'allItems' => $allBulkAdditions ?? null,
])

<!-- Tabla de Adiciones -->
<div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                    <th class="ps-3" style="width: 38px;">
                        <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkAdditions" title="Seleccionar visibles">
                    </th>
                    <th>Adición / Extra</th>
                    <th>Precio Venta</th>
                    <th>Insumos que Consume</th>
                    <th>Platos Autorizados</th>
                    <th>Estado</th>
                    <th class="text-end pe-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($additions as $addition)
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkAdditions" value="{{ $addition->id }}" data-bulk-label="{{ $addition->nombre }} (${{ number_format($addition->precio, 0, ',', '.') }})">
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $addition->nombre }}</div>
                            <small class="text-muted">ID: #{{ $addition->id }}</small>
                        </td>
                        <td>
                            <span class="fw-bold text-success fs-6">${{ number_format($addition->precio, 0, ',', '.') }}</span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @forelse ($addition->items as $item)
                                    @php
                                        $ingUnit = strtolower($item->ingredient->unidad_base ?? 'gramo');
                                        $unitSuffix = $ingUnit === 'mililitro' ? 'ml' : ($ingUnit === 'unidad' ? 'und' : 'g');
                                    @endphp
                                    <span class="badge bg-light text-secondary border font-monospace small">
                                        {{ $item->ingredient->nombre ?? 'Insumo' }}: {{ (float)$item->cantidad }}{{ $unitSuffix }}
                                    </span>
                                @empty
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 small">Sin insumos configurados</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1" style="max-width: 280px;">
                                @forelse ($addition->products as $dish)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 small">
                                        {{ $dish->nombre }}
                                    </span>
                                @empty
                                    <span class="text-muted small">Disponible para todos los platos</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <form action="{{ route('additions.toggle-status', $addition) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm p-0 border-0" title="Click para alternar estado">
                                    @if ($addition->activo)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                            <i class="bi bi-check-circle-fill me-1"></i> Activa
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill">
                                            <i class="bi bi-x-circle-fill me-1"></i> Inactiva
                                        </span>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('additions.edit', $addition) }}" class="btn btn-sm btn-light border rounded-pill px-3 text-nowrap" title="Editar adición">
                                    <i class="bi bi-pencil-square text-secondary me-1"></i> Editar
                                </a>
                                <form action="{{ route('additions.destroy', $addition) }}" method="POST" class="d-inline"
                                      data-confirm="¿Eliminar o desactivar la adición '{{ $addition->nombre }}'? Si ya tiene ventas históricas se desactivará automáticamente."
                                      data-confirm-title="¿Eliminar Adición?"
                                      data-confirm-btn="Sí, Eliminar"
                                      data-confirm-btn-class="btn-danger"
                                      data-confirm-icon="bi-trash">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Eliminar / Desactivar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-plus-square fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            No hay adiciones registradas con los filtros actuales.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($additions->hasPages())
        <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small text-muted">Mostrando {{ $additions->firstItem() }} - {{ $additions->lastItem() }} de {{ $additions->total() }} adiciones</span>
            {{ $additions->links() }}
        </div>
    @endif
</div>

{{-- Modal Asignar Adiciones Seleccionadas a Platos --}}
<div class="modal fade" id="modalBulkAssignAdditions" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('additions.bulk-assign') }}" class="modal-content border-0 shadow-lg rounded-4" data-bulk-inject-form="bulkAdditions" data-bulk-preserve="1">
            @csrf
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-diagram-3-fill text-success me-2"></i>Asignar Adiciones Seleccionadas a Platos
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border rounded-3 py-2 px-3 small mb-3">
                    <strong>Adiciones seleccionadas:</strong> <span id="bulkAssignSummary" class="text-success fw-semibold">0</span>
                    <div class="text-muted" style="font-size: 0.72rem;">Tu selección se mantendrá activa después de asignar por si deseas editar o eliminar luego.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Modo de asignación:</label>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="assign_mode" id="assignModeAll" value="all" checked onchange="toggleBulkAssignDishList('assignSpecificDishesBox', false)">
                            <label class="form-check-label small fw-semibold" for="assignModeAll">
                                Todos los platos de la carta (aplica general)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="assign_mode" id="assignModeSpecific" value="specific" onchange="toggleBulkAssignDishList('assignSpecificDishesBox', true)">
                            <label class="form-check-label small fw-semibold" for="assignModeSpecific">
                                Elegir platos específicos (uno por uno)
                            </label>
                        </div>
                    </div>
                </div>

                <div id="assignSpecificDishesBox" class="border rounded-4 p-3 bg-light bg-opacity-50 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <input type="text" class="form-control form-control-sm" style="max-width: 260px;" placeholder="Filtrar platos..." oninput="filterBulkAssignDishes('assignSpecificDishesBox', this.value)">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light border" onclick="toggleAllBulkDishes('assignSpecificDishesBox', true)">Marcar todos</button>
                            <button type="button" class="btn btn-light border" onclick="toggleAllBulkDishes('assignSpecificDishesBox', false)">Desmarcar</button>
                        </div>
                    </div>
                    <div class="row g-2" style="max-height: 220px; overflow-y: auto;">
                        @foreach($dishes as $dish)
                            <div class="col-md-6 bulk-dish-option" data-dish-name="{{ mb_strtolower($dish->nombre . ' ' . $dish->sku) }}">
                                <label class="form-check p-2 border rounded-3 bg-white d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                    <input class="form-check-input ms-0 mt-0 bulk-dish-chk" type="checkbox" name="dish_ids[]" value="{{ $dish->id }}">
                                    <span class="small fw-semibold text-dark text-truncate">{{ $dish->nombre }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold" style="background-color: #10B981;">
                    <i class="bi bi-check2-circle me-1"></i>Guardar Asignación
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Editar Adiciones Seleccionadas en Lote --}}
<div class="modal fade" id="modalBulkEditAdditions" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('additions.bulk-update') }}" class="modal-content border-0 shadow-lg rounded-4" data-bulk-inject-form="bulkAdditions" data-bulk-preserve="1">
            @csrf
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-pencil-square text-warning me-2"></i>Editar Adiciones Seleccionadas
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border rounded-3 py-2 px-3 small mb-3">
                    <strong>Editando:</strong> <span id="bulkEditSummary" class="text-primary fw-semibold">0</span>
                    <div class="text-muted" style="font-size: 0.72rem;">Deja en blanco cualquier campo que no quieras modificar.</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Nuevo Precio Adicional (COP)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">$</span>
                            <input type="text" inputmode="numeric" name="precio" class="form-control font-monospace" placeholder="Dejar vacío para conservar actual">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="keep">Sin cambios</option>
                            <option value="active">Activar todas</option>
                            <option value="inactive">Desactivar todas</option>
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark">Platos permitidos:</label>
                    <select name="assign_mode" id="bulkEditAssignMode" class="form-select form-select-sm mb-2" onchange="toggleBulkAssignDishList('editSpecificDishesBox', this.value === 'specific')">
                        <option value="keep">Sin cambios en platos asignados</option>
                        <option value="all">Disponible para TODOS los platos</option>
                        <option value="specific">Asignar a platos específicos</option>
                    </select>
                    <div id="editSpecificDishesBox" class="border rounded-4 p-3 bg-light bg-opacity-50 d-none">
                        <div class="row g-2" style="max-height: 190px; overflow-y: auto;">
                            @foreach($dishes as $dish)
                                <div class="col-md-6">
                                    <label class="form-check p-2 border rounded-3 bg-white d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                        <input class="form-check-input ms-0 mt-0 bulk-dish-chk" type="checkbox" name="dish_ids[]" value="{{ $dish->id }}">
                                        <span class="small fw-semibold text-dark text-truncate">{{ $dish->nombre }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold" style="background-color: #10B981;">
                    <i class="bi bi-check2-circle me-1"></i>Aplicar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function prepareAdditionsBulkModal(summaryId) {
    const selected = typeof window.CALIFIT_BULK_GET_SELECTED === 'function'
        ? window.CALIFIT_BULK_GET_SELECTED('bulkAdditions')
        : [];
    const el = document.getElementById(summaryId);
    if (el) {
        if (selected.length === 0) {
            el.textContent = '0 seleccionadas';
        } else {
            const preview = selected.slice(0, 4).map(x => x.label).join(', ');
            el.textContent = `${selected.length} (${preview}${selected.length > 4 ? '...' : ''})`;
        }
    }
}
function toggleBulkAssignDishList(boxId, show) {
    const el = document.getElementById(boxId);
    if (el) el.classList.toggle('d-none', !show);
}
function toggleAllBulkDishes(boxId, state) {
    const box = document.getElementById(boxId);
    if (!box) return;
    box.querySelectorAll('.bulk-dish-chk').forEach(cb => {
        const wrap = cb.closest('.bulk-dish-option');
        if (!wrap || !wrap.classList.contains('d-none')) cb.checked = state;
    });
}
function filterBulkAssignDishes(boxId, q) {
    const box = document.getElementById(boxId);
    if (!box) return;
    const norm = String(q || '').toLowerCase().trim();
    box.querySelectorAll('.bulk-dish-option').forEach(opt => {
        const hay = opt.dataset.dishName || '';
        opt.classList.toggle('d-none', norm !== '' && !hay.includes(norm));
    });
}
</script>
@endpush
@endsection
