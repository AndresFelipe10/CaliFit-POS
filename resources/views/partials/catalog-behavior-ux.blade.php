@php
    $modeContext = $modeContext ?? 'product';
    $flagValFn = $flagValFn ?? fn (string $field, bool $default) => $default;
    $tipoId = $tipoId ?? 'tipo';
    $unidadId = $unidadId ?? 'unidad';
    $categorySelectId = $categorySelectId ?? '';
    $autoApplyDefaults = $autoApplyDefaults ?? true;
    $onTypeAppliedCallback = $onTypeAppliedCallback ?? '';
@endphp

<div class="catalog-ux-box card border rounded-4 bg-white shadow-xs mb-3 overflow-hidden" id="catalogBehaviorUxBox">
    <div class="card-header bg-light bg-opacity-75 border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small fw-bold text-dark">
            <i class="bi bi-magic text-success me-1"></i>
            ¿Cómo funciona y dónde se verá?
            <span class="text-muted fw-normal">
                {{ $modeContext === 'category' ? '(Elige qué tipo de productos agrupa esta categoría)' : '(Se configura automático según la categoría)' }}
            </span>
        </span>
        <button type="button" id="btnRestoreBehaviorDefaults" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar por tipo
        </button>
    </div>

    <div class="card-body p-3">
        {{-- Resumen visual con ícono real y canales activos --}}
        <div class="p-2.5 px-3 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span id="uxSelectedTypeIconWrap" class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: #e0f2fe; color: #0284c7;">
                    <i class="bi bi-egg-fried" id="uxSelectedTypeIcon"></i>
                </span>
                <span class="small fw-bold text-dark" id="uxSelectedTypeLabel">Plato (Con Receta)</span>
            </div>
            <div class="d-flex flex-wrap gap-1.5" id="uxSummaryPills"></div>
        </div>

        @if ($modeContext === 'product')
            <details id="uxBehaviorSelectorDetails" class="mb-2">
                <summary class="small fw-semibold text-primary cursor-pointer user-select-none mb-2" style="font-size: 0.8rem;">
                    <i class="bi bi-sliders me-1"></i>Cambiar tipo o personalizar reglas manualmente (opcional)
                </summary>
        @endif

        {{-- 5 Tarjetas claras con ícono propio (sin duplicar selects redundantes) --}}
        <div class="row row-cols-2 row-cols-md-5 g-2 mb-3">
            <div class="col">
                <button type="button"
                        class="btn w-100 h-100 text-start p-2.5 rounded-4 border-2 ux-type-card"
                        data-ux-tipo="plato"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #dcfce7; color: #15803d;">
                            <i class="bi bi-egg-fried"></i>
                        </span>
                        <i class="bi bi-check-circle-fill text-success ux-mode-check d-none"></i>
                    </div>
                    <div class="fw-bold text-dark small">Platos</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Con receta · Sin stock propio</div>
                </button>
            </div>
            <div class="col">
                <button type="button"
                        class="btn w-100 h-100 text-start p-2.5 rounded-4 border-2 ux-type-card"
                        data-ux-tipo="batido"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #cffafe; color: #0e7490;">
                            <i class="bi bi-cup-hot-fill"></i>
                        </span>
                        <i class="bi bi-check-circle-fill text-info ux-mode-check d-none"></i>
                    </div>
                    <div class="fw-bold text-dark small">Batidos</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Preparación con receta</div>
                </button>
            </div>
            <div class="col">
                <button type="button"
                        class="btn w-100 h-100 text-start p-2.5 rounded-4 border-2 ux-type-card"
                        data-ux-tipo="bebida"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #e0f2fe; color: #0284c7;">
                            <i class="bi bi-cup-straw"></i>
                        </span>
                        <i class="bi bi-check-circle-fill ux-mode-check d-none" style="color: #0284c7;"></i>
                    </div>
                    <div class="fw-bold text-dark small">Bebidas</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Venta directa · Con stock</div>
                </button>
            </div>
            <div class="col">
                <button type="button"
                        class="btn w-100 h-100 text-start p-2.5 rounded-4 border-2 ux-type-card"
                        data-ux-tipo="suplemento"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #ede9fe; color: #6d28d9;">
                            <i class="bi bi-capsule"></i>
                        </span>
                        <i class="bi bi-check-circle-fill ux-mode-check d-none" style="color: #6d28d9;"></i>
                    </div>
                    <div class="fw-bold text-dark small">Suplementos</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Venta directa · Con stock</div>
                </button>
            </div>
            <div class="col">
                <button type="button"
                        class="btn w-100 h-100 text-start p-2.5 rounded-4 border-2 ux-type-card"
                        data-ux-tipo="insumo"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #fef3c7; color: #b45309;">
                            <i class="bi bi-archive-fill"></i>
                        </span>
                        <i class="bi bi-check-circle-fill text-warning ux-mode-check d-none"></i>
                    </div>
                    <div class="fw-bold text-dark small">Insumos</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Solo Inventario y Recetas</div>
                </button>
            </div>
        </div>

        {{-- Sub-opción para Agua (bebida sin cobro de desechable) --}}
        <div id="uxAguaWrap" class="alert alert-light border rounded-3 py-2 px-3 mb-3 d-none">
            <div class="form-check form-switch mb-0 d-flex align-items-center justify-content-between ps-0">
                <div>
                    <label class="form-check-label small fw-bold text-dark cursor-pointer" for="uxAguaSwitch">
                        <i class="bi bi-droplet-fill text-info me-1"></i>¿Es Agua embotellada (sin recargo de empaque desechable)?
                    </label>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Se vende en Mesas, Mostrador y KOVA con stock propio sin sumar costo adicional de desechable.
                    </div>
                </div>
                <input class="form-check-input ms-3" type="checkbox" role="switch" id="uxAguaSwitch" style="width: 2.5em; height: 1.3em;">
            </div>
        </div>

        {{-- Sub-opción clara para Insumos sin bloqueo (condimentos como sal/aceite) --}}
        <div id="uxInsumoNoStockWrap" class="alert alert-light border rounded-3 py-2 px-3 mb-3 d-none">
            <div class="form-check form-switch mb-0 d-flex align-items-center justify-content-between ps-0">
                <div>
                    <label class="form-check-label small fw-bold text-dark cursor-pointer" for="uxCondimentoSinControl">
                        ¿Es condimento / insumo sin control de stock (ej. sal, aceite)?
                    </label>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Si lo activas, aparece en recetas pero <strong>nunca descuenta gramos ni bloquea ventas</strong> por falta de stock.
                    </div>
                </div>
                <input class="form-check-input ms-3" type="checkbox" role="switch" id="uxCondimentoSinControl" style="width: 2.5em; height: 1.3em;">
            </div>
        </div>

        {{-- Ajuste manual avanzado --}}
        <details class="mt-2">
            <summary class="small text-muted fw-semibold cursor-pointer user-select-none" style="font-size: 0.78rem;">
                <i class="bi bi-sliders me-1"></i>Ajuste manual por canal (Avanzado)
            </summary>
            <div class="row g-2 mt-2 pt-2 border-top">
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="controla_stock" name="controla_stock" value="1" {{ $flagValFn('controla_stock', false) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="controla_stock">Controla stock</label>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_mesas" name="visible_en_mesas" value="1" {{ $flagValFn('visible_en_mesas', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_mesas">Visible en Mesas</label>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_mostrador" name="visible_en_mostrador" value="1" {{ $flagValFn('visible_en_mostrador', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_mostrador">Visible en Mostrador</label>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_kova" name="visible_en_kova" value="1" {{ $flagValFn('visible_en_kova', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_kova">Visible en KOVA</label>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="usable_en_recetas" name="usable_en_recetas" value="1" {{ $flagValFn('usable_en_recetas', false) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="usable_en_recetas">Usable en Recetas</label>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="descuenta_en_receta" name="descuenta_en_receta" value="1" {{ $flagValFn('descuenta_en_receta', false) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="descuenta_en_receta">Descuenta en Receta</label>
                    </div>
                </div>
            </div>
        </details>

        @if ($modeContext === 'product')
            </details>
        @endif
    </div>
</div>

@once
@push('scripts')
<script>
window.initCatalogBehaviorUX = function (opts) {
    const tipoEl = document.getElementById(opts.tipoId);
    const unidadEl = document.getElementById(opts.unidadId);
    const catEl = opts.categorySelectId ? document.getElementById(opts.categorySelectId) : null;
    if (!tipoEl) return;

    const DEFAULTS = {
        plato: { controla_stock: false, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false, unidad: 'unidad' },
        batido: { controla_stock: false, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false, unidad: 'unidad' },
        bebida: { controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false, unidad: 'unidad' },
        agua: { controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false, unidad: 'unidad' },
        suplemento: { controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false, unidad: 'unidad' },
        insumo: { controla_stock: true, visible_en_mesas: false, visible_en_mostrador: false, visible_en_kova: false, usable_en_recetas: true, descuenta_en_receta: true, unidad: 'g' }
    };

    const TYPE_META = {
        plato: { icon: 'bi-egg-fried', bg: '#dcfce7', color: '#15803d', label: 'Platos (Con Receta)' },
        batido: { icon: 'bi-cup-hot-fill', bg: '#cffafe', color: '#0e7490', label: 'Batidos / Prep. (Con Receta)' },
        bebida: { icon: 'bi-cup-straw', bg: '#e0f2fe', color: '#0284c7', label: 'Bebidas (Venta Directa · Con Stock)' },
        agua: { icon: 'bi-droplet-fill', bg: '#e0f2fe', color: '#0284c7', label: 'Aguas (Venta Directa · Con Stock)' },
        suplemento: { icon: 'bi-capsule', bg: '#ede9fe', color: '#6d28d9', label: 'Suplementos (Venta Directa · Con Stock)' },
        insumo: { icon: 'bi-archive-fill', bg: '#fef3c7', color: '#b45309', label: 'Insumos / Materia Prima' }
    };

    const flagIds = ['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'];
    const cards = Array.from(document.querySelectorAll('.ux-type-card'));
    const condWrap = document.getElementById('uxInsumoNoStockWrap');
    const condSwitch = document.getElementById('uxCondimentoSinControl');
    const aguaWrap = document.getElementById('uxAguaWrap');
    const aguaSwitch = document.getElementById('uxAguaSwitch');
    const summaryEl = document.getElementById('uxSummaryPills');
    const btnRestore = document.getElementById('btnRestoreBehaviorDefaults');
    const advDetails = document.getElementById('uxBehaviorSelectorDetails');
    const typeIconEl = document.getElementById('uxSelectedTypeIcon');
    const typeIconWrap = document.getElementById('uxSelectedTypeIconWrap');
    const typeLabelEl = document.getElementById('uxSelectedTypeLabel');

    function getFlag(id) {
        const el = document.getElementById(id);
        return Boolean(el && el.checked);
    }

    function applyFlags(cfg) {
        flagIds.forEach(k => {
            const el = document.getElementById(k);
            if (el && cfg[k] !== undefined) el.checked = !!cfg[k];
        });
    }

    function renderSummary() {
        const t = tipoEl.value || 'plato';
        const activeCardKey = t === 'agua' ? 'bebida' : t;

        cards.forEach(card => {
            const cTipo = card.dataset.uxTipo;
            const active = cTipo === activeCardKey;
            card.classList.remove('border-success', 'border-info', 'border-primary', 'border-warning', 'bg-success-subtle', 'bg-info-subtle', 'bg-warning-subtle', 'bg-light');
            card.style.borderColor = '';
            card.style.backgroundColor = '';
            const chk = card.querySelector('.ux-mode-check');
            if (active) {
                const m = TYPE_META[cTipo] || TYPE_META.plato;
                card.style.borderColor = m.color;
                card.style.backgroundColor = m.bg;
                if (chk) chk.classList.remove('d-none');
            } else {
                card.classList.add('border-light-subtle', 'bg-light');
                if (chk) chk.classList.add('d-none');
            }
        });

        const meta = TYPE_META[t] || TYPE_META.plato;
        if (typeIconEl) typeIconEl.className = `bi ${meta.icon}`;
        if (typeIconWrap) {
            typeIconWrap.style.backgroundColor = meta.bg;
            typeIconWrap.style.color = meta.color;
        }
        if (typeLabelEl) typeLabelEl.textContent = meta.label;

        const isInsumo = t === 'insumo';
        if (condWrap) condWrap.classList.toggle('d-none', !isInsumo);
        if (condSwitch) {
            condSwitch.checked = isInsumo && !getFlag('controla_stock');
        }

        const isBebida = t === 'bebida' || t === 'agua';
        if (aguaWrap) aguaWrap.classList.toggle('d-none', !isBebida);
        if (aguaSwitch) aguaSwitch.checked = t === 'agua';

        const enMesas = getFlag('visible_en_mesas');
        const enMostr = getFlag('visible_en_mostrador');
        const enKova = getFlag('visible_en_kova');
        const ctrlStock = getFlag('controla_stock');
        const usableRec = getFlag('usable_en_recetas');
        const descRec = getFlag('descuenta_en_receta');

        const pills = [];
        const canales = [];
        if (enMesas) canales.push('Mesas');
        if (enMostr) canales.push('Mostrador');
        if (enKova) canales.push('KOVA');

        if (canales.length > 0) {
            pills.push(`<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1"><i class="bi bi-shop me-1"></i>Visible en: ${canales.join(' · ')}</span>`);
        } else {
            pills.push(`<span class="badge bg-dark text-white rounded-pill px-2.5 py-1"><i class="bi bi-eye-slash me-1"></i>Oculto en Mesas, Mostrador y KOVA</span>`);
        }

        if (ctrlStock && !usableRec) {
            pills.push(`<span class="badge rounded-pill px-2.5 py-1 border" style="background:#e0f2fe;color:#0284c7;border-color:#bae6fd !important;"><i class="bi bi-box-seam me-1"></i>Visible en Inventario (Controla stock)</span>`);
        } else if (ctrlStock && usableRec) {
            pills.push(`<span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2.5 py-1"><i class="bi bi-box-seam me-1"></i>Solo Inventario (Descuenta en recetas)</span>`);
        } else if (usableRec && !ctrlStock) {
            pills.push(`<span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2.5 py-1"><i class="bi bi-journal-check me-1"></i>Insumo en Recetas sin bloqueo de stock</span>`);
        } else {
            pills.push(`<span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1"><i class="bi bi-diagram-3 me-1"></i>No va a Inventario directo (Descuenta por Receta)</span>`);
        }

        if (usableRec) {
            pills.push(`<span class="badge bg-secondary-subtle text-dark border rounded-pill px-2.5 py-1">${descRec ? 'Descuenta gramos/ml/und al vender' : 'Ingrediente sin descuento'}</span>`);
        }

        if (summaryEl) summaryEl.innerHTML = pills.join('');
        if (typeof opts.onSync === 'function') opts.onSync();
    }

    function applyDefaultsForCurrentType() {
        const cfg = DEFAULTS[tipoEl.value] || DEFAULTS.plato;
        applyFlags(cfg);
        if (unidadEl && cfg.unidad && (tipoEl.value !== 'insumo' || !unidadEl.value)) {
            unidadEl.value = cfg.unidad;
        }
        renderSummary();
        if (typeof opts.onTypeChange === 'function') opts.onTypeChange(tipoEl.value);
    }

    cards.forEach(card => {
        card.addEventListener('click', () => {
            const t = card.dataset.uxTipo || 'plato';
            tipoEl.value = t;
            if (unidadEl) {
                if (t === 'insumo' && unidadEl.value === 'unidad') unidadEl.value = 'g';
                if (t !== 'insumo' && !['unidad', 'ml', 'l'].includes(unidadEl.value)) unidadEl.value = 'unidad';
            }
            applyDefaultsForCurrentType();
        });
    });

    if (aguaSwitch) {
        aguaSwitch.addEventListener('change', () => {
            tipoEl.value = aguaSwitch.checked ? 'agua' : 'bebida';
            renderSummary();
            if (typeof opts.onTypeChange === 'function') opts.onTypeChange(tipoEl.value);
        });
    }

    if (condSwitch) {
        condSwitch.addEventListener('change', () => {
            const sinControl = condSwitch.checked;
            applyFlags({
                controla_stock: !sinControl,
                usable_en_recetas: true,
                descuenta_en_receta: !sinControl,
                visible_en_mesas: false,
                visible_en_mostrador: false,
                visible_en_kova: false
            });
            renderSummary();
        });
    }

    flagIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', renderSummary);
    });

    tipoEl.addEventListener('change', () => {
        if (opts.autoApplyOnTypeChange !== false) {
            applyDefaultsForCurrentType();
        } else {
            renderSummary();
        }
    });

    if (btnRestore) {
        btnRestore.addEventListener('click', applyDefaultsForCurrentType);
    }

    if (catEl) {
        const syncAdvOpen = () => {
            if (advDetails) {
                advDetails.open = !catEl.value;
            }
        };
        catEl.addEventListener('change', () => {
            syncAdvOpen();
            const opt = catEl.options[catEl.selectedIndex];
            if (!opt || !opt.value) {
                renderSummary();
                return;
            }
            if (opt.dataset.tipo) tipoEl.value = opt.dataset.tipo;
            if (opt.dataset.unidad && unidadEl) unidadEl.value = opt.dataset.unidad;
            applyFlags({
                controla_stock: opt.dataset.controla_stock === '1',
                visible_en_mesas: opt.dataset.visible_en_mesas === '1',
                visible_en_mostrador: opt.dataset.visible_en_mostrador === '1',
                visible_en_kova: opt.dataset.visible_en_kova === '1',
                usable_en_recetas: opt.dataset.usable_en_recetas === '1',
                descuenta_en_receta: opt.dataset.descuenta_en_receta === '1',
            });
            renderSummary();
            if (typeof opts.onTypeChange === 'function') opts.onTypeChange(tipoEl.value);
        });
        syncAdvOpen();
    }

    renderSummary();
};
</script>
@endpush
@endonce
