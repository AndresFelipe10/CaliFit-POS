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
                        'compatible_base_option_ids' => $o->getAttribute('compatible_base_option_ids') ?? [],
                        'compatible_base_option_names' => $o->getAttribute('compatible_base_option_names') ?? [],
                    ];
                })->values()->all();

                return [
                    'id' => (int) $g->id,
                    'nombre' => (string) $g->nombre,
                    'requerido' => (bool) $g->requerido,
                    'replaces_group_id' => $g->replaces_group_id ? (int) $g->replaces_group_id : null,
                    'replaces_group_title' => $g->getAttribute('replaces_group_title'),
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
        box.dataset.replacesGroupId = group.replaces_group_id ? String(group.replaces_group_id) : '';

        const reqBadge = group.requerido
            ? '<span class="badge bg-danger-subtle text-danger ms-1" style="font-size: 0.68rem;">Obligatorio</span>'
            : '<span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 0.68rem;">Opcional</span>';
        const repBadge = group.replaces_group_id
            ? `<span class="badge bg-info-subtle text-info border border-info-subtle ms-1" style="font-size: 0.66rem;">Reemplaza ${esc(group.replaces_group_title || 'base')}</span>`
            : '';

        let html = `<div class="small fw-semibold text-dark mb-1">${esc(group.nombre)} ${reqBadge}${repBadge}</div><div class="text-muted mb-1 d-none compat-hint-line" style="font-size: 0.71rem;"></div><div class="d-flex flex-wrap gap-1">`;

        const noneId = `${radioPrefix}_opt_${group.id}_none`;
        const noneChecked = !group.requerido ? 'checked' : '';
        html += `
            <input type="radio" class="btn-check restaurant-opt-radio" name="${radioPrefix}_opt_group_${group.id}" id="${noneId}" value="__NONE__" data-no-deseo="1" data-group-name="${esc(group.nombre)}" ${noneChecked}>
            <label class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-0" style="font-size: 0.78rem;" for="${noneId}">No deseo elegir</label>
        `;

        group.options.forEach((opt, idx) => {
            const inputId = `${radioPrefix}_opt_${group.id}_${opt.id}`;
            const extra = parseFloat(opt.precio_extra || 0);
            const extraText = extra > 0 ? ` (+$${Number(extra).toLocaleString('es-CO')})` : '';
            const checkedAttr = (group.requerido && group.options.length === 1 && idx === 0) ? 'checked' : '';
            const compatIdsJson = JSON.stringify(opt.compatible_base_option_ids || []);
            html += `
                <input type="radio" class="btn-check restaurant-opt-radio" name="${radioPrefix}_opt_group_${group.id}" id="${inputId}"
                    value="${opt.id}" data-group-name="${esc(group.nombre)}"
                    data-option-name="${esc(opt.nombre)}" data-extra-price="${extra}"
                    data-compat-ids="${esc(compatIdsJson)}" ${checkedAttr}>
                <label class="btn btn-outline-success btn-sm rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.78rem;" for="${inputId}">
                    ${esc(opt.nombre)}${extraText}
                </label>
            `;
        });

        html += '</div>';
        box.innerHTML = html;
        container.appendChild(box);
    });

    const syncCompatibility = () => {
        const selectedByGroup = {};
        container.querySelectorAll('.restaurant-option-group-box').forEach(box => {
            const chk = box.querySelector('input[type="radio"]:checked');
            selectedByGroup[String(box.dataset.groupId)] = chk && chk.value && chk.value !== '__NONE__' ? {
                id: Number(chk.value),
                name: chk.dataset.optionName || ''
            } : null;
        });

        container.querySelectorAll('.restaurant-option-group-box').forEach(box => {
            const baseGrpId = box.dataset.replacesGroupId;
            if (!baseGrpId) return;
            const chosenBase = selectedByGroup[String(baseGrpId)] || null;
            const hintEl = box.querySelector('.compat-hint-line');
            const noneInput = box.querySelector('input[type="radio"][value="__NONE__"]');

            let hasRestricted = false;
            box.querySelectorAll('.restaurant-opt-radio').forEach(inp => {
                if (!inp.value || inp.value === '__NONE__') return;
                let compatIds = [];
                try { compatIds = JSON.parse(inp.dataset.compatIds || '[]'); } catch (e) { compatIds = []; }
                const lbl = box.querySelector(`label[for="${inp.id}"]`);
                if (compatIds.length > 0 && chosenBase) {
                    hasRestricted = true;
                    const allowed = compatIds.includes(chosenBase.id);
                    inp.disabled = !allowed;
                    if (lbl) {
                        lbl.classList.toggle('opacity-25', !allowed);
                        lbl.classList.toggle('text-decoration-line-through', !allowed);
                    }
                    if (!allowed && inp.checked) {
                        inp.checked = false;
                        if (noneInput) noneInput.checked = true;
                    }
                } else {
                    inp.disabled = false;
                    if (lbl) {
                        lbl.classList.remove('opacity-25', 'text-decoration-line-through');
                    }
                }
            });

            if (hintEl) {
                if (hasRestricted && chosenBase) {
                    hintEl.textContent = `Solo puedes agrandar la opción elegida (${chosenBase.name}).`;
                    hintEl.classList.remove('d-none');
                } else {
                    hintEl.classList.add('d-none');
                }
            }
        });
    };

    container.querySelectorAll('.restaurant-opt-radio').forEach(inp => {
        inp.addEventListener('change', () => {
            syncCompatibility();
            if (window.CALIFIT_STAGE_UX && typeof window.CALIFIT_STAGE_UX.syncSelectedCard === 'function') {
                window.CALIFIT_STAGE_UX.syncSelectedCard(radioPrefix);
            }
        });
    });
    syncCompatibility();
    if (window.CALIFIT_STAGE_UX && typeof window.CALIFIT_STAGE_UX.syncSelectedCard === 'function') {
        window.CALIFIT_STAGE_UX.syncSelectedCard(radioPrefix);
    }
};

