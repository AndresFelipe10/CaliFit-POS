@extends('layouts.app')

@section('title', 'Editar Fórmula de Receta: ' . $product->nombre)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('recipes.index', session('sticky_filters.recipes', [])) }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Recetas
                </a>
                <h3 class="fw-bold mb-0 text-dark mt-1">
                    Fórmula de Receta por Porción
                </h3>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-pencil me-1"></i> Ficha del Plato
                </a>
                @if (($recipe && $recipe->items->isNotEmpty()) || $product->optionGroups->isNotEmpty())
                    <form action="{{ route('recipes.destroy', $product) }}" method="POST" class="d-inline"
                          data-confirm="¿Eliminar toda la receta y grupos de opciones de '{{ $product->nombre }}'? El plato permanecerá en el catálogo."
                          data-confirm-title="Eliminar Receta"
                          data-confirm-btn="Sí, Eliminar Receta"
                          data-confirm-btn-class="btn-danger"
                          data-confirm-icon="bi-trash">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger rounded-pill px-3 fw-semibold">
                            <i class="bi bi-trash me-1"></i> Eliminar Receta
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Tarjeta Informativa del Plato --}}
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4 border-start border-4 border-emerald" style="border-left-color: #10B981 !important;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-light text-secondary border font-monospace px-2 py-1">{{ $product->sku }}</span>
                    <span class="badge {{ $product->tipo_producto === 'PREPARACION' ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' }} rounded-pill px-2 py-1 ms-1">{{ $product->tipo_label }}</span>
                    <h4 class="fw-bold text-dark mb-1 mt-1">{{ $product->nombre }}</h4>
                    <p class="text-muted small mb-0">{{ $product->descripcion ?: 'Plato del menú saludable de SaborCaliFit Bochalema.' }}</p>
                </div>
                <div class="text-end">
                    <span class="text-muted small d-block">Precio Venta al Público</span>
                    <h3 class="fw-bold mb-0 text-success">${{ number_format($product->precio_venta, 0, ',', '.') }}</h3>
                </div>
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

        @if ($templateDishes && count($templateDishes) > 0)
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

        <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
            <form action="{{ route('recipes.update', $product) }}" method="POST" id="recipeForm">
                @csrf
                @method('PUT')

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-basket3 me-2" style="color: #10B981;"></i>Insumos y Cantidad por Porción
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
                                $existingItems = old('items', $recipe->items->map(function($item) {
                                    return [
                                        'ingrediente_id' => $item->ingrediente_id,
                                        'cantidad_por_porcion' => (float) $item->cantidad_por_porcion,
                                    ];
                                })->toArray());

                                $groupIndexMap = [];
                                $sortedGroups = $product->optionGroups->values();
                                foreach ($sortedGroups as $gIdx => $gObj) {
                                    $groupIndexMap[$gObj->id] = $gIdx;
                                }

                                $existingOptionGroups = old('option_groups', $sortedGroups->map(function($group) use ($groupIndexMap) {
                                    return [
                                        'nombre' => $group->nombre,
                                        'requerido' => (bool) $group->requerido,
                                        'replaces_group_index' => ($group->replaces_group_id && isset($groupIndexMap[$group->replaces_group_id]))
                                            ? $groupIndexMap[$group->replaces_group_id]
                                            : '',
                                        'options' => $group->options->map(function($opt) {
                                            return [
                                                'nombre' => $opt->nombre,
                                                'precio_extra' => (float) $opt->precio_extra,
                                                'ingredients' => $opt->ingredients->map(function($ing) {
                                                    return [
                                                        'ingrediente_id' => $ing->ingrediente_id,
                                                        'cantidad_por_porcion' => (float) $ing->cantidad_por_porcion,
                                                    ];
                                                })->values()->toArray(),
                                            ];
                                        })->values()->toArray(),
                                    ];
                                })->values()->toArray());
                            @endphp

                            @foreach ($existingItems as $index => $item)
                                @php
                                    $selectedIng = $insumos->firstWhere('id', $item['ingrediente_id'] ?? null);
                                    $unit = $selectedIng ? $selectedIng->unidad_base : 'GRAMO';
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
                                                        data-name="{{ strtolower($insumo->nombre) }}"
                                                        {{ ($item['ingrediente_id'] ?? '') == $insumo->id ? 'selected' : '' }}>
                                                    {{ $insumo->nombre }} (Stock: {{ $insumo->formatted_stock }} {{ strtolower($insumo->unidad_base) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border font-monospace unit-badge py-2 px-3">
                                            {{ $selectedIng ? $unit : '--' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" 
                                                   name="items[{{ $index }}][cantidad_por_porcion]" 
                                                   class="form-control quantity-input font-monospace no-spinners" 
                                                   style="min-width: 110px;"
                                                   step="{{ $stepAttr }}" 
                                                   min="{{ $minAttr }}" 
                                                   placeholder="{{ $placeholder }}"
                                                   value="{{ $item['cantidad_por_porcion'] ?? '' }}" 
                                                   required>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-row-btn" title="Quitar insumo">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            @if (empty($existingItems) && empty($existingOptionGroups))
                                {{-- Fila inicial vacía si la receta aún no tiene items ni opciones --}}
                                <tr class="ingredient-row">
                                    <td>
                                        <select name="items[0][ingrediente_id]" class="form-select ingredient-select" required>
                                            <option value="">Seleccionar insumo...</option>
                                            @foreach ($insumos as $insumo)
                                                <option value="{{ $insumo->id }}" 
                                                        data-unit="{{ $insumo->unidad_base }}" 
                                                        data-name="{{ strtolower($insumo->nombre) }}">
                                                    {{ $insumo->nombre }} (Stock: {{ $insumo->formatted_stock }} {{ strtolower($insumo->unidad_base) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border font-monospace unit-badge py-2 px-3">
                                            --
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" 
                                               name="items[0][cantidad_por_porcion]" 
                                               class="form-control quantity-input font-monospace no-spinners" 
                                               style="min-width: 110px;"
                                               step="0.01" 
                                               min="0.01" 
                                               placeholder="Ej. 150" 
                                               required>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-row-btn" title="Quitar insumo">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded-3 mb-4 d-flex align-items-center justify-content-between">
                    <span class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i> Los ingredientes de arriba siempre se descuentan (en g, ml o unidad) al vender el plato. Si un plato permite elegir proteína, grano o bebida, configúralos abajo.
                    </span>
                    <span class="small fw-semibold text-dark">
                        Insumos base: <strong id="totalIngredientsCount">0</strong>
                    </span>
                </div>

                {{-- SECCIÓN DE GRUPOS DE OPCIONES SELECCIONABLES --}}
                @include('recipes.partials.option-groups-builder', [
                    'insumos' => $insumos,
                    'templateDishes' => $templateDishes ?? [],
                    'showTemplatePicker' => false,
                ])

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('recipes.index', session('sticky_filters.recipes', [])) }}" class="btn btn-light rounded-pill px-4 text-secondary">
                        Cancelar
                    </a>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold shadow-sm" id="saveRecipeBtn" style="background-color: #10B981;">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Fórmula de Receta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Template oculto para nuevas filas --}}
<template id="rowTemplate">
    <tr class="ingredient-row">
        <td>
            <select name="items[INDEX][ingrediente_id]" class="form-select ingredient-select" required>
                <option value="">Seleccionar insumo...</option>
                @foreach ($insumos as $insumo)
                    <option value="{{ $insumo->id }}" 
                            data-unit="{{ $insumo->unidad_base }}" 
                            data-name="{{ strtolower($insumo->nombre) }}">
                        {{ $insumo->nombre }} (Stock: {{ $insumo->formatted_stock }} {{ strtolower($insumo->unidad_base) }})
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <span class="badge bg-light text-secondary border font-monospace unit-badge py-2 px-3">
                --
            </span>
        </td>
        <td>
            <input type="number" 
                   name="items[INDEX][cantidad_por_porcion]" 
                   class="form-control quantity-input font-monospace no-spinners" 
                   style="min-width: 110px;"
                   step="0.01" 
                   min="0.01" 
                   placeholder="Ej. 150" 
                   required>
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-row-btn" title="Quitar insumo">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('ingredientsBody');
    const addRowBtn = document.getElementById('addRowBtn');
    const rowTemplate = document.getElementById('rowTemplate');
    const exclusionAlert = document.getElementById('exclusionAlert');
    const saveRecipeBtn = document.getElementById('saveRecipeBtn');
    const totalIngredientsCount = document.getElementById('totalIngredientsCount');

    let rowCount = tableBody.querySelectorAll('.ingredient-row').length;

    function updateRowUnits(row) {
        const select = row.querySelector('.ingredient-select');
        const badge = row.querySelector('.unit-badge');
        const qtyInput = row.querySelector('.quantity-input');
        const selectedOpt = select.options[select.selectedIndex];
        const unit = (selectedOpt && selectedOpt.dataset.unit) ? selectedOpt.dataset.unit.toUpperCase() : '';

        if (badge) {
            badge.textContent = unit || '--';
        }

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
        let hasBeans = false;
        let hasLentils = false;
        const rows = tableBody.querySelectorAll('.ingredient-row');

        rows.forEach(row => {
            const select = row.querySelector('.ingredient-select');
            const qtyInput = row.querySelector('.quantity-input');
            const qty = parseFloat(qtyInput.value) || 0;
            const opt = select.options[select.selectedIndex];

            if (opt && opt.value && qty > 0) {
                const name = (opt.dataset.name || '').toLowerCase();
                if (name.includes('frijol') || name.includes('fríjol')) {
                    hasBeans = true;
                }
                if (name.includes('lenteja')) {
                    hasLentils = true;
                }
            }
        });

        if (hasBeans && hasLentils) {
            exclusionAlert.classList.remove('d-none');
            saveRecipeBtn.disabled = true;
            saveRecipeBtn.classList.add('opacity-50');
        } else {
            exclusionAlert.classList.add('d-none');
            saveRecipeBtn.disabled = false;
            saveRecipeBtn.classList.remove('opacity-50');
        }

        totalIngredientsCount.textContent = rows.length;
    }

    function reindexRows() {
        const rows = tableBody.querySelectorAll('.ingredient-row');
        rows.forEach((row, index) => {
            const select = row.querySelector('.ingredient-select');
            const qty = row.querySelector('.quantity-input');
            select.name = `items[${index}][ingrediente_id]`;
            qty.name = `items[${index}][cantidad_por_porcion]`;
            updateRowUnits(row);
        });
        checkMutualExclusion();
    }

    addRowBtn.addEventListener('click', function () {
        const clone = rowTemplate.content.cloneNode(true);
        const newRow = clone.querySelector('.ingredient-row');
        const select = newRow.querySelector('.ingredient-select');
        const qty = newRow.querySelector('.quantity-input');

        const newIndex = tableBody.querySelectorAll('.ingredient-row').length;
        select.name = `items[${newIndex}][ingrediente_id]`;
        qty.name = `items[${newIndex}][cantidad_por_porcion]`;

        tableBody.appendChild(newRow);
        bindRowEvents(newRow);
        reindexRows();
    });

    function bindRowEvents(row) {
        const select = row.querySelector('.ingredient-select');
        const qtyInput = row.querySelector('.quantity-input');
        const removeBtn = row.querySelector('.remove-row-btn');

        select.addEventListener('change', function () {
            updateRowUnits(row);
            checkMutualExclusion();
        });

        qtyInput.addEventListener('input', checkMutualExclusion);

        removeBtn.addEventListener('click', function () {
            const baseCount = tableBody.querySelectorAll('.ingredient-row').length;
            const groupsCount = document.querySelectorAll('#optionGroupsContainer .option-group-card').length;
            if (baseCount > 1 || groupsCount > 0) {
                row.remove();
                reindexRows();
            } else {
                califitNotify('La receta debe contener al menos un insumo base o un grupo de opciones.', 'warning', 'Insumo Requerido');
            }
        });
    }

    tableBody.querySelectorAll('.ingredient-row').forEach(row => {
        bindRowEvents(row);
        updateRowUnits(row);
    });

    checkMutualExclusion();

    // =========================================================
    // GESTOR DINÁMICO DE GRUPOS DE OPCIONES Y SUB-RECETAS (COMPARTIDO)
    // =========================================================
    @php
        $insumosJsList = $insumos->map(function ($i) {
            return [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'unidad_base' => $i->unidad_base ?? 'GRAMO',
                'formatted_stock' => $i->formatted_stock,
            ];
        })->values()->all();
        $tplDishesList = $templateDishes ?? [];
    @endphp

    window._editOptBuilder = window.initRecipeOptionGroupsBuilder({
        formId: 'recipeForm',
        tableBodyId: 'ingredientsBody',
        insumosList: @json($insumosJsList),
        initialOptionGroups: @json($existingOptionGroups),
        templateDishes: @json($tplDishesList),
        applyTemplateItems: (items) => {
            tableBody.innerHTML = '';
            (items || []).forEach(item => {
                const clone = rowTemplate.content.cloneNode(true);
                const newRow = clone.querySelector('.ingredient-row');
                newRow.querySelector('.ingredient-select').value = String(item.ingrediente_id || '');
                newRow.querySelector('.quantity-input').value = item.cantidad_por_porcion ?? '';
                tableBody.appendChild(newRow);
                bindRowEvents(newRow);
            });
            reindexRows();
        }
    });

    document.getElementById('recipeForm').addEventListener('submit', function (e) {
        reindexRows();
        if (window._editOptBuilder) window._editOptBuilder.reindex();
        const baseCount = tableBody.querySelectorAll('.ingredient-row').length;
        const groupsCount = window._editOptBuilder ? window._editOptBuilder.getGroupCount() : 0;
        if (baseCount === 0 && groupsCount === 0) {
            e.preventDefault();
            califitNotify('Debes configurar al menos un ingrediente base o un grupo de opciones seleccionables.', 'warning', 'Fórmula Vacía');
        }
    });
});
</script>
@endpush
@endsection
