@extends('layouts.app')

@section('title', 'Crear Fórmula de Receta | SaborCaliFit')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('recipes.index', session('sticky_filters.recipes', [])) }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Recetas
                </a>
                <h3 class="fw-bold mb-0 text-dark mt-1">
                    <i class="bi bi-journal-plus me-2" style="color: #10B981;"></i>Nueva Fórmula de Receta por Porción
                </h3>
            </div>
        </div>

        {{-- Alerta de Regla de Negocio: Exclusión Mutua Frijoles vs Lentejas --}}
        <div id="exclusionAlert" class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-none" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-octagon-fill fs-3 me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-1">Conflicto de Exclusión Mutua Detectado</h6>
                    <div class="small">
                        No se permite configurar simultáneamente <strong>Frijoles</strong> y <strong>Lentejas</strong> en la misma receta base. Debes elegir solo una leguminosa principal según el estándar nutricional de SaborCaliFit.
                    </div>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Errores de validación:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!empty($templateDishes) && count($templateDishes) > 0)
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 mb-4 border-start border-4 border-primary">
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label for="cloneTemplateSelect" class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-copy text-primary me-1"></i>Copiar fórmula y grupos de opciones desde otro plato
                        </label>
                        <select id="cloneTemplateSelect" class="form-select form-select-sm">
                            <option value="">-- Seleccionar un plato ya configurado para copiar --</option>
                            @foreach ($templateDishes as $tpl)
                                <option value="{{ $tpl['id'] }}">
                                    {{ $tpl['nombre'] }} ({{ $tpl['sku'] }}) — {{ count($tpl['items']) }} base, {{ count($tpl['option_groups']) }} grupos
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="button" id="applyTemplateBtn" class="btn btn-sm btn-outline-primary rounded-pill w-100 fw-semibold">
                            <i class="bi bi-magic me-1"></i> Importar Fórmula y Opciones
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('recipes.store') }}" method="POST" id="recipeCreateForm">
            @csrf

            {{-- 1. Selección de Modo: Plato Existente vs Plato Nuevo --}}
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3">
                    <i class="bi bi-egg-fried me-2" style="color: #10B981;"></i>1. Destino de la Receta
                </h5>

                <div class="d-flex gap-4 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="dish_mode" id="modeExisting" value="existing" {{ old('dish_mode', 'existing') === 'existing' ? 'checked' : '' }} onchange="toggleDishMode()">
                        <label class="form-check-label fw-semibold" for="modeExisting">
                            Asignar a un Plato Existente en Carta
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="dish_mode" id="modeNew" value="new" {{ old('dish_mode') === 'new' ? 'checked' : '' }} onchange="toggleDishMode()">
                        <label class="form-check-label fw-semibold" for="modeNew">
                            Registrar Nuevo Plato y su Receta
                        </label>
                    </div>
                </div>

                {{-- Contenedor Plato / Preparación Existente --}}
                <div id="existingDishContainer" class="{{ old('dish_mode', 'existing') === 'existing' ? '' : 'd-none' }}">
                    <label for="product_id" class="form-label small fw-bold text-muted">Seleccionar Plato o Batido/Preparación: <span class="text-danger">*</span></label>
                    <select name="product_id" id="product_id" class="form-select select2">
                        <option value="">-- Seleccione el producto (Plato o Batido/Prep.) al que configurará la receta --</option>
                        @foreach($dishes as $dish)
                            <option value="{{ $dish->id }}" {{ old('product_id') == $dish->id ? 'selected' : '' }} data-price="{{ $dish->precio_venta }}">
                                [{{ $dish->tipo_producto === 'PREPARACION' ? 'BATIDO/PREP' : 'PLATO' }}] {{ $dish->nombre }} ({{ $dish->sku }}) — ${{ number_format($dish->precio_venta, 0, ',', '.') }}
                                @if($dish->receta && $dish->receta->items->count())
                                    [Ya tiene fórmula]
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Contenedor Plato / Batido Nuevo --}}
                <div id="newDishContainer" class="{{ old('dish_mode') === 'new' ? '' : 'd-none' }}">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="nombre" class="form-label small fw-bold text-muted">Nombre del Plato o Batido: <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre') }}" placeholder="Ej: Bowl Proteico / Batido Verde">
                        </div>
                        <div class="col-md-3">
                            <label for="tipo_producto" class="form-label small fw-bold text-muted">Tipo: <span class="text-danger">*</span></label>
                            <select name="tipo_producto" id="tipo_producto" class="form-select">
                                <option value="PLATO" {{ old('tipo_producto', 'PLATO') === 'PLATO' ? 'selected' : '' }}>Plato de Carta</option>
                                <option value="PREPARACION" {{ old('tipo_producto') === 'PREPARACION' ? 'selected' : '' }}>Batido / Preparación</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="sku" class="form-label small fw-bold text-muted">SKU (Opc.):</label>
                            <input type="text" name="sku" id="sku" class="form-control font-monospace" value="{{ old('sku') }}" placeholder="Auto">
                        </div>
                        <div class="col-md-2">
                            <label for="precio_venta" class="form-label small fw-bold text-muted">Precio ($): <span class="text-danger">*</span></label>
                            <input type="number" step="100" min="0" name="precio_venta" id="precio_venta" class="form-control no-spinners" value="{{ old('precio_venta') }}" placeholder="24000">
                        </div>
                        <div class="col-md-6">
                            <label for="category_id" class="form-label small fw-bold text-muted">Categoría: <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select">
                                <option value="">-- Seleccionar categoría --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="descripcion" class="form-label small fw-bold text-muted">Descripción del Plato:</label>
                            <input type="text" name="descripcion" id="descripcion" class="form-control" value="{{ old('descripcion') }}" placeholder="Breve descripción o ingredientes clave">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Configuración de Insumos y Porciones --}}
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-basket3 me-2" style="color: #10B981;"></i>2. Insumos y Cantidad por Porción
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" id="addRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Agregar Insumo
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-borderless align-middle" id="ingredientsTable">
                        <thead class="table-light rounded-3">
                            <tr class="small text-uppercase text-muted">
                                <th style="width: 50%;">Insumo / Materia Prima</th>
                                <th style="width: 20%;">Unidad Base</th>
                                <th style="width: 20%;">Cantidad (G / ML / Und)</th>
                                <th style="width: 10%;" class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="ingredientsBody">
                            @php
                                $oldItems = old('items', [
                                    ['ingrediente_id' => '', 'cantidad_por_porcion' => '']
                                ]);
                            @endphp

                            @foreach ($oldItems as $index => $item)
                                @php
                                    $selectedIng = $insumos->firstWhere('id', $item['ingrediente_id'] ?? null);
                                    $unit = $selectedIng ? $selectedIng->unidad_base : '';
                                    $isUnit = ($unit === 'UNIDAD');
                                    $minAttr = $isUnit ? '1' : '0.01';
                                    $stepAttr = $isUnit ? '1' : '0.01';
                                    $placeholder = $isUnit ? 'Ej. 1' : 'Ej. 150';
                                @endphp
                                <tr class="ingredient-row">
                                    <td>
                                        <select name="items[{{ $index }}][ingrediente_id]" class="form-select ingredient-select" required>
                                            <option value="">Seleccionar insumo...</option>
                                            @foreach ($insumos as $insumo)
                                                <option value="{{ $insumo->id }}"
                                                        data-unit="{{ $insumo->unidad_base }}"
                                                        data-name="{{ $insumo->nombre }}"
                                                        {{ ($item['ingrediente_id'] ?? '') == $insumo->id ? 'selected' : '' }}>
                                                    {{ $insumo->nombre }} (Stock: {{ number_format($insumo->stock, 2) }} {{ $insumo->unidad_base }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border unit-badge px-2 py-1 font-monospace">{{ $unit ?: '--' }}</span>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number"
                                                   step="{{ $stepAttr }}"
                                                   min="{{ $minAttr }}"
                                                   name="items[{{ $index }}][cantidad_por_porcion]"
                                                   class="form-control quantity-input font-monospace no-spinners"
                                                   style="min-width: 115px;"
                                                   value="{{ $item['cantidad_por_porcion'] ?? '' }}"
                                                   placeholder="{{ $placeholder }}"
                                                   required>
                                            <span class="input-group-text bg-light text-dark fw-semibold unit-addon">{{ $unit ?: '--' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle delete-row-btn" title="Eliminar fila">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded-3 mb-4 d-flex align-items-center justify-content-between">
                    <span class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i> Cada gramo, mililitro o unidad configurada se deduce automáticamente del inventario al vender el plato.
                    </span>
                </div>

                @include('recipes.partials.option-groups-builder', [
                    'insumos' => $insumos,
                    'templateDishes' => $templateDishes ?? [],
                    'showTemplatePicker' => false,
                ])

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top flex-wrap gap-2">
                    <a href="{{ route('recipes.index', session('sticky_filters.recipes', [])) }}" class="btn btn-light rounded-pill px-4 fw-semibold text-muted">
                        Cancelar
                    </a>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold shadow-sm" id="saveRecipeBtn" style="background-color: #10B981; border-color: #10B981;">
                            <i class="bi bi-check2-circle me-1"></i> Guardar Fórmula y Opciones
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<template id="ingredientRowTemplate">
    <tr class="ingredient-row">
        <td>
            <select name="items[__INDEX__][ingrediente_id]" class="form-select ingredient-select" required>
                <option value="">Seleccionar insumo...</option>
                @foreach ($insumos as $insumo)
                    <option value="{{ $insumo->id }}"
                            data-unit="{{ $insumo->unidad_base }}"
                            data-name="{{ $insumo->nombre }}">
                        {{ $insumo->nombre }} (Stock: {{ number_format($insumo->stock, 2) }} {{ $insumo->unidad_base }})
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <span class="badge bg-light text-dark border unit-badge px-2 py-1 font-monospace">--</span>
        </td>
        <td>
            <div class="input-group">
                <input type="number"
                       step="0.01"
                       min="0.01"
                       name="items[__INDEX__][cantidad_por_porcion]"
                       class="form-control quantity-input font-monospace no-spinners"
                       style="min-width: 115px;"
                       placeholder="Ej. 150"
                       required>
                <span class="input-group-text bg-light text-dark fw-semibold unit-addon">--</span>
            </div>
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm rounded-circle delete-row-btn" title="Eliminar fila">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
function toggleDishMode() {
    const isExisting = document.getElementById('modeExisting').checked;
    const existingContainer = document.getElementById('existingDishContainer');
    const newContainer = document.getElementById('newDishContainer');
    const productSelect = document.getElementById('product_id');
    const nameInput = document.getElementById('nombre');
    const priceInput = document.getElementById('precio_venta');
    const catSelect = document.getElementById('category_id');

    if (isExisting) {
        existingContainer.classList.remove('d-none');
        newContainer.classList.add('d-none');
        productSelect.required = true;
        nameInput.required = false;
        priceInput.required = false;
        catSelect.required = false;
    } else {
        existingContainer.classList.add('d-none');
        newContainer.classList.remove('d-none');
        productSelect.required = false;
        nameInput.required = true;
        priceInput.required = true;
        catSelect.required = true;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('ingredientsBody');
    const addRowBtn = document.getElementById('addRowBtn');
    const rowTemplate = document.getElementById('ingredientRowTemplate').innerHTML;
    const saveRecipeBtn = document.getElementById('saveRecipeBtn');
    const exclusionAlert = document.getElementById('exclusionAlert');
    const form = document.getElementById('recipeCreateForm');

    toggleDishMode();

    function updateUnits(row) {
        const select = row.querySelector('.ingredient-select');
        const unitBadge = row.querySelector('.unit-badge');
        const unitAddon = row.querySelector('.unit-addon');
        const qtyInput = row.querySelector('.quantity-input');

        const selectedOption = select.options[select.selectedIndex];
        const unit = (selectedOption && selectedOption.getAttribute('data-unit')) ? selectedOption.getAttribute('data-unit').toUpperCase() : '';

        if (unitBadge) unitBadge.textContent = unit || '--';
        if (unitAddon) unitAddon.textContent = unit || '--';

        if (qtyInput) {
            if (unit === 'UNIDAD') {
                qtyInput.min = '1';
                qtyInput.step = '1';
                qtyInput.placeholder = 'Ej. 1';
                if (qtyInput.value !== '') {
                    const val = parseFloat(qtyInput.value);
                    if (isNaN(val) || val < 1) {
                        qtyInput.value = '1';
                    } else if (!Number.isInteger(val)) {
                        qtyInput.value = Math.round(val).toString();
                    }
                }
            } else {
                qtyInput.min = '0.01';
                qtyInput.step = '0.01';
                qtyInput.placeholder = 'Ej. 150';
            }
        }
    }

    function checkMutualExclusion() {
        const selects = tableBody.querySelectorAll('.ingredient-select');
        let hasFrijoles = false;
        let hasLentejas = false;

        selects.forEach(sel => {
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.value) {
                const name = (opt.getAttribute('data-name') || '').toLowerCase();
                if (name.includes('frijol')) hasFrijoles = true;
                if (name.includes('lenteja')) hasLentejas = true;
            }
        });

        if (hasFrijoles && hasLentejas) {
            exclusionAlert.classList.remove('d-none');
            saveRecipeBtn.disabled = true;
        } else {
            exclusionAlert.classList.add('d-none');
            saveRecipeBtn.disabled = false;
        }
    }

    function initRowEvents(row) {
        const select = row.querySelector('.ingredient-select');
        const deleteBtn = row.querySelector('.delete-row-btn');

        select.addEventListener('change', () => {
            updateUnits(row);
            checkMutualExclusion();
        });

        deleteBtn.addEventListener('click', () => {
            const groupsCount = window._createOptBuilder ? window._createOptBuilder.getGroupCount() : 0;
            if (tableBody.querySelectorAll('.ingredient-row').length > 1 || groupsCount > 0) {
                row.remove();
                reindexBaseRows();
                checkMutualExclusion();
            } else {
                alert('La receta debe contener al menos un ingrediente base o un grupo de opciones.');
            }
        });

        updateUnits(row);
    }

    function reindexBaseRows() {
        tableBody.querySelectorAll('.ingredient-row').forEach((r, idx) => {
            const sel = r.querySelector('.ingredient-select');
            const qty = r.querySelector('.quantity-input');
            if (sel) sel.name = `items[${idx}][ingrediente_id]`;
            if (qty) qty.name = `items[${idx}][cantidad_por_porcion]`;
            updateUnits(r);
        });
    }

    tableBody.querySelectorAll('.ingredient-row').forEach(initRowEvents);
    checkMutualExclusion();

    addRowBtn.addEventListener('click', () => {
        const index = tableBody.querySelectorAll('.ingredient-row').length;
        const newRowHtml = rowTemplate.replace(/__INDEX__/g, index);
        const tempDiv = document.createElement('tbody');
        tempDiv.innerHTML = newRowHtml;
        const newRow = tempDiv.firstElementChild;

        tableBody.appendChild(newRow);
        initRowEvents(newRow);
        reindexBaseRows();
    });

    @php
        $insumosJsList = $insumos->map(function ($i) {
            return [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'unidad_base' => $i->unidad_base ?? 'GRAMO',
                'formatted_stock' => $i->formatted_stock,
            ];
        })->values()->all();
        $oldOptionGroups = old('option_groups', []);
        $tplDishesList = $templateDishes ?? [];
    @endphp

    window._createOptBuilder = window.initRecipeOptionGroupsBuilder({
        formId: 'recipeCreateForm',
        tableBodyId: 'ingredientsBody',
        insumosList: @json($insumosJsList),
        initialOptionGroups: @json($oldOptionGroups),
        templateDishes: @json($tplDishesList),
        applyTemplateItems: (items) => {
            tableBody.innerHTML = '';
            (items || []).forEach((it, idx) => {
                const newRowHtml = rowTemplate.replace(/__INDEX__/g, idx);
                const tempDiv = document.createElement('tbody');
                tempDiv.innerHTML = newRowHtml;
                const newRow = tempDiv.firstElementChild;
                newRow.querySelector('.ingredient-select').value = String(it.ingrediente_id || '');
                newRow.querySelector('.quantity-input').value = it.cantidad_por_porcion ?? '';
                tableBody.appendChild(newRow);
                initRowEvents(newRow);
            });
            reindexBaseRows();
            checkMutualExclusion();
        }
    });

    form.addEventListener('submit', (e) => {
        reindexBaseRows();
        if (window._createOptBuilder) window._createOptBuilder.reindex();
        checkMutualExclusion();
        const baseCount = tableBody.querySelectorAll('.ingredient-row').length;
        const grpCount = window._createOptBuilder ? window._createOptBuilder.getGroupCount() : 0;
        if (baseCount === 0 && grpCount === 0) {
            e.preventDefault();
            alert('Debes configurar al menos un ingrediente base o un grupo de opciones seleccionables.');
            return;
        }
        if (saveRecipeBtn.disabled) {
            e.preventDefault();
            alert('Por favor resuelva el conflicto de exclusión mutua (frijoles vs lentejas) antes de guardar.');
        }
    });
});
</script>
@endpush
@endsection

