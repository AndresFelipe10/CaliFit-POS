@extends('layouts.app')

@section('title', 'Editar Fórmula de Receta: ' . $product->nombre)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('recipes.index') }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Recetas
                </a>
                <h3 class="fw-bold mb-0 text-dark mt-1">
                    Fórmula de Receta por Porción
                </h3>
            </div>
            <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                <i class="bi bi-pencil me-1"></i> Ficha del Plato
            </a>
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
                <hr class="my-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-check me-2" style="color: #10B981;"></i>Opciones Seleccionables del Plato (Sub-Recetas)
                        </h5>
                        <small class="text-muted">Ej: Grupo <strong>Proteína</strong> (Pollo 150g, Cerdo 150g), Grupo <strong>Grano</strong> (Frijoles 100g, Lentejas 100g), Grupo <strong>Bebida</strong> (Limonada).</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="addOptionGroupBtn">
                        <i class="bi bi-plus-circle me-1"></i> Agregar Grupo de Opciones
                    </button>
                </div>

                <div id="optionGroupsContainer" class="vstack gap-3 mb-4">
                    {{-- Renderizado dinámico de grupos y opciones --}}
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('recipes.index') }}" class="btn btn-light rounded-pill px-4 text-secondary">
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
    // GESTOR DINÁMICO DE GRUPOS DE OPCIONES Y SUB-RECETAS
    // =========================================================
    @php
        $insumosForJs = $insumos->map(function ($i) {
            return [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'unidad_base' => $i->unidad_base ?? 'GRAMO',
                'formatted_stock' => $i->formatted_stock,
            ];
        })->values()->all();
    @endphp
    const INSUMOS_LIST = @json($insumosForJs);
    const INITIAL_OPTION_GROUPS = @json($existingOptionGroups);
    const TEMPLATE_DISHES = @json($templateDishes ?? []);
    const groupsContainer = document.getElementById('optionGroupsContainer');
    const addOptionGroupBtn = document.getElementById('addOptionGroupBtn');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function buildInsumoOptionsHtml(selectedId = '') {
        let html = '<option value="">Seleccionar insumo...</option>';
        INSUMOS_LIST.forEach(ins => {
            const sel = String(selectedId) === String(ins.id) ? 'selected' : '';
            html += `<option value="${ins.id}" data-unit="${escapeHtml(ins.unidad_base)}" ${sel}>${escapeHtml(ins.nombre)} (Stock: ${escapeHtml(ins.formatted_stock)} ${escapeHtml(String(ins.unidad_base).toLowerCase())})</option>`;
        });
        return html;
    }

    function createOptionIngredientRow(ingData = {}) {
        const tr = document.createElement('tr');
        tr.className = 'opt-ing-row';
        tr.innerHTML = `
            <td>
                <select class="form-select form-select-sm opt-ing-select" required>
                    ${buildInsumoOptionsHtml(ingData.ingrediente_id || '')}
                </select>
            </td>
            <td style="width: 90px;">
                <span class="badge bg-light text-secondary border font-monospace opt-unit-badge w-100 py-2">GRAMO</span>
            </td>
            <td style="width: 165px;">
                <input type="number" class="form-control form-control-sm font-monospace no-spinners opt-ing-qty" style="min-width: 110px;" step="0.001" min="0.001" placeholder="0.000" value="${escapeHtml(ingData.cantidad_por_porcion ?? '')}" required>
            </td>
            <td style="width: 48px;" class="text-end">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-opt-ing-btn" title="Quitar insumo"><i class="bi bi-x"></i></button>
            </td>
        `;

        const select = tr.querySelector('.opt-ing-select');
        const badge = tr.querySelector('.opt-unit-badge');
        const qtyInput = tr.querySelector('.opt-ing-qty');
        const syncUnit = () => {
            const opt = select.options[select.selectedIndex];
            const unit = (opt && opt.dataset.unit) ? opt.dataset.unit : 'GRAMO';
            badge.textContent = unit;
            if (qtyInput) {
                if (unit === 'UNIDAD') {
                    qtyInput.min = '1';
                    qtyInput.step = '1';
                    qtyInput.placeholder = '1';
                    if (qtyInput.value !== '') {
                        const parsed = parseFloat(qtyInput.value);
                        if (!Number.isNaN(parsed)) {
                            qtyInput.value = String(Math.max(1, Math.round(parsed)));
                        }
                    }
                } else {
                    qtyInput.min = '0.01';
                    qtyInput.step = '0.01';
                    qtyInput.placeholder = '0.00';
                }
            }
        };
        select.addEventListener('change', syncUnit);
        syncUnit();

        tr.querySelector('.remove-opt-ing-btn').addEventListener('click', () => {
            tr.remove();
            reindexOptionGroups();
        });

        return tr;
    }

    function createOptionCard(optData = {}) {
        const card = document.createElement('div');
        card.className = 'option-item-card border rounded-3 p-3 bg-white';
        card.innerHTML = `
            <div class="row g-2 align-items-end mb-2">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Nombre de la Opción</label>
                    <input type="text" class="form-control form-control-sm opt-name-input" placeholder="Ej: Pechuga de Pollo / Frijoles / Limonada" value="${escapeHtml(optData.nombre || '')}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-dark mb-1">Precio Extra ($)</label>
                    <input type="number" class="form-control form-control-sm font-monospace no-spinners opt-price-input" style="min-width: 110px;" step="100" min="0" value="${escapeHtml(optData.precio_extra ?? 0)}">
                </div>
                <div class="col-md-2 text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100 remove-opt-btn">
                        <i class="bi bi-trash me-1"></i>Quitar
                    </button>
                </div>
            </div>
            <div class="bg-light rounded-3 p-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-secondary"><i class="bi bi-box-seam me-1"></i>Insumos que descuenta esta opción</span>
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 add-opt-ing-btn">
                        <i class="bi bi-plus"></i> Insumo
                    </button>
                </div>
                <table class="table table-sm table-borderless align-middle mb-0">
                    <tbody class="opt-ingredients-body"></tbody>
                </table>
            </div>
        `;

        const ingBody = card.querySelector('.opt-ingredients-body');
        (optData.ingredients || []).forEach(ing => ingBody.appendChild(createOptionIngredientRow(ing)));

        card.querySelector('.add-opt-ing-btn').addEventListener('click', () => {
            ingBody.appendChild(createOptionIngredientRow());
            reindexOptionGroups();
        });

        card.querySelector('.remove-opt-btn').addEventListener('click', () => {
            const parentGroup = card.closest('.option-group-card');
            if (parentGroup && parentGroup.querySelectorAll('.option-item-card').length <= 1) {
                califitNotify('Cada grupo debe tener al menos una opción. Puedes eliminar el grupo completo si no lo necesitas.', 'warning', 'Opción Requerida');
                return;
            }
            card.remove();
            reindexOptionGroups();
        });

        return card;
    }

    function createOptionGroupCard(groupData = {}) {
        const card = document.createElement('div');
        card.className = 'option-group-card border rounded-4 p-3 bg-light bg-opacity-50';
        const checkedAttr = (groupData.requerido === undefined || groupData.requerido) ? 'checked' : '';
        const pendingReplacesIdx = (groupData.replaces_group_index !== undefined && groupData.replaces_group_index !== null)
            ? String(groupData.replaces_group_index)
            : '';
        card.dataset.replacesIdx = pendingReplacesIdx;

        card.innerHTML = `
            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-dark mb-1">Nombre del Grupo</label>
                    <input type="text" class="form-control form-control-sm group-name-input" placeholder="Ej: Proteína / Grano / Agrandado" value="${escapeHtml(groupData.nombre || '')}" required>
                </div>
                <div class="col-md-3 pt-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input group-required-input" type="checkbox" value="1" ${checkedAttr}>
                        <label class="form-check-label small fw-semibold text-dark">Obligatorio al vender</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-dark mb-1" title="Si este grupo reemplaza a otro (ej. Agrandado reemplaza Proteína), solo se descuenta este y no suma doble">Si se elige, reemplaza a:</label>
                    <select class="form-select form-select-sm group-replaces-select">
                        <option value="">No reemplaza (suma normal)</option>
                    </select>
                </div>
                <div class="col-md-2 text-end pt-md-3">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 w-100 remove-group-btn">
                        <i class="bi bi-trash me-1"></i>Eliminar
                    </button>
                </div>
            </div>
            <div class="options-list vstack gap-2 mb-2"></div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 add-option-btn">
                <i class="bi bi-plus-circle me-1"></i> Agregar Opción a este Grupo
            </button>
        `;

        const optionsList = card.querySelector('.options-list');
        const initialOpts = (groupData.options && groupData.options.length > 0) ? groupData.options : [{}];
        initialOpts.forEach(opt => optionsList.appendChild(createOptionCard(opt)));

        card.querySelector('.group-name-input').addEventListener('input', () => {
            refreshReplacesGroupDropdowns();
        });
        card.querySelector('.group-replaces-select').addEventListener('change', (e) => {
            card.dataset.replacesIdx = e.target.value;
        });

        card.querySelector('.add-option-btn').addEventListener('click', () => {
            optionsList.appendChild(createOptionCard());
            reindexOptionGroups();
        });

        card.querySelector('.remove-group-btn').addEventListener('click', () => {
            card.remove();
            reindexOptionGroups();
        });

        return card;
    }

    function refreshReplacesGroupDropdowns() {
        const groups = Array.from(groupsContainer.querySelectorAll('.option-group-card'));
        const labels = groups.map((g, idx) => {
            const nm = (g.querySelector('.group-name-input')?.value || '').trim();
            return nm ? `${nm} (Grupo ${idx + 1})` : `Grupo ${idx + 1}`;
        });

        groups.forEach((groupCard, gIdx) => {
            const sel = groupCard.querySelector('.group-replaces-select');
            if (!sel) return;
            const currentVal = groupCard.dataset.replacesIdx ?? sel.value ?? '';
            let html = '<option value="">No reemplaza (suma normal)</option>';
            groups.forEach((_, otherIdx) => {
                if (otherIdx === gIdx) return;
                const selectedAttr = String(otherIdx) === String(currentVal) ? 'selected' : '';
                html += `<option value="${otherIdx}" ${selectedAttr}>Reemplaza: ${escapeHtml(labels[otherIdx])}</option>`;
            });
            sel.innerHTML = html;
            if (currentVal !== '' && sel.value !== String(currentVal)) {
                groupCard.dataset.replacesIdx = '';
            }
        });
    }

    function reindexOptionGroups() {
        const groups = groupsContainer.querySelectorAll('.option-group-card');
        groups.forEach((groupCard, gIdx) => {
            groupCard.querySelector('.group-name-input').name = `option_groups[${gIdx}][nombre]`;
            groupCard.querySelector('.group-required-input').name = `option_groups[${gIdx}][requerido]`;
            const repSel = groupCard.querySelector('.group-replaces-select');
            if (repSel) repSel.name = `option_groups[${gIdx}][replaces_group_index]`;

            groupCard.querySelectorAll('.option-item-card').forEach((optCard, oIdx) => {
                optCard.querySelector('.opt-name-input').name = `option_groups[${gIdx}][options][${oIdx}][nombre]`;
                optCard.querySelector('.opt-price-input').name = `option_groups[${gIdx}][options][${oIdx}][precio_extra]`;

                optCard.querySelectorAll('.opt-ing-row').forEach((ingRow, iIdx) => {
                    ingRow.querySelector('.opt-ing-select').name = `option_groups[${gIdx}][options][${oIdx}][ingredients][${iIdx}][ingrediente_id]`;
                    ingRow.querySelector('.opt-ing-qty').name = `option_groups[${gIdx}][options][${oIdx}][ingredients][${iIdx}][cantidad_por_porcion]`;
                });
            });
        });
        refreshReplacesGroupDropdowns();
    }

    (INITIAL_OPTION_GROUPS || []).forEach(grp => {
        groupsContainer.appendChild(createOptionGroupCard(grp));
    });
    reindexOptionGroups();

    addOptionGroupBtn.addEventListener('click', () => {
        groupsContainer.appendChild(createOptionGroupCard({ requerido: true, options: [{}] }));
        reindexOptionGroups();
    });

    const applyTplBtn = document.getElementById('applyTemplateBtn');
    const cloneTplSel = document.getElementById('cloneTemplateSelect');
    if (applyTplBtn && cloneTplSel) {
        applyTplBtn.addEventListener('click', () => {
            const tplId = cloneTplSel.value;
            const tpl = (TEMPLATE_DISHES || []).find(d => String(d.id) === String(tplId));
            if (!tpl) {
                califitNotify('Selecciona primero un plato ya configurado para importar su fórmula.', 'warning', 'Seleccionar Plantilla');
                return;
            }

            tableBody.innerHTML = '';
            (tpl.items || []).forEach(item => {
                const clone = rowTemplate.content.cloneNode(true);
                const newRow = clone.querySelector('.ingredient-row');
                newRow.querySelector('.ingredient-select').value = String(item.ingrediente_id || '');
                newRow.querySelector('.quantity-input').value = item.cantidad_por_porcion ?? '';
                tableBody.appendChild(newRow);
                bindRowEvents(newRow);
            });
            reindexRows();

            groupsContainer.innerHTML = '';
            (tpl.option_groups || []).forEach(grp => {
                groupsContainer.appendChild(createOptionGroupCard(grp));
            });
            reindexOptionGroups();

            califitNotify(`Se copió la fórmula de '${tpl.nombre}'. Revisa los datos y presiona Guardar Fórmula de Receta.`, 'success', 'Fórmula Importada');
        });
    }

    document.getElementById('recipeForm').addEventListener('submit', function (e) {
        reindexRows();
        reindexOptionGroups();
        const baseCount = tableBody.querySelectorAll('.ingredient-row').length;
        const groupsCount = groupsContainer.querySelectorAll('.option-group-card').length;
        if (baseCount === 0 && groupsCount === 0) {
            e.preventDefault();
            califitNotify('Debes configurar al menos un ingrediente base o un grupo de opciones seleccionables.', 'warning', 'Fórmula Vacía');
        }
    });
});
</script>
@endpush
@endsection
