@php
    $productsOptionMap = [];
    if (isset($products)) {
        foreach ($products as $prod) {
            $groups = ($prod->optionGroups ?? collect())->map(function ($g) {
                $opts = ($g->options ?? collect())->filter(fn ($o) => $o->activo !== false)->map(function ($o) {
                    return [
                        'id' => (int) $o->id,
                        'nombre' => (string) $o->nombre,
                        'precio_extra' => (float) $o->precio_extra,
                    ];
                })->values()->all();

                return [
                    'id' => (int) $g->id,
                    'nombre' => (string) $g->nombre,
                    'requerido' => (bool) $g->requerido,
                    'options' => $opts,
                ];
            })->filter(fn ($g) => ! empty($g['options']))->values()->all();

            if (! empty($groups)) {
                $productsOptionMap[(string) $prod->id] = $groups;
            }
        }
    }
@endphp

<script>
window.CALIFIT_DISH_OPTIONS_MAP = @json($productsOptionMap);

window.renderDishOptionGroupsUI = function (containerId, productId, radioPrefix) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const groups = (window.CALIFIT_DISH_OPTIONS_MAP || {})[String(productId)] || [];
    container.innerHTML = '';

    if (!groups.length) {
        container.classList.add('d-none');
        return;
    }

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    container.classList.remove('d-none');

    const title = document.createElement('div');
    title.className = 'small fw-bold text-dark mb-2';
    title.innerHTML = '<i class="bi bi-list-check text-success me-1"></i>Opciones de este plato:';
    container.appendChild(title);

    groups.forEach(group => {
        const box = document.createElement('div');
        box.className = 'mb-2 p-2 rounded border bg-light bg-opacity-75 restaurant-option-group-box';
        box.dataset.groupId = group.id;
        box.dataset.groupName = group.nombre;
        box.dataset.required = group.requerido ? '1' : '0';

        const reqBadge = group.requerido
            ? '<span class="badge bg-danger-subtle text-danger ms-1" style="font-size: 0.68rem;">Obligatorio</span>'
            : '<span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 0.68rem;">Opcional</span>';

        let html = `<div class="small fw-semibold text-dark mb-1">${esc(group.nombre)} ${reqBadge}</div><div class="d-flex flex-wrap gap-1">`;

        if (!group.requerido) {
            const noneId = `${radioPrefix}_opt_${group.id}_none`;
            html += `
                <input type="radio" class="btn-check" name="${radioPrefix}_opt_group_${group.id}" id="${noneId}" value="" checked>
                <label class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-0" style="font-size: 0.78rem;" for="${noneId}">Ninguna</label>
            `;
        }

        group.options.forEach((opt, idx) => {
            const inputId = `${radioPrefix}_opt_${group.id}_${opt.id}`;
            const extra = parseFloat(opt.precio_extra || 0);
            const extraText = extra > 0 ? ` (+$${Number(extra).toLocaleString('es-CO')})` : '';
            const checkedAttr = (group.requerido && group.options.length === 1 && idx === 0) ? 'checked' : '';
            html += `
                <input type="radio" class="btn-check" name="${radioPrefix}_opt_group_${group.id}" id="${inputId}"
                    value="${opt.id}" data-group-name="${esc(group.nombre)}"
                    data-option-name="${esc(opt.nombre)}" data-extra-price="${extra}" ${checkedAttr}>
                <label class="btn btn-outline-success btn-sm rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.78rem;" for="${inputId}">
                    ${esc(opt.nombre)}${extraText}
                </label>
            `;
        });

        html += '</div>';
        box.innerHTML = html;
        container.appendChild(box);
    });
};

window.collectDishOptionGroupsSelection = function (containerId) {
    const container = document.getElementById(containerId);
    if (!container || container.classList.contains('d-none')) {
        return { ok: true, options: [], optionIds: [], labels: [] };
    }

    const selected = [];
    const optionIds = [];
    const labels = [];
    let missingGroup = null;

    container.querySelectorAll('.restaurant-option-group-box').forEach(box => {
        box.classList.remove('border-danger');
        const required = box.dataset.required === '1';
        const checked = box.querySelector('input[type="radio"]:checked');
        if (required && (!checked || !checked.value)) {
            if (!missingGroup) missingGroup = box.dataset.groupName;
            box.classList.add('border-danger');
        } else if (checked && checked.value) {
            const optId = parseInt(checked.value, 10);
            const optName = checked.dataset.optionName || '';
            const extraPrice = parseFloat(checked.dataset.extraPrice || 0);
            selected.push({
                option_id: optId,
                group_name: checked.dataset.groupName || box.dataset.groupName,
                option_name: optName,
                extra_price: extraPrice
            });
            optionIds.push(optId);
            labels.push(extraPrice > 0 ? `${optName} (+$${Number(extraPrice).toLocaleString('es-CO')})` : optName);
        }
    });

    if (missingGroup) {
        if (typeof califitNotify === 'function') {
            califitNotify(`Debes seleccionar una opción en: ${missingGroup}`, 'warning', 'Opción Obligatoria');
        } else {
            alert(`Debes seleccionar una opción en: ${missingGroup}`);
        }
        return { ok: false, options: [], optionIds: [], labels: [] };
    }

    return { ok: true, options: selected, optionIds, labels };
};

window.clearDishOptionGroupsUI = function (containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '';
    container.classList.add('d-none');
};
</script>
