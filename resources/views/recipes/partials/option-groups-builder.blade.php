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

@if (!empty($showTemplatePicker) && !empty($templateDishes) && count($templateDishes) > 0)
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

<hr class="my-4">
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold text-dark mb-0">
            <i class="bi bi-list-check me-2" style="color: #10B981;"></i>Opciones Seleccionables del Plato (Sub-Recetas)
        </h5>
        <small class="text-muted">
            Ej: Grupo <strong>Proteína</strong> (Res, Pollo, Cerdo), Grupo <strong>Grano</strong> (Frijoles, Lentejas), Grupo <strong>Agranda Tu Proteína</strong> (enlazado para reemplazar a Proteína y solo agrandar la elegida).
        </small>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="addOptionGroupBtn">
        <i class="bi bi-plus-circle me-1"></i> Agregar Grupo de Opciones
    </button>
</div>

<div id="optionGroupsContainer" class="vstack gap-3 mb-4">
    {{-- Renderizado dinámico de grupos y opciones --}}
</div>

@once
@push('scripts')
<script>
window.initRecipeOptionGroupsBuilder = function (cfg) {
    const INSUMOS_LIST = cfg.insumosList || [];
    const INITIAL_OPTION_GROUPS = cfg.initialOptionGroups || [];
    const TEMPLATE_DISHES = cfg.templateDishes || [];
    const groupsContainer = document.getElementById('optionGroupsContainer');
    const addOptionGroupBtn = document.getElementById('addOptionGroupBtn');
    const tableBody = document.getElementById(cfg.tableBodyId);
    const formEl = document.getElementById(cfg.formId);
    if (!groupsContainer || !addOptionGroupBtn) return;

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
                    <input type="text" class="form-control form-control-sm opt-name-input" placeholder="Ej: Pechuga de Pollo / Frijoles / Res" value="${escapeHtml(optData.nombre || '')}" required>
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
                if (typeof califitNotify === 'function') {
                    califitNotify('Cada grupo debe tener al menos una opción. Puedes eliminar el grupo completo si no lo necesitas.', 'warning', 'Opción Requerida');
                } else {
                    alert('Cada grupo debe tener al menos una opción.');
                }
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
                    <input type="text" class="form-control form-control-sm group-name-input" placeholder="Ej: Proteína / Grano / Agranda Tu Proteína" value="${escapeHtml(groupData.nombre || '')}" required>
                </div>
                <div class="col-md-3 pt-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input group-required-input" type="checkbox" value="1" ${checkedAttr}>
                        <label class="form-check-label small fw-semibold text-dark">Obligatorio al vender</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-dark mb-1" title="Si este grupo agranda o reemplaza a otro (ej. Agrandado reemplaza Proteína), solo permite agrandar la proteína elegida y no descuenta doble">¿Agrandado / reemplaza a?</label>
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

        card.querySelector('.group-name-input').addEventListener('input', refreshReplacesGroupDropdowns);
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
        if (typeof cfg.onGroupsChanged === 'function') cfg.onGroupsChanged();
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
    if (applyTplBtn && cloneTplSel && tableBody) {
        applyTplBtn.addEventListener('click', () => {
            const tplId = cloneTplSel.value;
            const tpl = (TEMPLATE_DISHES || []).find(d => String(d.id) === String(tplId));
            if (!tpl) {
                if (typeof califitNotify === 'function') {
                    califitNotify('Selecciona primero un plato ya configurado para importar su fórmula.', 'warning', 'Seleccionar Plantilla');
                }
                return;
            }

            if (typeof cfg.applyTemplateItems === 'function') {
                cfg.applyTemplateItems(tpl.items || []);
            }

            groupsContainer.innerHTML = '';
            (tpl.option_groups || []).forEach(grp => {
                groupsContainer.appendChild(createOptionGroupCard(grp));
            });
            reindexOptionGroups();

            if (typeof califitNotify === 'function') {
                califitNotify(`Se copió la fórmula de '${tpl.nombre}'. Revisa los datos y guarda la receta.`, 'success', 'Fórmula Importada');
            }
        });
    }

    if (formEl) {
        formEl.addEventListener('submit', function () {
            reindexOptionGroups();
        });
    }

    return {
        reindex: reindexOptionGroups,
        getGroupCount: () => groupsContainer.querySelectorAll('.option-group-card').length,
    };
};
</script>
@endpush
@endonce
