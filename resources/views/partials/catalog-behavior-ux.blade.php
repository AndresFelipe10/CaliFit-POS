@php
    $modeContext = $modeContext ?? 'category';
    $flagValFn = $flagValFn ?? fn (string $field, bool $default) => $default;
    $tipoId = $tipoId ?? 'cat_tipo';
    $unidadId = $unidadId ?? 'cat_unidad';
@endphp

<div class="catalog-ux-box card border rounded-4 bg-white shadow-xs mb-3 overflow-hidden" id="catalogBehaviorUxBox">
    <div class="card-header bg-light bg-opacity-75 border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small fw-bold text-dark">
            <i class="bi bi-magic text-success me-1"></i>
            ¿Cómo funciona y dónde se verá?
            <span class="text-muted fw-normal">(Plantilla sugerida y canales del menú)</span>
        </span>
        <button type="button" id="btnRestoreBehaviorDefaults" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar sugerido
        </button>
    </div>

    <div class="card-body p-3">
        {{-- Resumen visual con ícono real y canales activos --}}
        <div class="p-2.5 px-3 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span id="uxSelectedTypeIconWrap" class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: #dcfce7; color: #15803d;">
                    <i class="bi bi-egg-fried" id="uxSelectedTypeIcon"></i>
                </span>
                <span class="small fw-bold text-dark" id="uxSelectedTypeLabel">Menú de Platos (Por Receta)</span>
            </div>
            <div class="d-flex flex-wrap gap-1.5" id="uxSummaryPills"></div>
        </div>

        {{-- 4 Tarjetas limpias de secciones de menú (los Insumos viven en Productos / Inventario) --}}
        <label class="form-label small fw-semibold text-secondary mb-2">Estilo visual y regla sugerida para productos nuevos en esta categoría:</label>
        <div class="row row-cols-2 row-cols-md-4 g-2 mb-3">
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
                    <div class="fw-bold text-dark small">Ejecutivos / Platos</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Sugerido: Por Receta</div>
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
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Sugerido: Por Receta</div>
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
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Sugerido: Con Stock (editable por producto)</div>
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
                    <div class="fw-bold text-dark small">Suplementos / Venta Directa</div>
                    <div class="text-muted" style="font-size: 0.69rem; line-height: 1.25;">Sugerido: Con Stock Propio</div>
                </button>
            </div>
        </div>

        {{-- Sub-opción para Agua (bebida sin cobro de desechable) --}}
        <div id="uxAguaWrap" class="alert alert-light border rounded-3 py-2 px-3 mb-3 d-none">
            <div class="form-check form-switch mb-0 d-flex align-items-center justify-content-between ps-0">
                <div>
                    <label class="form-check-label small fw-bold text-dark cursor-pointer" for="uxAguaSwitch">
                        <i class="bi bi-droplet-fill text-info me-1"></i>¿Esta categoría agrupa Aguas embotelladas (sin recargo de empaque desechable)?
                    </label>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Al llevar para domicilio o para llevar, no sumará costo adicional de desechable.
                    </div>
                </div>
                <input class="form-check-input ms-3" type="checkbox" role="switch" id="uxAguaSwitch" style="width: 2.5em; height: 1.3em;">
            </div>
        </div>

        {{-- Canales donde se muestra esta categoría --}}
        <div class="p-2.5 bg-light rounded-3 border mb-2">
            <div class="small fw-semibold text-dark mb-2">
                <i class="bi bi-shop me-1 text-success"></i>¿Dónde aparece esta categoría en ventas?
            </div>
            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_mesas" name="visible_en_mesas" value="1" {{ $flagValFn('visible_en_mesas', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_mesas">Mesas</label>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_mostrador" name="visible_en_mostrador" value="1" {{ $flagValFn('visible_en_mostrador', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_mostrador">Mostrador POS</label>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="visible_en_kova" name="visible_en_kova" value="1" {{ $flagValFn('visible_en_kova', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="visible_en_kova">KOVA (Menú Digital)</label>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input cat-flag-input" type="checkbox" role="switch" id="controla_stock" name="controla_stock" value="1" {{ $flagValFn('controla_stock', false) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="controla_stock">Stock por defecto</label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Campos internos requeridos por backend --}}
        <input type="checkbox" class="d-none cat-flag-input" id="usable_en_recetas" name="usable_en_recetas" value="1" {{ $flagValFn('usable_en_recetas', false) ? 'checked' : '' }}>
        <input type="checkbox" class="d-none cat-flag-input" id="descuenta_en_receta" name="descuenta_en_receta" value="1" {{ $flagValFn('descuenta_en_receta', false) ? 'checked' : '' }}>
    </div>
</div>

@once
@push('scripts')
<script>
window.initCatalogBehaviorUX = function (opts) {
    const tipoEl = document.getElementById(opts.tipoId || 'cat_tipo');
    const unidadEl = document.getElementById(opts.unidadId || 'cat_unidad');
    if (!tipoEl) return;

    const flagIds = ['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'];
    const aguaSwitch = document.getElementById('uxAguaSwitch');
    const aguaWrap = document.getElementById('uxAguaWrap');
    const pillsBox = document.getElementById('uxSummaryPills');
    const cards = Array.from(document.querySelectorAll('.ux-type-card'));

    const TYPE_DEFAULTS = {
        plato: { unit: 'unidad', controla_stock: false, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false },
        batido: { unit: 'unidad', controla_stock: false, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false },
        bebida: { unit: 'unidad', controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false },
        agua: { unit: 'unidad', controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false },
        suplemento: { unit: 'unidad', controla_stock: true, visible_en_mesas: true, visible_en_mostrador: true, visible_en_kova: true, usable_en_recetas: false, descuenta_en_receta: false },
        insumo: { unit: 'g', controla_stock: true, visible_en_mesas: false, visible_en_mostrador: false, visible_en_kova: false, usable_en_recetas: true, descuenta_en_receta: true },
    };

    const TYPE_META = {
        plato: { label: 'Menú de Platos (Por Receta)', icon: 'bi-egg-fried', bg: '#dcfce7', color: '#15803d', border: '#10B981' },
        batido: { label: 'Menú de Batidos (Por Receta)', icon: 'bi-cup-hot-fill', bg: '#cffafe', color: '#0e7490', border: '#06b6d4' },
        bebida: { label: 'Menú de Bebidas', icon: 'bi-cup-straw', bg: '#e0f2fe', color: '#0284c7', border: '#0284c7' },
        agua: { label: 'Menú de Aguas (Sin desechable)', icon: 'bi-droplet-fill', bg: '#cffafe', color: '#0891b2', border: '#06b6d4' },
        suplemento: { label: 'Menú Venta Directa / Suplementos', icon: 'bi-capsule', bg: '#ede9fe', color: '#6d28d9', border: '#7c3aed' },
        insumo: { label: 'Insumos (Solo Inventario - Legado)', icon: 'bi-archive-fill', bg: '#fef3c7', color: '#b45309', border: '#f59e0b' },
    };

    function applyDefaultsFor(tipo) {
        const cfg = TYPE_DEFAULTS[tipo] || TYPE_DEFAULTS.plato;
        flagIds.forEach(fid => {
            const el = document.getElementById(fid);
            if (el) el.checked = !!cfg[fid];
        });
        if (unidadEl && cfg.unit) {
            unidadEl.value = cfg.unit;
        }
    }

    function refreshUI() {
        const tipo = tipoEl.value || 'plato';
        const cardKey = tipo === 'agua' ? 'bebida' : tipo;
        const meta = TYPE_META[tipo] || TYPE_META.plato;

        cards.forEach(btn => {
            const active = btn.getAttribute('data-ux-tipo') === cardKey;
            const bMeta = TYPE_META[btn.getAttribute('data-ux-tipo')] || TYPE_META.plato;
            btn.classList.toggle('bg-light', active);
            btn.classList.toggle('bg-white', !active);
            btn.style.borderColor = active ? bMeta.border : '#e2e8f0';
            btn.style.boxShadow = active ? '0 0 0 1px ' + bMeta.border : 'none';
            const chk = btn.querySelector('.ux-mode-check');
            if (chk) chk.classList.toggle('d-none', !active);
        });

        const headerIconWrap = document.getElementById('uxSelectedTypeIconWrap');
        const headerIcon = document.getElementById('uxSelectedTypeIcon');
        const headerLabel = document.getElementById('uxSelectedTypeLabel');
        if (headerIconWrap) {
            headerIconWrap.style.background = meta.bg;
            headerIconWrap.style.color = meta.color;
        }
        if (headerIcon) headerIcon.className = 'bi ' + meta.icon;
        if (headerLabel) headerLabel.textContent = meta.label;

        if (aguaWrap) {
            aguaWrap.classList.toggle('d-none', tipo !== 'bebida' && tipo !== 'agua');
        }
        if (aguaSwitch) {
            aguaSwitch.checked = tipo === 'agua';
        }

        if (pillsBox) {
            const checked = (fid) => !!document.getElementById(fid)?.checked;
            const pills = [];
            pills.push(checked('controla_stock')
                ? '<span class="badge bg-info-subtle text-dark border border-info-subtle rounded-pill px-2"><i class="bi bi-box-seam me-1"></i>Con Stock por defecto</span>'
                : '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2"><i class="bi bi-journal-check me-1"></i>Por Receta por defecto</span>');
            if (checked('visible_en_mesas')) pills.push('<span class="badge bg-success-subtle text-success rounded-pill px-2">Mesas</span>');
            if (checked('visible_en_mostrador')) pills.push('<span class="badge bg-success-subtle text-success rounded-pill px-2">Mostrador</span>');
            if (checked('visible_en_kova')) pills.push('<span class="badge bg-success-subtle text-success rounded-pill px-2">KOVA</span>');
            if (!checked('visible_en_mesas') && !checked('visible_en_mostrador') && !checked('visible_en_kova')) {
                pills.push('<span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">Oculta en ventas</span>');
            }
            pillsBox.innerHTML = pills.join('');
        }
    }

    cards.forEach(btn => {
        btn.addEventListener('click', () => {
            const targetTipo = btn.getAttribute('data-ux-tipo') || 'plato';
            tipoEl.value = targetTipo;
            applyDefaultsFor(targetTipo);
            refreshUI();
        });
    });

    if (aguaSwitch) {
        aguaSwitch.addEventListener('change', () => {
            tipoEl.value = aguaSwitch.checked ? 'agua' : 'bebida';
            refreshUI();
        });
    }

    document.querySelectorAll('.cat-flag-input').forEach(el => {
        el.addEventListener('change', refreshUI);
    });

    const btnRestore = document.getElementById('btnRestoreBehaviorDefaults');
    if (btnRestore) {
        btnRestore.addEventListener('click', () => {
            applyDefaultsFor(tipoEl.value || 'plato');
            refreshUI();
        });
    }

    if (opts.isCreate) {
        applyDefaultsFor(tipoEl.value || 'plato');
    }
    refreshUI();
};
</script>
@endpush
@endonce
