@extends('layouts.app')

@section('title', $isEdit ? 'Editar Producto: ' . $product->nombre : 'Nuevo Producto en Catálogo')

@section('content')
@php
    $isInsumoInit = old('item_scope')
        ? old('item_scope') === 'insumo'
        : (($product->tipo ?? '') === 'insumo' || ($product->tipo_producto ?? '') === 'INSUMO');

    $currentTipo = old('tipo', $product->tipo ?? \App\Support\CatalogClassification::defaultTipoFromLegacy($product->tipo_producto ?? 'PLATO', $product->nombre ?? ''));
    $currentInsumoTipo = old('insumo_tipo', $product->insumo_tipo ?? 'cocina');
    $currentUnidad = old('unidad', $product->unidad ?? \App\Support\CatalogClassification::unitFromLegacy($product->unidad_base ?? 'UNIDAD'));

    $defaultStockMode = old('stock_mode');
    if (! $defaultStockMode) {
        if ($isInsumoInit) {
            $defaultStockMode = ($product->exists && ! $product->controla_stock) ? 'sin_control' : 'stock_propio';
        } elseif ($product->exists) {
            $defaultStockMode = $product->stock_mode;
        } else {
            $defaultStockMode = 'receta';
        }
    }

    $prodFlag = function (string $field, bool $default) use ($product) {
        $oldVal = old($field);
        if ($oldVal !== null) {
            return (bool) $oldVal;
        }
        return $product->exists || $product->getAttribute($field) !== null
            ? (bool) $product->{$field}
            : $default;
    };

    $useManualSkuDefault = $isEdit || old('sku_mode') === 'manual' || ($errors->has('sku') && old('sku'));
    $previewSku = old('sku', $product->sku ?? ($suggestedSku ?? \App\Models\Product::generateUniqueSku($currentTipo)));
