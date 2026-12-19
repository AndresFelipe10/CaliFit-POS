@extends('layouts.app')

@section('title', $isEdit ? 'Editar Adición: ' . $addition->nombre : 'Nueva Adición Reutilizable')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('additions.index', session('sticky_filters.additions', [])) }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Adiciones
                </a>
                <h3 class="fw-bold mb-0 text-dark mt-1">
                    {{ $isEdit ? 'Editar Adición' : 'Registrar Nueva Adición Reutilizable' }}
                </h3>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Por favor corrige los siguientes errores:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4 bg-white p-3 p-md-4">
            <form action="{{ $isEdit ? route('additions.update', $addition) : route('additions.store') }}" method="POST" id="additionForm">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                {{-- Paso 1: Datos básicos y precio --}}
                <div class="border rounded-4 p-3 p-md-4 bg-white mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width: 26px; height: 26px; background-color: #10B981;">1</span>
                        <h6 class="fw-bold text-dark mb-0">Nombre y Precio de la Adición</h6>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold text-dark small">Nombre de la Adición <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="nombre"
                                   id="nombre"
                                   class="form-control @error('nombre') is-invalid @enderror"
                                   placeholder="Ej: Aguacate adicional 80g o Porción extra de Pollo 100g"
                                   value="{{ old('nombre', $addition->nombre ?? '') }}"
                                   required
                                   maxlength="100">
                            <div class="form-text small">Nombre claro que verán los cajeros y meseros al elegir extras.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark small">Precio Adicional (COP) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted fw-bold">$</span>
                                <input type="text"
                                       inputmode="numeric"
                                       name="precio"
                                       id="precio"
                                       class="form-control fw-bold text-success font-monospace currency-input @error('precio') is-invalid @enderror"
                                       placeholder="0"
                                       value="{{ old('precio', ($addition->precio ?? 0) ? number_format((float)($addition->precio ?? 0), 0, ',', '.') : '0') }}"
                                       required>
                            </div>
                            <div class="form-text small">Monto que se suma al cobrar el plato.</div>
                        </div>
                    </div>
                </div>

                {{-- Paso 2: Insumos Consumidos por Porción (Opcional) --}}
                <div class="border rounded-4 p-3 p-md-4 bg-light bg-opacity-50 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-0.5" style="width: 26px; height: 26px; background-color: #10B981;">2</span>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">
                                    Insumos que Descuenta al Venderse <span class="badge bg-secondary-subtle text-secondary ms-1">Opcional</span>
                                </h6>
                                <small class="text-muted">Si no agregas insumos, la adición solo sumará su precio sin descontar inventario físico.</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" id="addIngRowBtn">
                            <i class="bi bi-plus-circle me-1"></i> Agregar Insumo
                        </button>
                    </div>

                    @php
                        $existingIngs = old('ingredients', $addition->items->map(function($i) {
                            return [
                                'ingrediente_id' => $i->ingrediente_id,
                                'cantidad' => (float)$i->cantidad,
                            ];
                        })->toArray());
                    @endphp

                    <div id="additionNoIngEmpty" class="alert alert-light border border-dashed rounded-3 text-center py-3 mb-0 small text-muted {{ !empty($existingIngs) ? 'd-none' : '' }}">
                        <i class="bi bi-box-seam me-1"></i>Sin insumos vinculados por ahora. Pulsa <strong>+ Agregar Insumo</strong> si esta adición descuenta inventario.
                    </div>

                    <div class="table-responsive {{ empty($existingIngs) ? 'd-none' : '' }}" id="additionIngTableWrap">
                        <table class="table table-borderless align-middle mb-0" id="additionIngTable">
                            <thead>
                                <tr class="small text-uppercase text-muted border-bottom">
                                    <th style="width: 52%;">Insumo / Materia Prima</th>
                                    <th style="width: 20%;">Unidad</th>
                                    <th style="width: 20%;">Cantidad</th>
                                    <th style="width: 8%;" class="text-end">Quitar</th>
                                </tr>
                            </thead>
                            <tbody id="additionIngBody">
                                @foreach ($existingIngs as $index => $ing)
                                    <tr class="addition-ing-row">
                                        <td>
                                            <select name="ingredients[{{ $index }}][ingrediente_id]" class="form-select ing-select" required>
                                                <option value="">Seleccionar insumo...</option>
                                                @foreach ($insumos as $ins)
                                                    <option value="{{ $ins->id }}" data-unit="{{ $ins->unidad_base }}" {{ ($ing['ingrediente_id'] ?? '') == $ins->id ? 'selected' : '' }}>
                                                        {{ $ins->nombre }} (Stock: {{ $ins->formatted_stock }} {{ strtolower($ins->unidad_base) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <span class="badge bg-white text-secondary border font-monospace unit-badge py-2 px-3">
                                                GRAMO
                                            </span>
                                        </td>
                                        <td>
                                            <input type="number"
                                                   name="ingredients[{{ $index }}][cantidad]"
                                                   class="form-control quantity-input font-monospace"
                                                   step="0.001"
                                                   min="0.001"
                                                   placeholder="0.000"
                                                   value="{{ $ing['cantidad'] ?? '' }}"
                                                   required>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-ing-btn" title="Quitar insumo">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Paso 3: Platos Autorizados en Carta --}}
                <div class="border rounded-4 p-3 p-md-4 bg-white mb-4">
                    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-start gap-2">
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-0.5" style="width: 26px; height: 26px; background-color: #10B981;">3</span>
                            <div>
                                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center flex-wrap gap-2">
                                    <span>Platos donde estará disponible este Extra</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" id="selectedDishesCountBadge">0 seleccionados</span>
                                </h6>
                                <span class="text-muted small">Si no marcas ninguno específico, quedará disponible para todos los platos.</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="input-group input-group-sm" style="width: 220px;">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" id="filterFormDishesInput" class="form-control border-start-0 ps-0" placeholder="Buscar plato...">
                            </div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-success fw-semibold" id="selectAllDishes">Todos</button>
                                <button type="button" class="btn btn-outline-secondary fw-semibold" id="deselectAllDishes">Ninguno</button>
                            </div>
                        </div>
                    </div>

                    @php
                        $selectedDishIds = old('dish_ids', $addition->products->pluck('id')->toArray());
                    @endphp

                    <div class="row g-2" id="formDishesGrid" style="max-height: 290px; overflow-y: auto;">
                        @foreach ($dishes as $dish)
                            <div class="col-12 col-sm-6 col-lg-4 form-dish-card-col" data-dish-search="{{ mb_strtolower($dish->nombre . ' ' . ($dish->sku ?? '')) }}">
                                <label class="d-flex align-items-center gap-2 p-2.5 border rounded-3 bg-light bg-opacity-50 h-100 cursor-pointer addition-dish-label" for="dish_{{ $dish->id }}">
                                    <input class="form-check-input m-0 flex-shrink-0 dish-checkbox"
                                           type="checkbox"
                                           name="dish_ids[]"
                                           value="{{ $dish->id }}"
                                           id="dish_{{ $dish->id }}"
                                           {{ in_array($dish->id, $selectedDishIds) ? 'checked' : '' }}>
                                    <span class="small fw-semibold text-dark text-break lh-sm">{{ $dish->nombre }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('additions.index', session('sticky_filters.additions', [])) }}" class="btn btn-light border rounded-pill px-4 text-secondary">
                        Cancelar
                    </a>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold shadow-sm" style="background-color: #10B981;">
                        <i class="bi bi-check2-circle me-1"></i> {{ $isEdit ? 'Actualizar Adición' : 'Guardar Adición' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Template para fila de insumo --}}
<template id="additionIngTemplate">
    <tr class="addition-ing-row">
        <td>
            <select name="ingredients[INDEX][ingrediente_id]" class="form-select ing-select" required>
                <option value="">Seleccionar insumo...</option>
                @foreach ($insumos as $ins)
                    <option value="{{ $ins->id }}" data-unit="{{ $ins->unidad_base }}">
                        {{ $ins->nombre }} (Stock: {{ $ins->formatted_stock }} {{ strtolower($ins->unidad_base) }})
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <span class="badge bg-white text-secondary border font-monospace unit-badge py-2 px-3">
                GRAMO
            </span>
        </td>
        <td>
            <input type="number"
                   name="ingredients[INDEX][cantidad]"
                   class="form-control quantity-input font-monospace"
                   step="0.001"
                   min="0.001"
                   placeholder="0.000"
                   required>
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-ing-btn" title="Quitar insumo">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('additionIngBody');
    const tableWrap = document.getElementById('additionIngTableWrap');
    const emptyBox = document.getElementById('additionNoIngEmpty');
    const addRowBtn = document.getElementById('addIngRowBtn');
    const template = document.getElementById('additionIngTemplate');
    const selectAllBtn = document.getElementById('selectAllDishes');
    const deselectAllBtn = document.getElementById('deselectAllDishes');
    const dishCheckboxes = document.querySelectorAll('.dish-checkbox');
    const filterDishesInp = document.getElementById('filterFormDishesInput');
    const countBadge = document.getElementById('selectedDishesCountBadge');

    function syncEmptyState() {
        const hasRows = tableBody.querySelectorAll('.addition-ing-row').length > 0;
        if (tableWrap) tableWrap.classList.toggle('d-none', !hasRows);
        if (emptyBox) emptyBox.classList.toggle('d-none', hasRows);
    }

    function updateRowUnits(row) {
        const select = row.querySelector('.ing-select');
        const badge = row.querySelector('.unit-badge');
        const selectedOpt = select.options[select.selectedIndex];
        badge.textContent = (selectedOpt && selectedOpt.dataset.unit) ? selectedOpt.dataset.unit : 'GRAMO';
    }

    function reindexRows() {
        const rows = tableBody.querySelectorAll('.addition-ing-row');
        rows.forEach((row, index) => {
            const select = row.querySelector('.ing-select');
            const qty = row.querySelector('.quantity-input');
            select.name = `ingredients[${index}][ingrediente_id]`;
            qty.name = `ingredients[${index}][cantidad]`;
            updateRowUnits(row);
        });
        syncEmptyState();
    }

    addRowBtn.addEventListener('click', function () {
        const clone = template.content.cloneNode(true);
        const newRow = clone.querySelector('.addition-ing-row');
        tableBody.appendChild(newRow);
        bindRowEvents(newRow);
        reindexRows();
    });

    function bindRowEvents(row) {
        const select = row.querySelector('.ing-select');
        const removeBtn = row.querySelector('.remove-ing-btn');

        select.addEventListener('change', function () {
            updateRowUnits(row);
        });

        removeBtn.addEventListener('click', function () {
            row.remove();
            reindexRows();
        });
    }

    tableBody.querySelectorAll('.addition-ing-row').forEach(row => {
        bindRowEvents(row);
        updateRowUnits(row);
    });
    syncEmptyState();

    function syncSelectedDishesUI() {
        let count = 0;
        dishCheckboxes.forEach(cb => {
            if (cb.checked) count++;
            const lbl = cb.closest('.addition-dish-label');
            if (lbl) {
                lbl.classList.toggle('border-success', cb.checked);
                lbl.classList.toggle('bg-success-subtle', cb.checked);
                lbl.classList.toggle('bg-light', !cb.checked);
            }
        });
        if (countBadge) {
            countBadge.textContent = count === 0 ? 'Todos por defecto' : `${count} seleccionado(s)`;
        }
    }

    dishCheckboxes.forEach(cb => cb.addEventListener('change', syncSelectedDishesUI));
    syncSelectedDishesUI();

    if (filterDishesInp) {
        filterDishesInp.addEventListener('input', function () {
            const q = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            document.querySelectorAll('.form-dish-card-col').forEach(col => {
                const hay = (col.dataset.dishSearch || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                col.classList.toggle('d-none', q !== '' && !hay.includes(q));
            });
        });
    }

    selectAllBtn.addEventListener('click', function () {
        document.querySelectorAll('.form-dish-card-col:not(.d-none) .dish-checkbox').forEach(cb => cb.checked = true);
        syncSelectedDishesUI();
    });

    deselectAllBtn.addEventListener('click', function () {
        dishCheckboxes.forEach(cb => cb.checked = false);
        syncSelectedDishesUI();
    });
});
</script>
@endpush
@endsection