window.collectDishOptionGroupsSelection = function (containerId) {
    const container = document.getElementById(containerId);
    if (!container || container.classList.contains('d-none')) {
        return { ok: true, options: [], optionIds: [], labels: [], skipNotes: [], skipNote: '', unitExtraPrice: 0 };
    }

    const selected = [];
    const optionIds = [];
    const labels = [];
    const skipNotes = [];
    let unitExtraPrice = 0;
    let missingGroup = null;

    container.querySelectorAll('.restaurant-option-group-box').forEach(box => {
        box.classList.remove('border-danger');
        const required = box.dataset.required === '1';
        const checked = box.querySelector('input[type="radio"]:checked');
        const isSkip = Boolean(checked && checked.value === '__NONE__');

        if (required && (!checked || !checked.value)) {
            if (!missingGroup) missingGroup = box.dataset.groupName;
            box.classList.add('border-danger');
        } else if (isSkip) {
            if (required && !box.dataset.replacesGroupId) {
                const grpShort = String(box.dataset.groupName || '').replace(/^elige\s+(?:tu\s+)?/i, '').trim() || box.dataset.groupName;
                const labelTxt = `${grpShort}: No deseo elegir`;
                skipNotes.push(labelTxt);
                labels.push(labelTxt);
            }
        } else if (checked && checked.value) {
            const optId = parseInt(checked.value, 10);
            const optName = checked.dataset.optionName || '';
            const extraPrice = parseFloat(checked.dataset.extraPrice || 0);
            unitExtraPrice += extraPrice;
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
            califitNotify(`Debes seleccionar una opción (o "No deseo elegir") en: ${missingGroup}`, 'warning', 'Opción Obligatoria');
        } else {
            alert(`Debes seleccionar una opción en: ${missingGroup}`);
        }
        return { ok: false, options: [], optionIds: [], labels: [], skipNotes: [], skipNote: '', unitExtraPrice: 0 };
    }

    return { ok: true, options: selected, optionIds, labels, skipNotes, skipNote: skipNotes.join(' · '), unitExtraPrice };
};

window.clearDishOptionGroupsUI = function (containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '';
    container.classList.add('d-none');
};

window.CALIFIT_STAGE_UX = window.CALIFIT_STAGE_UX || {
    _addSelectorMap: {
        openTable: '.open-table-add-qty',
        batch: '.batch-add-qty',
        dispatch: '.dispatch-add-qty'
    },

    _counts: {
        openTable: 0,
        batch: 0,
        dispatch: 0
    },

    adjustQty(prefix, delta) {
        const inp = document.getElementById(`${prefix}ProductQty`);
        if (!inp) return;
        const next = Math.max(1, (parseInt(inp.value, 10) || 1) + delta);
        inp.value = String(next);
        this.syncSelectedCard(prefix);
    },

    syncSelectedCard(prefix) {
        const sel = document.getElementById(`${prefix}ProductSelect`);
        const card = document.getElementById(`${prefix}SelectedConfigCard`);
        const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
        const hasSelection = Boolean(sel && sel.value && opt && opt.value);

        if (card) {
            card.classList.toggle('d-none', !hasSelection);
        }

        if (hasSelection) {
            const name = opt.dataset.name || opt.text.split(' - ')[0].trim();
            const basePrice = parseFloat(opt.dataset.price || 0) || 0;
            const qty = Math.max(1, parseFloat(document.getElementById(`${prefix}ProductQty`)?.value || 1) || 1);

            let optExtra = 0;
            const optBox = document.getElementById(`${prefix}OptionsSection`);
            if (optBox && !optBox.classList.contains('d-none')) {
                optBox.querySelectorAll('input[type="radio"]:checked').forEach(r => {
                    if (r.value && r.value !== '__NONE__') {
                        optExtra += parseFloat(r.dataset.extraPrice || 0) || 0;
                    }
                });
            }

            let addExtra = 0;
            const addSel = this._addSelectorMap[prefix];
            if (addSel) {
                document.querySelectorAll(addSel).forEach(el => {
                    const q = parseInt(el.textContent, 10) || 0;
                    const p = parseFloat(el.dataset.price || 0) || 0;
                    if (q > 0 && p > 0) addExtra += q * p;
                    const row = el.closest('.stage-addition-row');
                    if (row) {
                        row.classList.toggle('border-success', q > 0);
                        row.classList.toggle('bg-success-subtle', q > 0);
                        row.classList.toggle('bg-light', q === 0);
                    }
                });
            }

            const unitTotal = basePrice + optExtra + addExtra;
            const grandTotal = Math.round(unitTotal * qty);

            const titleEl = document.getElementById(`${prefix}ConfigDishTitle`);
            const priceEl = document.getElementById(`${prefix}ConfigDishBasePrice`);
            const btnPriceEl = document.getElementById(`${prefix}AddBtnLivePrice`);
            const btnNameEl = document.getElementById(`${prefix}AddBtnDishName`);
            if (titleEl) titleEl.textContent = name;
            if (priceEl) priceEl.textContent = '$' + Math.round(basePrice).toLocaleString('es-CO');
            if (btnNameEl) btnNameEl.textContent = name;
            if (btnPriceEl) btnPriceEl.textContent = '$' + grandTotal.toLocaleString('es-CO');
        }

        this.syncFooterBadge(prefix);
    },

    syncFooterBadge(prefix, explicitCount) {
        if (typeof explicitCount === 'number') {
            this._counts[prefix] = explicitCount;
        }
        const badgeEl = document.getElementById(`${prefix}StageFooterStatus`);
        if (!badgeEl) return;

        const sel = document.getElementById(`${prefix}ProductSelect`);
        const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
        const pendingName = (sel && sel.value && opt) ? (opt.dataset.name || opt.text.split(' - ')[0].trim()) : '';
        const count = this._counts[prefix] || 0;

        if (pendingName) {
            badgeEl.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning px-2.5 py-1.5 text-wrap text-start';
            badgeEl.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>"${pendingName}" seleccionado: pulsa <strong>+ Añadir</strong> antes de enviar`;
            return;
        }
        if (count > 0) {
            badgeEl.className = 'badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5';
            badgeEl.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>${count} producto(s) listos en la lista`;
            return;
        }
        badgeEl.className = 'badge bg-light text-secondary border px-2.5 py-1.5';
        badgeEl.textContent = prefix === 'openTable'
            ? 'Opcional: elige platos o abre la mesa directamente'
            : 'Selecciona productos a la izquierda y pulsa + Añadir';
    },

    guardBeforeSubmit(prefix, addBtnId, targetLabel) {
        const sel = document.getElementById(`${prefix}ProductSelect`);
        if (!sel || !sel.value) return true;

        const opt = sel.options[sel.selectedIndex];
        const prodName = (opt && (opt.dataset.name || opt.text.split(' - ')[0].trim())) || 'el plato seleccionado';

        if (typeof califitNotify === 'function') {
            califitNotify(
                `Tienes "${prodName}" seleccionado sin añadir a ${targetLabel}. Pulsa el botón verde "+ Añadir" primero o limpia el selector ("Cambiar").`,
                'warning',
                'Falta Añadir el Plato'
            );
        } else {
            alert(`Tienes "${prodName}" seleccionado sin añadir a ${targetLabel}. Pulsa "+ Añadir" primero.`);
        }

        const btn = document.getElementById(addBtnId);
        const card = document.getElementById(`${prefix}SelectedConfigCard`);
        if (card) {
            card.classList.add('border-warning', 'border-2', 'shadow');
            setTimeout(() => card.classList.remove('border-warning', 'border-2', 'shadow'), 2500);
        }
        if (btn) {
            btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            btn.classList.add('ring-2', 'btn-warning', 'text-dark');
            btn.classList.remove('btn-success');
            setTimeout(() => {
                btn.classList.remove('ring-2', 'btn-warning', 'text-dark');
                btn.classList.add('btn-success');
            }, 2200);
        }
        return false;
    }
};
</script>