@endphp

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
                <input type="hidden" name="item_scope" id="item_scope" value="{{ $isInsumoInit ? 'insumo' : 'menu' }}">
                <input type="hidden" name="stock_mode" id="stock_mode" value="{{ $defaultStockMode }}">
                <input type="hidden" name="insumo_tipo" id="insumo_tipo" value="{{ $currentInsumoTipo }}">

                <select name="tipo" id="tipo" class="d-none" aria-hidden="true">
                    @foreach(['plato', 'batido', 'bebida', 'agua', 'suplemento', 'insumo'] as $tOpt)
                        <option value="{{ $tOpt }}" {{ $currentTipo === $tOpt ? 'selected' : '' }}>{{ $tOpt }}</option>
                    @endforeach
                </select>

                {{-- PASO 1: ¿ES DE LA CARTA O SOLO INVENTARIO? --}}
                <div class="mb-4">
                    <label class="form-label fw-bold text-dark small mb-2">
                        1. ¿Qué estás creando?
                    </label>
                    <div class="row g-2.5">
                        <div class="col-md-6">
                            <button type="button" id="btnScopeMenu" class="btn w-100 h-100 text-start p-3 rounded-4 border-2 scope-card-btn" data-scope="menu">
                                <div class="d-flex justify-content-between align-items-center mb-1.5">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #dcfce7; color: #15803d;">
                                        <i class="bi bi-shop fs-6"></i>
                                    </span>
                                    <i class="bi bi-check-circle-fill text-success fs-5 scope-check {{ $isInsumoInit ? 'd-none' : '' }}"></i>
                                </div>
                                <div class="fw-bold text-dark">Producto de Carta / Menú</div>
                                <div class="text-muted small">Aparece en <strong>Mesas, Mostrador y/o KOVA</strong> según su Categoría (Ejecutivos, Bandejas, Bebidas, Batidos, Especiales).</div>
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="button" id="btnScopeInsumo" class="btn w-100 h-100 text-start p-3 rounded-4 border-2 scope-card-btn" data-scope="insumo">
                                <div class="d-flex justify-content-between align-items-center mb-1.5">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #fef3c7; color: #b45309;">
                                        <i class="bi bi-archive-fill fs-6"></i>
                                    </span>
                                    <i class="bi bi-check-circle-fill text-warning fs-5 scope-check {{ $isInsumoInit ? '' : 'd-none' }}"></i>
                                </div>
                                <div class="fw-bold text-dark">Insumo / Materia Prima (Solo Inventario)</div>
                                <div class="text-muted small">Solo para <strong>Inventario y Recetas</strong> (Insumos de Cocina, Bebidas o Deportivos). <strong>Nunca</strong> sale en ventas.</div>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- SECCIÓN PARA PRODUCTOS DE CARTA / MENÚ --}}
                <div id="menuSection" class="p-3 bg-light bg-opacity-75 border rounded-4 mb-4 {{ $isInsumoInit ? 'd-none' : '' }}">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1.5">
                            2. ¿A qué Categoría del menú pertenece?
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
                                            default => 'bi-egg-fried',
                                        };
                                        $isCatSelected = (string) old('category_id', $product->category_id ?? '') === (string) $cat->id;
                                    @endphp
                                    <button type="button"
                                            class="btn btn-sm rounded-pill px-3 py-1.5 fw-semibold product-cat-pill {{ $isCatSelected ? 'btn-success text-white shadow-xs' : 'btn-outline-secondary bg-white text-dark' }}"
                                            data-cat-id="{{ $cat->id }}">
                                        <i class="bi {{ $catPillIcon }} me-1"></i>{{ $cat->name }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <select name="category_id" id="category_id" class="form-select form-select-sm @error('category_id') is-invalid @enderror">
                            <option value="">-- Seleccionar categoría del menú --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}"
                                        data-tipo="{{ $cat->tipo ?? 'plato' }}"
                                        data-unidad="{{ $cat->unidad ?? 'unidad' }}"
                                        data-controla_stock="{{ $cat->controla_stock ? '1' : '0' }}"
                                        data-visible_en_mesas="{{ $cat->visible_en_mesas ? '1' : '0' }}"
                                        data-visible_en_mostrador="{{ $cat->visible_en_mostrador ? '1' : '0' }}"
                                        data-visible_en_kova="{{ $cat->visible_en_kova ? '1' : '0' }}"
                                        {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold text-dark small mb-1.5">
                            3. ¿Cómo maneja el stock este producto?
                        </label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white stock-mode-card" data-stock-mode="receta">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2"><i class="bi bi-journal-check me-1"></i>Receta</span>
                                        <i class="bi bi-check-circle-fill text-success stock-mode-check d-none"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Por Receta</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">No lleva stock propio; descuenta sus ingredientes al vender.</div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white stock-mode-card" data-stock-mode="stock_propio">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge rounded-pill px-2" style="background:#e0f2fe;color:#0284c7;"><i class="bi bi-box-seam me-1"></i>Unidades</span>
                                        <i class="bi bi-check-circle-fill stock-mode-check d-none" style="color: #0284c7;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Con Stock Propio</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Lleva existencias en inventario (ej. gaseosa, agua, suplemento).</div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white stock-mode-card" data-stock-mode="sin_control">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-secondary-subtle text-dark rounded-pill px-2"><i class="bi bi-infinity me-1"></i>Libre</span>
                                        <i class="bi bi-check-circle-fill text-secondary stock-mode-check d-none"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Sin control de stock</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Se vende libremente sin descontar ni bloquear stock.</div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <details class="mt-2 pt-2 border-top">
                        <summary class="small text-muted fw-semibold cursor-pointer user-select-none" style="font-size: 0.78rem;">
                            <i class="bi bi-sliders me-1"></i>Ajustar canales donde se vende este producto (Mesas / Mostrador / KOVA)
                        </summary>
                        <div class="row g-2 mt-2">
                            <div class="col-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input prod-channel-input" type="checkbox" role="switch" id="visible_en_mesas" name="visible_en_mesas" value="1" {{ $prodFlag('visible_en_mesas', true) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-dark" for="visible_en_mesas">Mesas</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input prod-channel-input" type="checkbox" role="switch" id="visible_en_mostrador" name="visible_en_mostrador" value="1" {{ $prodFlag('visible_en_mostrador', true) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-dark" for="visible_en_mostrador">Mostrador</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input prod-channel-input" type="checkbox" role="switch" id="visible_en_kova" name="visible_en_kova" value="1" {{ $prodFlag('visible_en_kova', true) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-dark" for="visible_en_kova">KOVA</label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                {{-- SECCIÓN PARA INSUMOS / MATERIA PRIMA (3 TIPOS EXCLUSIVOS DE INVENTARIO) --}}
                <div id="insumoSection" class="p-3 bg-warning-subtle bg-opacity-25 border border-warning-subtle rounded-4 mb-4 {{ $isInsumoInit ? '' : 'd-none' }}">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1.5">
                            2. Elige el Tipo de Insumo <span class="text-muted fw-normal">(Solo visible en Inventario y Recetas)</span>
                        </label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white insumo-tipo-card" data-insumo-tipo="cocina">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #fef3c7; color: #b45309;">
                                            <i class="bi bi-basket2-fill"></i>
                                        </span>
                                        <i class="bi bi-check-circle-fill text-warning insumo-tipo-check d-none"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Insumos de Cocina</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Carnes, granos, arroces, vegetales, condimentos.</div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white insumo-tipo-card" data-insumo-tipo="bebidas">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #e0f2fe; color: #0284c7;">
                                            <i class="bi bi-cup-straw"></i>
                                        </span>
                                        <i class="bi bi-check-circle-fill insumo-tipo-check d-none" style="color: #0284c7;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Insumos de Bebidas</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Pulpas, limones, hielo, panela, leches, envases.</div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn w-100 h-100 text-start p-2.5 rounded-3 border-2 bg-white insumo-tipo-card" data-insumo-tipo="deportivo">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #ede9fe; color: #6d28d9;">
                                            <i class="bi bi-capsule"></i>
                                        </span>
                                        <i class="bi bi-check-circle-fill insumo-tipo-check d-none" style="color: #6d28d9;"></i>
                                    </div>
                                    <div class="fw-bold text-dark small">Insumos Deportivos</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Proteína whey en polvo, creatina, colágeno para batidos.</div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-check form-switch p-2.5 bg-white rounded-3 border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="insumoSinControlSwitch" {{ ($isInsumoInit && $defaultStockMode === 'sin_control') ? 'checked' : '' }}>
                        <label class="form-check-label small fw-bold text-dark" for="insumoSinControlSwitch">
                            Sin control de stock (ej. sal, aceite, especias)
                        </label>
                        <div class="text-muted" style="font-size: 0.72rem; margin-left: 2.5rem;">
                            Aparecerá al armar recetas, pero <strong>nunca descontará gramos ni bloqueará ventas</strong>.
                        </div>
                    </div>
                </div>

                {{-- CAMPOS INTERNOS DE COMPATIBILIDAD --}}
                <input type="checkbox" class="d-none" id="controla_stock" name="controla_stock" value="1" {{ $prodFlag('controla_stock', ! $isInsumoInit ? ($defaultStockMode === 'stock_propio') : ($defaultStockMode !== 'sin_control')) ? 'checked' : '' }}>
                <input type="checkbox" class="d-none" id="usable_en_recetas" name="usable_en_recetas" value="1" {{ $prodFlag('usable_en_recetas', $isInsumoInit) ? 'checked' : '' }}>
                <input type="checkbox" class="d-none" id="descuenta_en_receta" name="descuenta_en_receta" value="1" {{ $prodFlag('descuenta_en_receta', $isInsumoInit && $defaultStockMode !== 'sin_control') ? 'checked' : '' }}>

                {{-- DATOS DEL PRODUCTO / INSUMO --}}
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark small">Nombre del Producto o Insumo <span class="text-danger">*</span></label>
                        <input type="text"
                               name="nombre"
                               id="nombre"
                               class="form-control @error('nombre') is-invalid @enderror"
                               placeholder="Ej: Ejecutivo de Pollo, Agua Brisa 600ml, Proteína Whey en Polvo"
                               value="{{ old('nombre', $product->nombre ?? '') }}"
                               data-sanitize="none"
                               autocomplete="off"
                               required
                               maxlength="150">
                        @error('nombre')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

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
                            Productos de carta usan Unidad; insumos permiten g, kg, ml, l o unidad.
                        </div>
                    </div>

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
                                No necesitas escribir código: el sistema genera uno único automáticamente.
                            </div>
                        @endif
                        @error('sku')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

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

                    <div class="col-md-6" id="precioVentaWrap">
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

                    <div class="col-md-6" id="stockColWrap">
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
                        <div class="form-text text-muted small d-none" id="stockRecipeHint" style="font-size: 0.72rem;">
                            <i class="bi bi-journal-check text-success me-1"></i>Al ser por receta o sin control, este producto no consume stock propio.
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

                    <div class="col-md-6" id="stockMinColWrap">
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

                    <div class="col-12" id="margenWrap">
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

                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark small">Descripción o Ficha Técnica</label>
                        <textarea name="descripcion"
                                  id="descripcion"
                                  rows="2"
                                  class="form-control @error('descripcion') is-invalid @enderror"
                                  placeholder="Detalles de preparación, presentación o uso...">{{ old('descripcion', $product->descripcion ?? '') }}</textarea>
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
    const scopeInput = document.getElementById('item_scope');
    const stockModeInput = document.getElementById('stock_mode');
    const insumoTipoInput = document.getElementById('insumo_tipo');
    const tipoSelect = document.getElementById('tipo');
    const unidadSelect = document.getElementById('unidad');
    const categorySelect = document.getElementById('category_id');

    const menuSection = document.getElementById('menuSection');
    const insumoSection = document.getElementById('insumoSection');
    const insumoSinControlSwitch = document.getElementById('insumoSinControlSwitch');

    const ctrlStockEl = document.getElementById('controla_stock');
    const usableRecetasEl = document.getElementById('usable_en_recetas');
    const descuentaRecetaEl = document.getElementById('descuenta_en_receta');
    const visMesasEl = document.getElementById('visible_en_mesas');
    const visMostradorEl = document.getElementById('visible_en_mostrador');
    const visKovaEl = document.getElementById('visible_en_kova');

    const precioCompra = document.getElementById('precio_compra');
    const precioVenta = document.getElementById('precio_venta');
    const precioVentaWrap = document.getElementById('precioVentaWrap');
    const margenWrap = document.getElementById('margenWrap');
    const margenValor = document.getElementById('margenValor');
    const margenPorcentaje = document.getElementById('margenPorcentaje');

    const stockColWrap = document.getElementById('stockColWrap');
    const stockMinColWrap = document.getElementById('stockMinColWrap');
    const stockRecipeHint = document.getElementById('stockRecipeHint');

    const skuInput = document.getElementById('sku');
    const autoSkuSwitch = document.getElementById('autoSkuSwitch');
    const skuModeInput = document.getElementById('sku_mode');
    const skuPreviewBadge = document.getElementById('skuAutoPreviewBadge');
    const skuAutoHelp = document.getElementById('skuAutoHelp');
    const nextSkuEndpoint = "{{ route('products.next-sku') }}";
    const isCreateMode = {{ $isEdit ? 'false' : 'true' }};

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
        if (isAuto) skuInput.value = '';
        if (skuPreviewBadge) skuPreviewBadge.classList.toggle('d-none', !isAuto);
        if (skuAutoHelp) {
            skuAutoHelp.textContent = isAuto
                ? 'No necesitas escribir código: el sistema genera uno único automáticamente.'
                : 'Modo manual activado: escribe un código SKU único para este producto.';
        }
    }

    function resolveTipoFromState() {
        const scope = scopeInput.value;
        if (scope === 'insumo') {
            return 'insumo';
        }
        const opt = categorySelect && categorySelect.selectedIndex >= 0 ? categorySelect.options[categorySelect.selectedIndex] : null;
        const catTipo = opt && opt.value ? (opt.dataset.tipo || 'plato') : 'plato';
        const mode = stockModeInput.value || 'receta';
        if (mode === 'receta') {
            return catTipo === 'batido' ? 'batido' : 'plato';
        }
        return (catTipo === 'bebida' || catTipo === 'agua') ? catTipo : 'suplemento';
    }

    function syncFlagsAndUI(refreshSku = false) {
        const scope = scopeInput.value;
        const isInsumo = scope === 'insumo';
        const resolvedTipo = resolveTipoFromState();
        tipoSelect.value = resolvedTipo;

        // Scope cards styling
        document.querySelectorAll('.scope-card-btn').forEach(btn => {
            const active = btn.dataset.scope === scope;
            btn.classList.toggle('bg-light', active);
            btn.classList.toggle('bg-white', !active);
            btn.style.borderColor = active ? (isInsumo ? '#f59e0b' : '#10B981') : '#e2e8f0';
            btn.style.boxShadow = active ? ('0 0 0 1px ' + (isInsumo ? '#f59e0b' : '#10B981')) : 'none';
            const chk = btn.querySelector('.scope-check');
            if (chk) chk.classList.toggle('d-none', !active);
        });

        menuSection.classList.toggle('d-none', isInsumo);
        insumoSection.classList.toggle('d-none', !isInsumo);

        if (isInsumo) {
            const sinControl = !!(insumoSinControlSwitch && insumoSinControlSwitch.checked);
            stockModeInput.value = sinControl ? 'sin_control' : 'stock_propio';
            if (ctrlStockEl) ctrlStockEl.checked = !sinControl;
            if (usableRecetasEl) usableRecetasEl.checked = true;
            if (descuentaRecetaEl) descuentaRecetaEl.checked = !sinControl;

            // Style 3 insumo cards
            const iTipo = insumoTipoInput.value || 'cocina';
            const colorMap = { cocina: '#f59e0b', bebidas: '#0284c7', deportivo: '#6d28d9' };
            document.querySelectorAll('.insumo-tipo-card').forEach(card => {
                const active = card.dataset.insumoTipo === iTipo;
                const col = colorMap[card.dataset.insumoTipo] || '#f59e0b';
                card.style.borderColor = active ? col : '#e2e8f0';
                card.style.boxShadow = active ? ('0 0 0 1px ' + col) : 'none';
                card.classList.toggle('bg-light', active);
                const chk = card.querySelector('.insumo-tipo-check');
                if (chk) chk.classList.toggle('d-none', !active);
            });

            precioVentaWrap.classList.add('d-none');
            margenWrap.classList.add('d-none');
            if (precioVenta && (precioVenta.value === '' || isCreateMode)) {
                precioVenta.value = '0';
            }

            if (stockColWrap) stockColWrap.classList.toggle('opacity-50', sinControl);
            if (stockMinColWrap) stockMinColWrap.classList.toggle('opacity-50', sinControl);
            if (stockRecipeHint) stockRecipeHint.classList.toggle('d-none', !sinControl);
        } else {
            const mode = stockModeInput.value || 'receta';
            if (ctrlStockEl) ctrlStockEl.checked = mode === 'stock_propio';
            if (usableRecetasEl) usableRecetasEl.checked = false;
            if (descuentaRecetaEl) descuentaRecetaEl.checked = false;

            const modeColors = { receta: '#10B981', stock_propio: '#0284c7', sin_control: '#64748b' };
            document.querySelectorAll('.stock-mode-card').forEach(card => {
                const active = card.dataset.stockMode === mode;
                const col = modeColors[card.dataset.stockMode] || '#10B981';
                card.style.borderColor = active ? col : '#e2e8f0';
                card.style.boxShadow = active ? ('0 0 0 1px ' + col) : 'none';
                card.classList.toggle('bg-light', active);
                const chk = card.querySelector('.stock-mode-check');
                if (chk) chk.classList.toggle('d-none', !active);
            });

            // Sync category pills
            const curCat = categorySelect ? String(categorySelect.value || '') : '';
            document.querySelectorAll('.product-cat-pill').forEach(btn => {
                const active = curCat !== '' && btn.dataset.catId === curCat;
                btn.classList.toggle('btn-success', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-xs', active);
                btn.classList.toggle('btn-outline-secondary', !active);
                btn.classList.toggle('bg-white', !active);
                btn.classList.toggle('text-dark', !active);
            });

            precioVentaWrap.classList.remove('d-none');
            margenWrap.classList.remove('d-none');

            const noOwnStock = mode !== 'stock_propio';
            if (stockColWrap) stockColWrap.classList.toggle('opacity-50', noOwnStock);
            if (stockMinColWrap) stockMinColWrap.classList.toggle('opacity-50', noOwnStock);
            if (stockRecipeHint) stockRecipeHint.classList.toggle('d-none', !noOwnStock);
        }

        const unitMap = { g: 'g', kg: 'kg', ml: 'ml', l: 'l', unidad: 'Und' };
        const unitLabel = unitMap[unidadSelect.value] || 'Und';
        document.querySelectorAll('.stock-unit-addon').forEach(addon => {
            addon.textContent = unitLabel;
        });

        if (refreshSku) {
            refreshAutoSkuPreview(resolvedTipo);
        }
    }

    function applyCategorySuggestion(catOption) {
        if (!catOption || !catOption.value) return;
        const catControla = catOption.dataset.controla_stock === '1';
        stockModeInput.value = catControla ? 'stock_propio' : 'receta';

        if (visMesasEl) visMesasEl.checked = catOption.dataset.visible_en_mesas === '1';
        if (visMostradorEl) visMostradorEl.checked = catOption.dataset.visible_en_mostrador === '1';
        if (visKovaEl) visKovaEl.checked = catOption.dataset.visible_en_kova === '1';
        if (catOption.dataset.unidad) {
            unidadSelect.value = catOption.dataset.unidad;
        }
    }

    document.querySelectorAll('.scope-card-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const newScope = btn.dataset.scope;
            scopeInput.value = newScope;
            if (newScope === 'insumo') {
                if (isCreateMode && unidadSelect.value === 'unidad') {
                    unidadSelect.value = 'g';
                }
                stockModeInput.value = (insumoSinControlSwitch && insumoSinControlSwitch.checked) ? 'sin_control' : 'stock_propio';
            } else {
                if (isCreateMode) {
                    unidadSelect.value = 'unidad';
                    const opt = categorySelect && categorySelect.selectedIndex >= 0 ? categorySelect.options[categorySelect.selectedIndex] : null;
                    if (opt && opt.value) {
                        applyCategorySuggestion(opt);
                    } else {
                        stockModeInput.value = 'receta';
                    }
                }
            }
            syncFlagsAndUI(true);
        });
    });

    document.querySelectorAll('.product-cat-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!categorySelect) return;
            categorySelect.value = btn.dataset.catId || '';
            const opt = categorySelect.options[categorySelect.selectedIndex];
            if (isCreateMode && opt && opt.value) {
                applyCategorySuggestion(opt);
            }
            syncFlagsAndUI(true);
        });
    });

    if (categorySelect) {
        categorySelect.addEventListener('change', () => {
            const opt = categorySelect.options[categorySelect.selectedIndex];
            if (isCreateMode && opt && opt.value) {
                applyCategorySuggestion(opt);
            }
            syncFlagsAndUI(true);
        });
    }

    document.querySelectorAll('.stock-mode-card').forEach(card => {
        card.addEventListener('click', () => {
            stockModeInput.value = card.dataset.stockMode || 'receta';
            if (stockModeInput.value === 'stock_propio' && unidadSelect.value !== 'unidad') {
                unidadSelect.value = 'unidad';
            }
            syncFlagsAndUI(true);
        });
    });

    document.querySelectorAll('.insumo-tipo-card').forEach(card => {
        card.addEventListener('click', () => {
            insumoTipoInput.value = card.dataset.insumoTipo || 'cocina';
            syncFlagsAndUI(false);
        });
    });

    if (insumoSinControlSwitch) {
        insumoSinControlSwitch.addEventListener('change', () => syncFlagsAndUI(false));
    }

    if (autoSkuSwitch) {
        autoSkuSwitch.addEventListener('change', () => {
            syncAutoSkuMode();
            if (autoSkuSwitch.checked) refreshAutoSkuPreview(resolveTipoFromState());
        });
        syncAutoSkuMode();
    }

    function calculateMargin() {
        const parseNum = (v) => parseFloat(String(v || '0').replace(/\./g, '').replace(',', '.')) || 0;
        const cost = parseNum(precioCompra.value);
        const sale = parseNum(precioVenta.value);
        const diff = sale - cost;
        margenValor.textContent = '$' + new Intl.NumberFormat('es-CO').format(diff);
        margenPorcentaje.textContent = cost > 0 ? ((diff / cost) * 100).toFixed(1) + '%' : (sale > 0 ? '100%' : '0%');
    }

    unidadSelect.addEventListener('change', () => syncFlagsAndUI(false));
    precioCompra.addEventListener('input', calculateMargin);
    precioVenta.addEventListener('input', calculateMargin);

    calculateMargin();
    syncFlagsAndUI(false);
});
</script>
@endpush
@endsection
