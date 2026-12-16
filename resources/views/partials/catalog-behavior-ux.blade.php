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
            ¿Cómo funciona y dónde se verá? <span class="text-muted fw-normal">(Elige una opción rápida)</span>
        </span>
        <button type="button" id="btnRestoreBehaviorDefaults" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar por tipo
        </button>
    </div>

    <div class="card-body p-3">
        {{-- 3 Tarjetas visuales de modo --}}
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <button type="button"
                        class="btn w-100 h-100 text-start p-3 rounded-4 border-2 ux-mode-card"
                        data-ux-mode="menu_receta"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="fw-bold text-dark small"><i class="bi bi-egg-fried text-success me-1"></i> Platos y Batidos (Con Receta)</span>
                        <i class="bi bi-check-circle-fill text-success ux-mode-check d-none"></i>
                    </div>
                    <div class="text-muted" style="font-size: 0.73rem; line-height: 1.35;">
                        Se ve en <strong>Mesas, Mostrador y KOVA</strong>. <strong>NO</strong> controla stock propio ni sale en Inventario (descuenta sus ingredientes).
                    </div>
                </button>
            </div>
            <div class="col-md-4">
                <button type="button"
                        class="btn w-100 h-100 text-start p-3 rounded-4 border-2 ux-mode-card"
                        data-ux-mode="venta_stock"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="fw-bold text-dark small"><i class="bi bi-cup-straw text-primary me-1"></i> Bebidas y Suplementos (Con Stock)</span>
                        <i class="bi bi-check-circle-fill text-primary ux-mode-check d-none"></i>
                    </div>
                    <div class="text-muted" style="font-size: 0.73rem; line-height: 1.35;">
                        Se ve en <strong>Mesas, Mostrador, KOVA e Inventario</strong>. Controla existencias físicas por unidad al vender.
                    </div>
                </button>
            </div>
            <div class="col-md-4">
                <button type="button"
                        class="btn w-100 h-100 text-start p-3 rounded-4 border-2 ux-mode-card"
                        data-ux-mode="solo_inventario"
                        style="transition: all 0.15s ease;">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="fw-bold text-dark small"><i class="bi bi-archive text-warning me-1"></i> Solo Inventario / Insumo</span>
                        <i class="bi bi-check-circle-fill text-warning ux-mode-check d-none"></i>
                    </div>
                    <div class="text-muted" style="font-size: 0.73rem; line-height: 1.35;">
                        <strong>NO se ve en Mesas ni KOVA</strong>. Solo vive en Inventario y sirve como ingrediente para armar recetas.
                    </div>
                </button>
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

        {{-- Resumen en Tiempo Real en lenguaje cotidiano --}}
        <div class="p-2.5 px-3 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <span class="small fw-semibold text-secondary"><i class="bi bi-eye me-1"></i>Resumen automático:</span>
            <div class="d-flex flex-wrap gap-1.5" id="uxSummaryPills"></div>
        </div>

        {{-- Ajuste manual avanzado (colapsado para no enredar al usuario) --}}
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

    const flagIds = ['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'];
    const cards = Array.from(document.querySelectorAll('.ux-mode-card'));
    const condWrap = document.getElementById('uxInsumoNoStockWrap');
    const condSwitch = document.getElementById('uxCondimentoSinControl');
    const summaryEl = document.getElementById('uxSummaryPills');
    const btnRestore = document.getElementById('btnRestoreBehaviorDefaults');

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

    function inferCurrentMode() {
        const t = tipoEl.value;
        const visVentas = getFlag('visible_en_mesas') || getFlag('visible_en_mostrador') || getFlag('visible_en_kova');
        if (t === 'insumo' || (!visVentas && getFlag('usable_en_recetas'))) {
            return 'solo_inventario';
        }
        if (getFlag('controla_stock') || ['bebida', 'agua', 'suplemento'].includes(t)) {
            return 'venta_stock';
        }
        return 'menu_receta';
    }

    function renderSummary() {
        const mode = inferCurrentMode();
        const borderColors = {
            menu_receta: ['border-success', 'bg-success-subtle'],
            venta_stock: ['border-primary', 'bg-primary-subtle'],
            solo_inventario: ['border-warning', 'bg-warning-subtle']
        };

        cards.forEach(card => {
            const cMode = card.dataset.uxMode;
            const active = cMode === mode;
            card.classList.remove('border-success', 'border-primary', 'border-warning', 'bg-success-subtle', 'bg-primary-subtle', 'bg-warning-subtle', 'bg-light');
            const chk = card.querySelector('.ux-mode-check');
            if (active) {
                const cls = borderColors[cMode] || ['border-success', 'bg-success-subtle'];
                card.classList.add(cls[0], cls[1]);
                card.classList.remove('border-light-subtle');
                if (chk) chk.classList.remove('d-none');
            } else {
                card.classList.add('border-light-subtle', 'bg-light');
                if (chk) chk.classList.add('d-none');
            }
        });

        const isInsumo = mode === 'solo_inventario';
        if (condWrap) condWrap.classList.toggle('d-none', !isInsumo);
        if (condSwitch) {
            condSwitch.checked = isInsumo && !getFlag('controla_stock');
        }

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
            pills.push(`<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1"><i class="bi bi-box-seam me-1"></i>Visible en Inventario (Controla stock)</span>`);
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
            const m = card.dataset.uxMode;
            if (m === 'menu_receta') {
                if (!['plato', 'batido'].includes(tipoEl.value)) tipoEl.value = 'plato';
                if (unidadEl) unidadEl.value = 'unidad';
            } else if (m === 'venta_stock') {
                if (!['bebida', 'agua', 'suplemento'].includes(tipoEl.value)) tipoEl.value = 'bebida';
                if (unidadEl) unidadEl.value = 'unidad';
            } else if (m === 'solo_inventario') {
                tipoEl.value = 'insumo';
                if (unidadEl && unidadEl.value === 'unidad') unidadEl.value = 'g';
            }
            applyDefaultsForCurrentType();
        });
    });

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

    if (catEl && opts.isCreate) {
        catEl.addEventListener('change', () => {
            const opt = catEl.options[catEl.selectedIndex];
            if (!opt || !opt.value) return;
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
    }

    renderSummary();
};
</script>
@endpush
@endonce
