@php
    $pickerPrefix = $prefix ?? 'picker';
    $pickerProducts = $products ?? collect();
    $pickerCategories = ($categories ?? $pickerProducts->pluck('category')->filter()->unique('id')->sortBy('name')->values());
    $pickerOnChange = $onChangeFn ?? '';
    $pickerPlaceholder = $placeholder ?? 'Buscar producto, plato, batido o categoría...';
@endphp

<div class="califit-product-picker border rounded-3 p-2.5 bg-light bg-opacity-50"
     data-picker-prefix="{{ $pickerPrefix }}"
     data-on-change="{{ $pickerOnChange }}">

    {{-- Buscador + selector compacto sincronizado --}}
    <div class="row g-2 mb-2 align-items-center">
        <div class="col-md-7">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search"></i></span>
                <input type="text"
                       id="{{ $prefix }}ProductSearch"
                       class="form-control border-start-0 ps-0"
                       placeholder="{{ $pickerPlaceholder }}"
                       oninput="window.CALIFIT_PICKER.filter('{{ $pickerPrefix }}')"
                       autocomplete="off">
                <button type="button"
                        class="btn btn-outline-secondary"
                        onclick="window.CALIFIT_PICKER.clear('{{ $pickerPrefix }}')"
                        title="Limpiar búsqueda y filtros">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>
        <div class="col-md-5">
            <select id="{{ $pickerPrefix }}ProductSelect"
                    class="form-select form-select-sm"
                    aria-label="Lista rápida de productos"
                    onchange="window.CALIFIT_PICKER.onSelectChanged('{{ $pickerPrefix }}')">
                <option value="">-- Lista rápida ({{ $pickerProducts->count() }}) --</option>
                @foreach($pickerProducts as $p)
                    @php
                        $isRecipeItem = $p->usesRecipe();
                        $catName = $p->category?->name ?? 'Sin categoría';
                        $pickerType = in_array($p->tipo ?? null, ['bebida', 'agua'], true) ? 'BEBIDA' : $p->tipo_producto;
                    @endphp
                    <option value="{{ $p->id }}"
                            data-name="{{ $p->nombre }}"
                            data-sku="{{ $p->sku }}"
                            data-price="{{ $p->precio_venta }}"
                            data-type="{{ $pickerType }}"
                            data-cat-id="{{ $p->category_id ?? '' }}"
                            data-cat-name="{{ $catName }}"
                            data-is-dish="{{ $isRecipeItem ? '1' : '0' }}">
                        {{ $p->nombre }} - ${{ number_format($p->precio_venta, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Filtros por Tipo de Producto --}}
    <div class="d-flex flex-wrap align-items-center gap-1 mb-1.5">
        <span class="text-muted fw-semibold me-1" style="font-size: 0.72rem;"><i class="bi bi-layers me-1"></i>Tipo:</span>
        <button type="button"
                class="btn btn-sm rounded-pill px-2.5 py-0 fw-semibold btn-success picker-type-pill active"
                data-picker-type="{{ $pickerPrefix }}"
                data-type="all"
                onclick="window.CALIFIT_PICKER.setType('{{ $pickerPrefix }}', 'all', this)">
            Todos
        </button>
        <button type="button"
                class="btn btn-sm rounded-pill px-2.5 py-0 fw-semibold btn-outline-secondary picker-type-pill"
                data-picker-type="{{ $pickerPrefix }}"
                data-type="PLATO"
                onclick="window.CALIFIT_PICKER.setType('{{ $pickerPrefix }}', 'PLATO', this)">
            <i class="bi bi-egg-fried me-1"></i>Platos
        </button>
        <button type="button"
                class="btn btn-sm rounded-pill px-2.5 py-0 fw-semibold btn-outline-secondary picker-type-pill"
                data-picker-type="{{ $pickerPrefix }}"
                data-type="PREPARACION"
                onclick="window.CALIFIT_PICKER.setType('{{ $pickerPrefix }}', 'PREPARACION', this)">
            <i class="bi bi-cup-hot me-1"></i>Batidos / Prep.
        </button>
        <button type="button"
                class="btn btn-sm rounded-pill px-2.5 py-0 fw-semibold btn-outline-secondary picker-type-pill"
                data-picker-type="{{ $pickerPrefix }}"
                data-type="BEBIDA"
                onclick="window.CALIFIT_PICKER.setType('{{ $pickerPrefix }}', 'BEBIDA', this)">
            <i class="bi bi-cup-straw me-1"></i>Bebidas
        </button>
        <button type="button"
                class="btn btn-sm rounded-pill px-2.5 py-0 fw-semibold btn-outline-secondary picker-type-pill"
                data-picker-type="{{ $pickerPrefix }}"
                data-type="SUPLEMENTO"
                onclick="window.CALIFIT_PICKER.setType('{{ $pickerPrefix }}', 'SUPLEMENTO', this)">
            <i class="bi bi-capsule me-1"></i>Suplementos
        </button>
    </div>

    {{-- Filtros por Categoría de Carta --}}
    @if($pickerCategories->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-1 mb-2 pb-1 border-bottom">
            <span class="text-muted fw-semibold me-1" style="font-size: 0.72rem;"><i class="bi bi-tags me-1"></i>Categoría:</span>
            <button type="button"
                    class="btn btn-sm rounded-pill px-2 py-0 btn-dark picker-cat-pill active"
                    style="font-size: 0.74rem;"
                    data-picker-cat="{{ $pickerPrefix }}"
                    data-cat-id="all"
                    onclick="window.CALIFIT_PICKER.setCategory('{{ $pickerPrefix }}', 'all', this)">
                Todas
            </button>
            @foreach($pickerCategories as $cat)
                @php
                    $catBtnIcon = match($cat->tipo ?? '') {
                        'bebida' => 'bi-cup-straw',
                        'agua' => 'bi-droplet-fill',
                        'batido' => 'bi-cup-hot',
                        'suplemento' => 'bi-capsule',
                        'plato' => 'bi-egg-fried',
                        default => '',
                    };
                @endphp
                <button type="button"
                        class="btn btn-sm rounded-pill px-2 py-0 btn-outline-secondary picker-cat-pill"
                        style="font-size: 0.74rem;"
                        data-picker-cat="{{ $pickerPrefix }}"
                        data-cat-id="{{ $cat->id }}"
                        onclick="window.CALIFIT_PICKER.setCategory('{{ $pickerPrefix }}', '{{ $cat->id }}', this)">
                    @if($catBtnIcon)<i class="bi {{ $catBtnIcon }} me-1"></i>@endif{{ $cat->name }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Cuadrícula visual organizada y deslizable --}}
    <div id="{{ $pickerPrefix }}PickerGrid"
         class="row row-cols-2 row-cols-md-3 g-2 p-1 bg-white rounded-3 border"
         style="max-height: 225px; overflow-y: auto;">
        @forelse($pickerProducts as $p)
            @php
                $isRecipeItem = $p->usesRecipe();
                $catName = $p->category?->name ?? 'General';
                $pickerType = in_array($p->tipo ?? null, ['bebida', 'agua'], true) ? 'BEBIDA' : $p->tipo_producto;
                $badgeMeta = match(true) {
                    $p->tipo_producto === 'PLATO' => ['label' => 'Plato', 'icon' => 'bi-egg-fried', 'cls' => 'bg-success-subtle text-success', 'style' => ''],
                    $p->tipo_producto === 'PREPARACION' => ['label' => 'Batido', 'icon' => 'bi-cup-hot', 'cls' => 'bg-info-subtle text-info', 'style' => ''],
                    ($p->tipo ?? null) === 'agua' => ['label' => 'Agua', 'icon' => 'bi-droplet-fill', 'cls' => '', 'style' => 'background:#cffafe;color:#0891b2;border:1px solid #a5f3fc;'],
                    ($p->tipo ?? null) === 'bebida' => ['label' => 'Bebida', 'icon' => 'bi-cup-straw', 'cls' => '', 'style' => 'background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;'],
                    default => ['label' => 'Suplemento', 'icon' => 'bi-capsule', 'cls' => '', 'style' => 'background:#ede9fe;color:#6d28d9;border:1px solid #ddd6fe;'],
                };
            @endphp
            <div class="col picker-card-col"
                 data-picker-grid="{{ $pickerPrefix }}"
                 data-product-id="{{ $p->id }}"
                 data-name="{{ mb_strtolower($p->nombre) }}"
                 data-sku="{{ mb_strtolower($p->sku) }}"
                 data-cat-name="{{ mb_strtolower($catName) }}"
                 data-cat-id="{{ $p->category_id ?? '' }}"
                 data-type="{{ $pickerType }}">
                <button type="button"
                        class="w-100 h-100 text-start btn btn-light border rounded-3 p-2 d-flex flex-column justify-content-between picker-product-card"
                        data-product-id="{{ $p->id }}"
                        onclick="window.CALIFIT_PICKER.selectProduct('{{ $pickerPrefix }}', '{{ $p->id }}')">
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1 w-100">
                        <span class="badge {{ $badgeMeta['cls'] }} rounded-pill px-1.5 py-0" style="{{ $badgeMeta['style'] }}font-size: 0.66rem;">
                            <i class="bi {{ $badgeMeta['icon'] }} me-0.5"></i>{{ $badgeMeta['label'] }}
                        </span>
                        <span class="text-truncate text-muted" style="font-size: 0.67rem; max-width: 90px;" title="{{ $catName }}">
                            {{ $catName }}
                        </span>
                    </div>
                    <div class="fw-bold text-dark lh-sm mb-1" style="font-size: 0.8rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        {{ $p->nombre }}
                    </div>
                    <div class="d-flex justify-content-between align-items-center w-100 pt-1 border-top border-light">
                        <span class="fw-bold text-success" style="font-size: 0.82rem;">
                            ${{ number_format($p->precio_venta, 0, ',', '.') }}
                        </span>
                        @if($isRecipeItem)
                            <span class="text-muted" style="font-size: 0.66rem;"><i class="bi bi-journal-check"></i> Receta</span>
                        @else
                            <span class="{{ (float)$p->stock <= 0 ? 'text-danger' : 'text-muted' }}" style="font-size: 0.66rem;">
                                Stock: {{ $p->formatted_stock }}
                            </span>
                        @endif
                    </div>
                </button>
            </div>
        @empty
            <div class="col-12 text-center text-muted py-3 small">No hay productos vendibles activos.</div>
        @endforelse
        <div id="{{ $pickerPrefix }}PickerEmpty" class="col-12 text-center text-muted py-3 small d-none">
            <i class="bi bi-search me-1"></i>No coinciden productos con tu filtro actual.
        </div>
    </div>

    {{-- Chip del producto seleccionado actualmente --}}
    <div id="{{ $pickerPrefix }}SelectedSummary" class="mt-2 px-2.5 py-1.5 rounded-3 bg-white border border-success border-opacity-50 d-none align-items-center justify-content-between small">
        <div>
            <span class="badge bg-success me-1">Seleccionado</span>
            <strong class="text-dark" id="{{ $pickerPrefix }}SelectedName"></strong>
            <span class="text-success fw-bold ms-1" id="{{ $pickerPrefix }}SelectedPrice"></span>
        </div>
        <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" onclick="window.CALIFIT_PICKER.clearSelection('{{ $pickerPrefix }}')">
            Cambiar
        </button>
    </div>
</div>

@once
<script>
window.CALIFIT_PICKER = window.CALIFIT_PICKER || {
    state: {},

    _ensure(prefix) {
        if (!this.state[prefix]) {
            const sel = document.getElementById(`${prefix}ProductSelect`);
            const options = sel ? Array.from(sel.querySelectorAll('option')).filter(o => o.value).map(opt => ({
                value: opt.value,
                text: opt.textContent.trim(),
                name: opt.dataset.name || opt.textContent.split(' - ')[0].trim(),
                sku: opt.dataset.sku || '',
                price: opt.dataset.price || '0',
                type: opt.dataset.type || '',
                catId: opt.dataset.catId || '',
                catName: opt.dataset.catName || '',
                isDish: opt.dataset.isDish || '0'
            })) : [];
            this.state[prefix] = { type: 'all', catId: 'all', options };
        }
        return this.state[prefix];
    },

    _norm(str) {
        return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    },

    setType(prefix, type, btn) {
        const st = this._ensure(prefix);
        st.type = type || 'all';
        document.querySelectorAll(`[data-picker-type="${prefix}"]`).forEach(el => {
            const active = el === btn;
            el.classList.toggle('active', active);
            el.classList.toggle('btn-success', active);
            el.classList.toggle('btn-outline-secondary', !active);
        });
        this.filter(prefix);
    },

    setCategory(prefix, catId, btn) {
        const st = this._ensure(prefix);
        st.catId = String(catId || 'all');
        document.querySelectorAll(`[data-picker-cat="${prefix}"]`).forEach(el => {
            const active = el === btn;
            el.classList.toggle('active', active);
            el.classList.toggle('btn-dark', active);
            el.classList.toggle('btn-outline-secondary', !active);
        });
        this.filter(prefix);
    },

    filter(prefix) {
        const st = this._ensure(prefix);
        const searchEl = document.getElementById(`${prefix}ProductSearch`);
        const query = this._norm(searchEl ? searchEl.value : '');
        const sel = document.getElementById(`${prefix}ProductSelect`);
        const prevSelected = sel ? sel.value : '';

        let visibleCards = 0;
        document.querySelectorAll(`[data-picker-grid="${prefix}"]`).forEach(col => {
            const haystack = this._norm(`${col.dataset.name} ${col.dataset.sku} ${col.dataset.catName}`);
            const matchesText = query === '' || haystack.includes(query);
            const matchesType = st.type === 'all' || col.dataset.type === st.type;
            const matchesCat = st.catId === 'all' || String(col.dataset.catId) === st.catId;
            const visible = matchesText && matchesType && matchesCat;
            col.classList.toggle('d-none', !visible);
            if (visible) visibleCards++;
        });

        const emptyEl = document.getElementById(`${prefix}PickerEmpty`);
        if (emptyEl) emptyEl.classList.toggle('d-none', visibleCards > 0);

        if (sel && st.options.length) {
            sel.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = `-- Lista rápida (${visibleCards}) --`;
            sel.appendChild(defaultOpt);

            let singleMatchValue = '';
            let matchCount = 0;
            st.options.forEach(item => {
                const haystack = this._norm(`${item.name} ${item.sku} ${item.catName}`);
                const matchesText = query === '' || haystack.includes(query);
                const matchesType = st.type === 'all' || item.type === st.type;
                const matchesCat = st.catId === 'all' || String(item.catId) === st.catId;
                if (matchesText && matchesType && matchesCat) {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    opt.dataset.name = item.name;
                    opt.dataset.sku = item.sku;
                    opt.dataset.price = item.price;
                    opt.dataset.type = item.type;
                    opt.dataset.catId = item.catId;
                    opt.dataset.catName = item.catName;
                    opt.dataset.isDish = item.isDish;
                    sel.appendChild(opt);
                    matchCount++;
                    singleMatchValue = item.value;
                }
            });

            if (prevSelected && Array.from(sel.options).some(o => o.value === prevSelected)) {
                sel.value = prevSelected;
            } else if (query !== '' && matchCount === 1) {
                this.selectProduct(prefix, singleMatchValue, false);
            }
        }
    },

    selectProduct(prefix, productId, triggerChange = true) {
        this._ensure(prefix);
        const sel = document.getElementById(`${prefix}ProductSelect`);
        if (sel) {
            sel.value = String(productId || '');
        }
        this._syncHighlightAndSummary(prefix, productId);
        if (triggerChange) {
            this._invokeParentChange(prefix, false);
        }
    },

    onSelectChanged(prefix) {
        const sel = document.getElementById(`${prefix}ProductSelect`);
        const pid = sel ? sel.value : '';
        this._syncHighlightAndSummary(prefix, pid);
        this._invokeParentChange(prefix, false);
    },

    _syncHighlightAndSummary(prefix, productId) {
        const pid = String(productId || '');
        document.querySelectorAll(`[data-picker-grid="${prefix}"] .picker-product-card`).forEach(card => {
            const isSelected = pid !== '' && card.dataset.productId === pid;
            card.classList.toggle('border-success', isSelected);
            card.classList.toggle('bg-success-subtle', isSelected);
            card.classList.toggle('shadow-sm', isSelected);
            card.classList.toggle('btn-light', !isSelected);
        });

        const summary = document.getElementById(`${prefix}SelectedSummary`);
        const nameEl = document.getElementById(`${prefix}SelectedName`);
        const priceEl = document.getElementById(`${prefix}SelectedPrice`);
        const sel = document.getElementById(`${prefix}ProductSelect`);
        const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
        if (summary && nameEl && priceEl) {
            if (pid && opt && opt.value) {
                nameEl.textContent = opt.dataset.name || opt.textContent;
                priceEl.textContent = '$' + Number(opt.dataset.price || 0).toLocaleString('es-CO');
                summary.classList.remove('d-none');
                summary.classList.add('d-flex');
            } else {
                summary.classList.add('d-none');
                summary.classList.remove('d-flex');
            }
        }
    },

    _invokeParentChange(prefix, syncInput = false) {
        const root = document.querySelector(`.califit-product-picker[data-picker-prefix="${prefix}"]`);
        const fnName = root ? root.dataset.onChange : '';
        if (fnName && typeof window[fnName] === 'function') {
            window[fnName](syncInput);
        }
    },

    clearSelection(prefix) {
        this.selectProduct(prefix, '', true);
    },

    clear(prefix) {
        const st = this._ensure(prefix);
        st.type = 'all';
        st.catId = 'all';
        const searchEl = document.getElementById(`${prefix}ProductSearch`);
        if (searchEl) searchEl.value = '';

        const defaultTypeBtn = document.querySelector(`[data-picker-type="${prefix}"][data-type="all"]`);
        if (defaultTypeBtn) {
            document.querySelectorAll(`[data-picker-type="${prefix}"]`).forEach(el => {
                const active = el === defaultTypeBtn;
                el.classList.toggle('active', active);
                el.classList.toggle('btn-success', active);
                el.classList.toggle('btn-outline-secondary', !active);
            });
        }
        const defaultCatBtn = document.querySelector(`[data-picker-cat="${prefix}"][data-cat-id="all"]`);
        if (defaultCatBtn) {
            document.querySelectorAll(`[data-picker-cat="${prefix}"]`).forEach(el => {
                const active = el === defaultCatBtn;
                el.classList.toggle('active', active);
                el.classList.toggle('btn-dark', active);
                el.classList.toggle('btn-outline-secondary', !active);
            });
        }

        const sel = document.getElementById(`${prefix}ProductSelect`);
        if (sel) sel.value = '';
        this.filter(prefix);
        this._syncHighlightAndSummary(prefix, '');
        this._invokeParentChange(prefix, false);
    }
};
</script>
@endonce
