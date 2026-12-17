@extends('layouts.app')

@section('title', $isEdit ? 'Editar Producto: ' . $product->nombre : 'Nuevo Producto en Catálogo')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('products.index', session('sticky_filters.products', [])) }}" class="text-decoration-none text-muted small fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver al Catálogo
                </a>
                <h1 class="califit-page-title mt-1">
                    <i class="bi bi-box-seam text-success"></i> {{ $isEdit ? 'Editar Producto' : 'Registrar Nuevo Producto' }}
                </h1>
            </div>
            @if($isEdit && $product->usesRecipe())
                <a href="{{ route('recipes.edit', $product) }}" class="btn btn-outline-success rounded-pill px-3 fw-semibold">
                    <i class="bi bi-journal-text me-1"></i> Configurar Receta Base
                </a>
            @endif
        </div>

        @if ($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Por favor corrige los siguientes errores:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
            <form action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" method="POST" id="productForm">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <input type="hidden" name="_has_flags" value="1">
                <div class="row g-3">
                    @php
                        $currentTipo = old('tipo', $product->tipo ?? \App\Support\CatalogClassification::defaultTipoFromLegacy($product->tipo_producto ?? 'PLATO', $product->nombre ?? ''));
                        $currentUnidad = old('unidad', $product->unidad ?? \App\Support\CatalogClassification::unitFromLegacy($product->unidad_base ?? 'UNIDAD'));
                        $prodFlag = function (string $field, bool $default) use ($product) {
                            $oldVal = old($field);
                            if ($oldVal !== null) {
                                return (bool) $oldVal;
                            }
                            return $product->exists || $product->getAttribute($field) !== null
                                ? (bool) $product->{$field}
                                : $default;
                        };
                    @endphp

                    {{-- Categoría (define automáticamente comportamiento, ícono y canales) --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark small mb-1.5">
                            Categoría del Producto <span class="text-muted fw-normal">(define automáticamente dónde se vende y si maneja stock)</span>
                        </label>
                        @if($categories->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1.5 mb-2" id="productCategoryPills">
                                @foreach($categories as $cat)
                                    @php
                                        $catPillIcon = match($cat->tipo ?? 'plato') {
                                            'bebida' => 'bi-cup-straw',
                                            'agua' => 'bi-droplet-fill',
                                            'batido' => 'bi-cup-hot-fill',
                                            'suplemento' => 'bi-capsule',
                                            'insumo' => 'bi-archive-fill',
                                            default => 'bi-egg-fried',
                                        };
                                        $isCatSelected = (string) old('category_id', $product->category_id ?? '') === (string) $cat->id;
                                    @endphp
                                    <button type="button"
                                            class="btn btn-sm rounded-pill px-3 py-1 fw-semibold product-cat-pill {{ $isCatSelected ? 'btn-success text-white shadow-xs' : 'btn-outline-secondary bg-white text-dark' }}"
                                            data-cat-id="{{ $cat->id }}">
                                        <i class="bi {{ $catPillIcon }} me-1"></i>{{ $cat->name }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">Sin Categoría Específica (elegir comportamiento manualmente)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}"
                                        data-tipo="{{ $cat->tipo ?? 'plato' }}"
                                        data-unidad="{{ $cat->unidad ?? 'unidad' }}"
                                        data-controla_stock="{{ $cat->controla_stock ? '1' : '0' }}"
                                        data-visible_en_mesas="{{ $cat->visible_en_mesas ? '1' : '0' }}"
                                        data-visible_en_mostrador="{{ $cat->visible_en_mostrador ? '1' : '0' }}"
                                        data-visible_en_kova="{{ $cat->visible_en_kova ? '1' : '0' }}"
                                        data-usable_en_recetas="{{ $cat->usable_en_recetas ? '1' : '0' }}"
                                        data-descuenta_en_receta="{{ $cat->descuenta_en_receta ? '1' : '0' }}"
                                        {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Unidad de Medida y Código / SKU --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark small">Unidad de Medida <span class="text-danger">*</span></label>
                        <select name="unidad" id="unidad" class="form-select @error('unidad') is-invalid @enderror" required>
                            <option value="unidad" {{ $currentUnidad === 'unidad' ? 'selected' : '' }}>Unidad (und)</option>
                            <option value="g" {{ $currentUnidad === 'g' ? 'selected' : '' }}>Gramos (g)</option>
                            <option value="kg" {{ $currentUnidad === 'kg' ? 'selected' : '' }}>Kilos (kg)</option>
                            <option value="ml" {{ $currentUnidad === 'ml' ? 'selected' : '' }}>Mililitros (ml)</option>
                            <option value="l" {{ $currentUnidad === 'l' ? 'selected' : '' }}>Litros (l)</option>
                        </select>
                        <div class="form-text small" id="unidadHelp">
                            Platos/Bebidas suelen usar Unidad; insumos permiten g, kg, ml, l o unidad.
                        </div>
                    </div>

                    @php
                        $useManualSkuDefault = $isEdit || old('sku_mode') === 'manual' || ($errors->has('sku') && old('sku'));
                        $previewSku = old('sku', $product->sku ?? ($suggestedSku ?? \App\Models\Product::generateUniqueSku($currentTipo)));
                    @endphp
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold text-dark small mb-0">Código / SKU</label>
                            @if(!$isEdit)
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="autoSkuSwitch" {{ $useManualSkuDefault ? '' : 'checked' }}>
                                    <label class="form-check-label small text-success fw-semibold" for="autoSkuSwitch" style="font-size: 0.75rem;">Automático</label>
                                </div>
                            @endif
                        </div>
                        <input type="hidden" name="sku_mode" id="sku_mode" value="{{ $useManualSkuDefault ? 'manual' : 'auto' }}">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted font-monospace"><i class="bi bi-upc-scan"></i></span>
                            <input type="text"
                                   name="sku"
                                   id="sku"
                                   class="form-control font-monospace text-uppercase @error('sku') is-invalid @enderror {{ !$useManualSkuDefault ? 'bg-light text-muted' : '' }}"
                                   placeholder="Se genera automáticamente al guardar"
                                   data-preview="{{ $previewSku }}"
                                   value="{{ $useManualSkuDefault ? old('sku', $product->sku ?? '') : '' }}"
                                   {{ $useManualSkuDefault ? 'required' : 'readonly' }}
                                   maxlength="50">
                            @if(!$isEdit)
                                <span class="input-group-text bg-success-subtle text-success font-monospace small fw-bold {{ $useManualSkuDefault ? 'd-none' : '' }}" id="skuAutoPreviewBadge">
                                    {{ $previewSku }}
                                </span>
                            @endif
                        </div>
                        @if(!$isEdit)
                            <div class="form-text small" id="skuAutoHelp" style="font-size: 0.73rem;">
                                No necesitas escribir código: el sistema genera uno único automáticamente según el tipo.
                            </div>
                        @endif
                        @error('sku')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Reglas de Stock y Visibilidad (heredadas de la Categoría; tipo editable si no usa categoría) --}}
                    <div class="col-12">
                        <select name="tipo" id="tipo" class="d-none" aria-hidden="true" required>
                            <option value="plato" {{ $currentTipo === 'plato' ? 'selected' : '' }}>plato</option>
                            <option value="batido" {{ $currentTipo === 'batido' ? 'selected' : '' }}>batido</option>
                            <option value="bebida" {{ $currentTipo === 'bebida' ? 'selected' : '' }}>bebida</option>
                            <option value="agua" {{ $currentTipo === 'agua' ? 'selected' : '' }}>agua</option>
                            <option value="suplemento" {{ $currentTipo === 'suplemento' ? 'selected' : '' }}>suplemento</option>
                            <option value="insumo" {{ $currentTipo === 'insumo' ? 'selected' : '' }}>insumo</option>
                        </select>
                        <div class="d-none" id="tipoHelp"></div>
                        @include('partials.catalog-behavior-ux', [
                            'modeContext' => 'product',
                            'flagValFn' => $prodFlag,
                            'tipoId' => 'tipo',
                            'unidadId' => 'unidad',
                        ])
                    </div>

                    {{-- Nombre --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark small">Nombre Comercial del Producto <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="nombre" 
                               id="nombre" 
                               class="form-control @error('nombre') is-invalid @enderror" 
                               placeholder="Ej: Bowl Proteico de Pollo 150g o Creatina Monohidratada 300g"
                               value="{{ old('nombre', $product->nombre ?? '') }}" 
                               data-sanitize="none"
                               autocomplete="off"
                               required 
                               maxlength="150">
                        @error('nombre')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Precios y Control de Stock --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark small">Precio de Compra (Costo COP)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input type="text" 
                                   inputmode="numeric"
                                   name="precio_compra" 
                                   id="precio_compra" 
                                   class="form-control font-monospace currency-input @error('precio_compra') is-invalid @enderror" 
                                   placeholder="0" 
                                   value="{{ old('precio_compra', ($product->precio_compra ?? 0) ? number_format((float)$product->precio_compra, 0, ',', '.') : '0') }}">
                        </div>
                        @error('precio_compra')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark small">Precio de Venta (PVP COP) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input type="text" 
                                   inputmode="numeric"
                                   name="precio_venta" 
                                   id="precio_venta" 
                                   class="form-control fw-bold text-success font-monospace currency-input @error('precio_venta') is-invalid @enderror" 
                                   placeholder="0" 
                                   value="{{ old('precio_venta', ($product->precio_venta ?? 0) ? number_format((float)$product->precio_venta, 0, ',', '.') : '0') }}" 
                                   required>
                        </div>
                        @error('precio_venta')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark small">
                            {{ $isEdit ? 'Stock Físico Actual' : 'Stock Inicial' }}
                            @if(!$isEdit)
                                <span class="text-muted fw-normal">(Opcional)</span>
                            @endif
                        </label>
                        <div class="input-group">
                            <input type="text"
                                   inputmode="decimal"
                                   name="stock" 
                                   id="stock" 
                                   class="form-control font-monospace cop-qty-input @error('stock') is-invalid @enderror" 
                                   placeholder="0" 
                                   value="{{ old('stock', \App\Models\Product::formatQuantity($product->stock ?? 0)) }}"
                                   {{ $isEdit ? 'readonly' : '' }}>
                            <span class="input-group-text bg-light text-muted font-monospace stock-unit-addon">{{ ($product->unidad_base ?? 'UNIDAD') === 'GRAMO' ? 'g' : (($product->unidad_base ?? 'UNIDAD') === 'MILILITRO' ? 'ml' : 'Und') }}</span>
                        </div>
                        @if($isEdit)
                            <div class="form-text text-muted small" style="font-size: 0.72rem;">
                                <i class="bi bi-info-circle me-1"></i>Para modificar existencias, use <a href="{{ route('inventory.index') }}" class="text-success text-decoration-none fw-semibold">Inventario</a>.
                            </div>
                        @endif
                        @error('stock')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark small">Stock Mínimo de Alerta <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text"
                                   inputmode="decimal"
                                   name="stock_minimo" 
                                   id="stock_minimo" 
                                   class="form-control font-monospace cop-qty-input @error('stock_minimo') is-invalid @enderror" 
                                   value="{{ old('stock_minimo', \App\Models\Product::formatQuantity($product->stock_minimo ?? 5)) }}" 
                                   required>
                            <span class="input-group-text bg-light text-muted font-monospace stock-unit-addon">{{ ($product->unidad_base ?? 'UNIDAD') === 'GRAMO' ? 'g' : (($product->unidad_base ?? 'UNIDAD') === 'MILILITRO' ? 'ml' : 'Und') }}</span>
                        </div>
                        @error('stock_minimo')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Indicador de Margen en Vivo --}}
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="small text-muted">
                                <i class="bi bi-calculator me-1"></i> Margen Bruto Estimado:
                                <span class="fw-bold text-dark fs-6 ms-1" id="margenValor">$0</span>
                            </div>
                            <div class="small">
                                Rentabilidad sobre costo: <span class="badge bg-emerald text-white px-2 py-1" id="margenPorcentaje" style="background-color: #10B981;">0%</span>
                            </div>
                        </div>
                    </div>

                    {{-- Descripción --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark small">Descripción o Ficha Técnica</label>
                        <textarea name="descripcion" 
                                  id="descripcion" 
                                  rows="3" 
                                  class="form-control @error('descripcion') is-invalid @enderror" 
                                  placeholder="Detalles nutricionales, tamaño de porción, modo de uso o advertencias...">{{ old('descripcion', $product->descripcion ?? '') }}</textarea>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('products.index', session('sticky_filters.products', [])) }}" class="btn btn-light rounded-pill px-4 text-secondary">
                        Cancelar
                    </a>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold shadow-sm" style="background-color: #10B981;">
                        <i class="bi bi-check2-circle me-1"></i> {{ $isEdit ? 'Actualizar Producto' : 'Guardar Producto' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tipoSelect = document.getElementById('tipo');
    const unidadSelect = document.getElementById('unidad');
    const categorySelect = document.getElementById('category_id');
    const precioCompra = document.getElementById('precio_compra');
    const precioVenta = document.getElementById('precio_venta');
    const margenValor = document.getElementById('margenValor');
    const margenPorcentaje = document.getElementById('margenPorcentaje');

    const tipoHelp = document.getElementById('tipoHelp');
    const stockCol = document.getElementById('stock')?.closest('.col-md-6');
    const stockMinCol = document.getElementById('stock_minimo')?.closest('.col-md-6');
    const skuInput = document.getElementById('sku');
    const autoSkuSwitch = document.getElementById('autoSkuSwitch');
    const skuModeInput = document.getElementById('sku_mode');
    const skuPreviewBadge = document.getElementById('skuAutoPreviewBadge');
    const skuAutoHelp = document.getElementById('skuAutoHelp');
    const nextSkuEndpoint = "{{ route('products.next-sku') }}";

    const HELP_BY_TYPE = {
        plato: '<i class="bi bi-check2-circle text-success me-1"></i>Se vende en <strong>Mesas, Mostrador y KOVA</strong>. Descuenta ingredientes por <strong>Recetas</strong>.',
        batido: '<i class="bi bi-cup-hot text-info me-1"></i>Batido / Preparación: visible en ventas y KOVA, descuenta ingredientes por receta.',
        bebida: '<i class="bi bi-cup-straw text-primary me-1"></i>Bebida con stock propio: visible en ventas, KOVA e Inventario.',
        agua: '<i class="bi bi-droplet text-info me-1"></i>Agua con stock propio (sin recargo desechable): visible en ventas, KOVA e Inventario.',
        suplemento: '<i class="bi bi-capsule text-primary me-1"></i>Suplemento de venta directa con stock propio en Inventario, Mesas y KOVA.',
        insumo: '<i class="bi bi-archive text-warning me-1"></i>Insumo / Materia prima: solo Inventario y Recetas (oculto en Mesas, Mostrador y KOVA).',
    };

    async function refreshAutoSkuPreview(tipo) {
        if (!autoSkuSwitch || !autoSkuSwitch.checked) return;
        try {
            const resp = await fetch(`${nextSkuEndpoint}?tipo=${encodeURIComponent(tipo || 'plato')}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (data && data.sku && skuPreviewBadge) {
                skuPreviewBadge.textContent = data.sku;
            }
        } catch (e) {}
    }

    function syncAutoSkuMode() {
        if (!autoSkuSwitch || !skuInput) return;
        const isAuto = autoSkuSwitch.checked;
        if (skuModeInput) skuModeInput.value = isAuto ? 'auto' : 'manual';
        skuInput.readOnly = isAuto;
        skuInput.required = !isAuto;
        skuInput.classList.toggle('bg-light', isAuto);
        skuInput.classList.toggle('text-muted', isAuto);
        if (isAuto) {
            skuInput.value = '';
        }
        if (skuPreviewBadge) skuPreviewBadge.classList.toggle('d-none', !isAuto);
        if (skuAutoHelp) {
            skuAutoHelp.textContent = isAuto
                ? 'No necesitas escribir código: el sistema genera uno único automáticamente según el tipo.'
                : 'Modo manual activado: escribe un código SKU único para este producto.';
        }
    }

    function syncVisuals() {
        const tipo = tipoSelect.value;
        if (tipoHelp && HELP_BY_TYPE[tipo]) tipoHelp.innerHTML = HELP_BY_TYPE[tipo];

        const ctrlStockEl = document.getElementById('controla_stock');
        const noStockFields = (tipo === 'plato' || tipo === 'batido' || (ctrlStockEl && !ctrlStockEl.checked));
        if (stockCol) stockCol.classList.toggle('opacity-50', noStockFields);
        if (stockMinCol) stockMinCol.classList.toggle('opacity-50', noStockFields);

        const unitMap = { g: 'g', kg: 'kg', ml: 'ml', l: 'l', unidad: 'Und' };
        const unitLabel = unitMap[unidadSelect.value] || 'Und';
        document.querySelectorAll('.stock-unit-addon').forEach(addon => {
            addon.textContent = unitLabel;
        });
    }

    function calculateMargin() {
        const parseNum = (v) => parseFloat(String(v || '0').replace(/\./g, '').replace(',', '.')) || 0;
        const cost = parseNum(precioCompra.value);
        const sale = parseNum(precioVenta.value);
        const diff = sale - cost;
        margenValor.textContent = '$' + new Intl.NumberFormat('es-CO').format(diff);
        if (cost > 0) {
            margenPorcentaje.textContent = ((diff / cost) * 100).toFixed(1) + '%';
        } else {
            margenPorcentaje.textContent = sale > 0 ? '100%' : '0%';
        }
    }

    if (autoSkuSwitch) {
        autoSkuSwitch.addEventListener('change', () => {
            syncAutoSkuMode();
            if (autoSkuSwitch.checked) refreshAutoSkuPreview(tipoSelect.value);
        });
        syncAutoSkuMode();
    }

    window.initCatalogBehaviorUX({
        tipoId: 'tipo',
        unidadId: 'unidad',
        categorySelectId: 'category_id',
        isCreate: {{ $isEdit ? 'false' : 'true' }},
        autoApplyOnTypeChange: true,
        onSync: syncVisuals,
        onTypeChange: (newTipo) => refreshAutoSkuPreview(newTipo)
    });

    document.querySelectorAll('.product-cat-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!categorySelect) return;
            categorySelect.value = btn.dataset.catId || '';
            categorySelect.dispatchEvent(new Event('change'));
        });
    });

    const syncCategoryPills = () => {
        const cur = categorySelect ? String(categorySelect.value || '') : '';
        document.querySelectorAll('.product-cat-pill').forEach(btn => {
            const active = cur !== '' && btn.dataset.catId === cur;
            btn.classList.toggle('btn-success', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-xs', active);
            btn.classList.toggle('btn-outline-secondary', !active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-dark', !active);
        });
    };

    if (categorySelect) {
        categorySelect.addEventListener('change', syncCategoryPills);
        syncCategoryPills();
    }

    unidadSelect.addEventListener('change', syncVisuals);
    precioCompra.addEventListener('input', calculateMargin);
    precioVenta.addEventListener('input', calculateMargin);

    calculateMargin();
});
</script>
@endpush
@endsection
