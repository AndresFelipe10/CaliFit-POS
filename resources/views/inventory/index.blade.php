@extends('layouts.app')

@section('title', 'Control de Inventario e Insumos | SaborCaliFit')

@section('content')
<div class="container-fluid px-2 px-md-3 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="califit-page-title">
                <i class="bi bi-boxes text-success"></i> Inventario y Stock Físico
            </h1>
            <p class="califit-page-subtitle">Control de stock físico de insumos/materia prima (gramos, ml o unidades) y productos de venta directa.</p>
        </div>
        <div class="califit-header-actions">
            <button type="button" class="btn btn-califit btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#entryModal">
                <i class="bi bi-box-arrow-in-down"></i> Entrada por Compra
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#wasteModal">
                <i class="bi bi-trash3"></i> Registrar Merma
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#adjustmentModal">
                <i class="bi bi-sliders"></i> Ajuste por Conteo
            </button>
            <a href="{{ route('inventory.kardex') }}" class="btn btn-dark btn-sm rounded-pill px-3 fw-bold">
                <i class="bi bi-journal-check text-success me-1"></i> Kardex / Descargable
            </a>
            <a href="{{ route('inventory.movements') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-clock-history"></i> Historial Movimientos
            </a>
            <button type="button" class="btn btn-outline-warning text-dark btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#disposableConfigModal">
                <i class="bi bi-box-seam"></i> Desechables ({{ ($disposableSettings['mode'] ?? 'por_plato') === 'por_domicilio' ? 'General' : 'Por plato' }})
            </button>
            <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#stockHelpModal">
                <i class="bi bi-question-circle"></i> ¿Cómo funciona el stock?
            </button>
        </div>
    </div>

    {{-- Tarjetas Resumen de Estado y Alertas --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-danger">
                <span class="califit-kpi-label d-block">Agotados (Stock Cero)</span>
                <div class="califit-kpi-value text-danger">{{ $outOfStockCount }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Sin existencias para recetas</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-warning">
                <span class="califit-kpi-label d-block">Bajo Stock Mínimo</span>
                <div class="califit-kpi-value text-warning">{{ $lowStockCount }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Requieren reposición urgente</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-success">
                <span class="califit-kpi-label d-block">Productos Activos</span>
                <div class="califit-kpi-value text-success">{{ $products->count() }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Insumos y venta directa activos</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-info">
                <span class="califit-kpi-label d-block">Valor Estimado en Stock</span>
                <div class="califit-kpi-value text-dark">${{ number_format($totalEstimatedValue, 0, ',', '.') }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Costo promedio de compra</small>
            </div>
        </div>
    </div>

    {{-- Filtro de Categoría, Tipo, Estado de Stock y Buscador --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('inventory.index') }}" class="row g-2 align-items-end mb-2" id="inventoryFilterForm" data-sticky-filter="inventory">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Buscar</label>
                    <input type="text" name="search" id="inventorySearch" class="form-control form-control-sm" placeholder="SKU o nombre..." value="{{ request('search') }}" autocomplete="off">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Categoría</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach(($categories ?? []) as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Tipo de Inventario</label>
                    <select name="insumo_tipo" id="inventoryInsumoTipoSelect" class="form-select form-select-sm">
                        <option value="">Todos los insumos</option>
                        <option value="cocina" {{ request('insumo_tipo') === 'cocina' ? 'selected' : '' }}>Insumos de Cocina</option>
                        <option value="bebidas" {{ request('insumo_tipo') === 'bebidas' ? 'selected' : '' }}>Insumos de Bebidas</option>
                        <option value="deportivo" {{ request('insumo_tipo') === 'deportivo' ? 'selected' : '' }}>Insumos Deportivos</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Origen</label>
                    <select name="tipo" id="inventoryTipoSelect" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="insumo" {{ in_array(request('tipo'), ['insumo', 'INSUMO'], true) ? 'selected' : '' }}>Solo Insumos</option>
                        <option value="venta_directa" {{ in_array(request('tipo'), ['venta_directa', 'bebida', 'agua', 'suplemento', 'SUPLEMENTO'], true) ? 'selected' : '' }}>Carta con Stock</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Estado Stock</label>
                    <select name="stock_state" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="disponible" {{ request('stock_state') === 'disponible' ? 'selected' : '' }}>Disponible</option>
                        <option value="bajo" {{ request('stock_state') === 'bajo' ? 'selected' : '' }}>Bajo Stock</option>
                        <option value="agotado" {{ request('stock_state') === 'agotado' ? 'selected' : '' }}>Agotado</option>
                        <option value="sin_control" {{ request('stock_state') === 'sin_control' ? 'selected' : '' }}>Sin control</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-success flex-grow-1 fw-semibold"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                    @if(request()->hasAny(['search', 'category_id', 'tipo', 'insumo_tipo', 'stock_state']))
                        <a href="{{ route('inventory.index', ['clear_filters' => 1]) }}" class="btn btn-sm btn-outline-secondary" title="Limpiar" data-clear-sticky-filters="inventory"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
            @php
                $activeInvTipo = (string) request('tipo', '');
                $activeInvInsumoTipo = (string) request('insumo_tipo', '');
            @endphp
            <div class="d-flex flex-wrap gap-1 w-100" role="group">
                <button type="button" class="btn btn-sm btn-outline-success {{ $activeInvTipo === '' && $activeInvInsumoTipo === '' ? 'active' : '' }} inventory-filter-btn flex-fill" data-type="all" data-tipo-val="" data-insumo-val="">Todos ({{ $products->count() }})</button>
                <button type="button" class="btn btn-sm btn-outline-warning text-dark {{ $activeInvInsumoTipo === 'cocina' ? 'active' : '' }} inventory-filter-btn flex-fill" data-type="INSUMO_COCINA" data-tipo-val="" data-insumo-val="cocina"><i class="bi bi-basket2-fill me-1"></i>Insumos de Cocina ({{ ($insumosCocina ?? collect())->count() }})</button>
                <button type="button" class="btn btn-sm {{ $activeInvInsumoTipo === 'bebidas' ? 'active' : '' }} inventory-filter-btn flex-fill" data-type="INSUMO_BEBIDAS" data-tipo-val="" data-insumo-val="bebidas" style="{{ $activeInvInsumoTipo === 'bebidas' ? 'background:#0284c7;color:#fff;border:1px solid #0284c7;' : 'background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;' }}"><i class="bi bi-cup-straw me-1"></i>Insumos de Bebidas ({{ ($insumosBebidas ?? collect())->count() }})</button>
                <button type="button" class="btn btn-sm {{ $activeInvInsumoTipo === 'deportivo' ? 'active' : '' }} inventory-filter-btn flex-fill" data-type="INSUMO_DEPORTIVO" data-tipo-val="" data-insumo-val="deportivo" style="{{ $activeInvInsumoTipo === 'deportivo' ? 'background:#6d28d9;color:#fff;border:1px solid #6d28d9;' : 'background:#ede9fe;color:#6d28d9;border:1px solid #ddd6fe;' }}"><i class="bi bi-capsule me-1"></i>Insumos Deportivos ({{ ($insumosDeportivos ?? collect())->count() }})</button>
                <button type="button" class="btn btn-sm btn-outline-success {{ in_array($activeInvTipo, ['venta_directa', 'bebida', 'agua', 'suplemento', 'SUPLEMENTO'], true) ? 'active' : '' }} inventory-filter-btn flex-fill" data-type="VENTA_DIRECTA" data-tipo-val="venta_directa" data-insumo-val=""><i class="bi bi-shop me-1"></i>Carta con Stock ({{ ($ventaDirecta ?? collect())->count() }})</button>
                <a href="{{ route('recipes.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" title="Platos y batidos descuentan por receta">Por Receta &rarr;</a>
            </div>
        </div>
    </div>

    @include('components.bulk-select-bar', [
        'action' => route('inventory.bulk-destroy'),
        'method' => 'POST',
        'scopeId' => 'bulkInventory',
        'entityName' => 'ítem(s) de inventario',
        'actionLabel' => 'Eliminar seleccionados',
        'confirmTitle' => 'Eliminar ítems de inventario seleccionados',
    ])

    {{-- TABLA DE CATÁLOGO Y ALERTAS --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="inventoryTable">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3" style="width: 38px;">
                            <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkInventory" title="Seleccionar visibles">
                        </th>
                        <th style="width: 100px;">SKU</th>
                        <th>Producto / Insumo</th>
                        <th style="width: 130px;">Tipo / Uso</th>
                        <th class="text-center" style="width: 100px;">Unidad</th>
                        <th class="text-end" style="width: 120px;">Cantidad Actual</th>
                        <th class="text-end" style="width: 105px;">Mínimo</th>
                        <th class="text-center" style="width: 145px;">Estado</th>
                        <th class="text-end" style="width: 130px;">Sugerido Comprar</th>
                        <th class="text-end pe-3" style="width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $p)
                        @php $invRowType = in_array($p->tipo ?? '', ['bebida', 'agua'], true) ? 'BEBIDA' : $p->tipo_producto; @endphp
                        <tr class="inventory-row" data-type="{{ $invRowType }}" data-name="{{ strtolower($p->nombre) }}" data-sku="{{ strtolower($p->sku) }}">
                            <td class="ps-3">
                                <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkInventory" value="{{ $p->id }}" data-bulk-label="{{ $p->sku }} - {{ $p->nombre }}">
                            </td>
                            <td class="fw-bold text-muted small">{{ $p->sku }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $p->nombre }}</div>
                                <small class="text-muted">{{ $p->category->name ?? 'General' }}</small>
                            </td>
                            <td>
                                @php
                                    $invTipoShow = $p->tipo ?? $p->tipo_producto;
                                    $invInsumoKey = $p->insumo_tipo ?: 'cocina';
                                    $typeBadge = match(true) {
                                        $p->tipo_producto === 'INSUMO' && $invInsumoKey === 'bebidas' => ['cls' => '', 'style' => 'background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;', 'icon' => 'bi-cup-straw', 'txt' => 'Insumos de Bebidas'],
                                        $p->tipo_producto === 'INSUMO' && $invInsumoKey === 'deportivo' => ['cls' => '', 'style' => 'background:#ede9fe;color:#6d28d9;border:1px solid #ddd6fe;', 'icon' => 'bi-capsule', 'txt' => 'Insumos Deportivos'],
                                        $p->tipo_producto === 'INSUMO' => ['cls' => 'bg-warning-subtle text-dark border border-warning-subtle', 'style' => '', 'icon' => 'bi-basket2-fill', 'txt' => 'Insumos de Cocina'],
                                        $invTipoShow === 'bebida' => ['cls' => '', 'style' => 'background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;', 'icon' => 'bi-cup-straw', 'txt' => $p->category?->name ?? 'Bebida'],
                                        $invTipoShow === 'agua' => ['cls' => '', 'style' => 'background:#cffafe;color:#0891b2;border:1px solid #a5f3fc;', 'icon' => 'bi-droplet-fill', 'txt' => $p->category?->name ?? 'Agua'],
                                        $p->tipo_producto === 'SUPLEMENTO' => ['cls' => '', 'style' => 'background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;', 'icon' => 'bi-shop', 'txt' => $p->category?->name ?? 'Carta con Stock'],
                                        default => ['cls' => 'bg-light text-dark', 'style' => '', 'icon' => 'bi-box-seam', 'txt' => (string) $invTipoShow],
                                    };
                                @endphp
                                <span class="badge {{ $typeBadge['cls'] }} rounded-pill px-2 py-1 small" style="{{ $typeBadge['style'] }}"><i class="bi {{ $typeBadge['icon'] }} me-1"></i>{{ $typeBadge['txt'] }}</span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $p->uso_label }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-secondary border small">{{ $p->unidad_base }}</span>
                            </td>
                            <td class="text-end fw-black {{ $p->status_stock === 'agotado' ? 'text-danger' : ($p->status_stock === 'bajo' ? 'text-warning' : 'text-dark') }}">
                                {{ $p->controla_stock ? $p->formatted_stock : '—' }}
                            </td>
                            <td class="text-end text-muted small">
                                {{ (float)$p->stock_minimo > 0 ? \App\Models\Product::formatQuantity($p->stock_minimo) : '-' }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $p->status_class }} rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.75rem;">
                                    {{ $p->status_label }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-secondary">
                                @if((float)$p->sugerido_reposicion > 0)
                                    <span class="text-danger fw-bold">+{{ \App\Models\Product::formatQuantity($p->sugerido_reposicion) }}</span>
                                @else
                                    <span class="text-muted small">Al día</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-outline-success btn-sm p-1" title="Entrada de Compra" onclick="openEntryForProduct({{ $p->id }}, '{{ addslashes($p->nombre) }}', '{{ $p->unidad_base }}')">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm p-1" title="Registrar Merma" onclick="openWasteForProduct({{ $p->id }}, '{{ addslashes($p->nombre) }}', '{{ $p->unidad_base }}')">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm p-1" title="Ajuste Conteo Físico" onclick="openAdjustmentForProduct({{ $p->id }}, '{{ addslashes($p->nombre) }}', {{ (float)$p->stock }}, '{{ $p->unidad_base }}')">
                                        <i class="bi bi-sliders"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No hay productos registrados en el inventario.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL AYUDA E1: ¿CÓMO FUNCIONA EL STOCK? --}}
<div class="modal fade" id="stockHelpModal" tabindex="-1" aria-labelledby="stockHelpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-dark text-white py-3 rounded-top-4">
                <h5 class="modal-title fw-bold" id="stockHelpModalLabel">
                    <i class="bi bi-question-circle-fill text-info me-2"></i>¿Cómo funciona el stock en SaborCaliFit?
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark"><i class="bi bi-archive text-warning me-1"></i> ¿Qué es un Insumo?</h6>
                            <p class="small text-muted mb-0">Es la materia prima que compras para cocinar (ej. carne, pollo, arroz, frijoles). <strong>Solo vive en Inventario y Recetas</strong>; nunca aparece como producto suelto en ventas ni en KOVA.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark"><i class="bi bi-diagram-3 text-success me-1"></i> ¿Qué es una Receta?</h6>
                            <p class="small text-muted mb-0">Es la fórmula de un Plato o Batido (ej. 150 g de pollo + 120 g de arroz). Los platos <strong>no tienen stock propio</strong>: si falta un ingrediente obligatorio en inventario, el plato pasa automáticamente a <em>No disponible / Agotado</em>.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark"><i class="bi bi-cash-coin text-primary me-1"></i> ¿Qué se descuenta y cuándo?</h6>
                            <ul class="small text-muted mb-0 ps-3">
                                <li><strong>Bebidas, Aguas y Suplementos:</strong> descuentan su propio stock por unidad al vender en mostrador, facturar mesa o confirmar pedido en KOVA.</li>
                                <li><strong>Platos y Batidos:</strong> descuentan los gramos/ml de sus ingredientes al confirmar la venta o pedido de domicilio.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark"><i class="bi bi-shield-check text-info me-1"></i> "Sin stock" vs "Sin control de stock"</h6>
                            <p class="small text-muted mb-0">
                                <strong>Agotado (Stock 0):</strong> bloquea la venta del ítem o plato que lo requiere.<br>
                                <strong>Sin control de stock:</strong> ideal para sal, aceite o condimentos. Aparecen al armar recetas, <strong>pero nunca se descuentan ni bloquean ventas</strong>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-dark rounded-pill px-4" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 1: ENTRADA POR COMPRA CON CONVERSIÓN EN VIVO --}}
<div class="modal fade" id="entryModal" tabindex="-1" aria-labelledby="entryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('inventory.entries.store') }}">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold" id="entryModalLabel">
                        <i class="bi bi-box-arrow-in-down text-success me-1"></i> Registrar Entrada por Compra
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label for="entry_product_id" class="form-label small fw-semibold">Producto / Insumo:</label>
                        <select name="product_id" id="entry_product_id" class="form-select" required onchange="onEntryProductChange()">
                            <option value="">-- Seleccionar Producto --</option>
                            @foreach(($allInventoryProducts ?? $products) as $p)
                                <option value="{{ $p->id }}" data-base="{{ $p->unidad_base }}" data-unidad="{{ $p->unidad ?? \App\Support\CatalogClassification::unitFromLegacy($p->unidad_base) }}" data-cost="{{ $p->precio_compra }}">
                                    {{ $p->nombre }} (Medida: {{ $p->unidad_base }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="purchase_quantity" class="form-label small fw-semibold">Cantidad Comprada:</label>
                            <input type="text" inputmode="decimal" name="purchase_quantity" id="purchase_quantity" class="form-control font-monospace cop-qty-input" value="1" placeholder="Ej: 5 ó 5.000" required oninput="calculateEntryConversion()">
                            <small class="text-muted" style="font-size: 0.7rem;">Miles con punto (`5.000`), decimales con coma (`2,5`).</small>
                        </div>
                        <div class="col-6">
                            <label for="purchase_unit" class="form-label small fw-semibold">Unidad de Compra:</label>
                            <select name="purchase_unit" id="purchase_unit" class="form-select" required onchange="calculateEntryConversion()">
                                <option value="unidad">Unidades (und)</option>
                                <option value="gramo">Gramos (g)</option>
                                <option value="libra">Libras (1 lb = 500 g)</option>
                                <option value="kilo">Kilos (1 kg = 1.000 g)</option>
                                <option value="mililitro">Mililitros (ml)</option>
                                <option value="litro">Litros (1 lt = 1.000 ml)</option>
                            </select>
                            <small class="text-muted d-block mt-1" id="entryUnitHint" style="font-size: 0.7rem;">Usa únicamente la medida del producto seleccionado.</small>
                        </div>
                    </div>

                    {{-- Indicador en Vivo de Conversión --}}
                    <div class="alert alert-success py-2 px-3 mb-3 small d-flex align-items-center gap-2" id="entryConversionPreviewBox">
                        <i class="bi bi-info-circle-fill text-success fs-5"></i>
                        <span id="entryConversionPreviewText">Se ingresarán automáticamente: <strong>500 g</strong> al stock</span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="entry_cost_price" class="form-label small fw-semibold">Nuevo Precio Compra (opcional):</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">$</span>
                                <input type="text" inputmode="numeric" name="cost_price" id="entry_cost_price" class="form-control currency-input" placeholder="0">
                            </div>
                        </div>
                        <div class="col-6">
                            <label for="entry_supplier_id" class="form-label small fw-semibold">Proveedor:</label>
                            <select name="supplier_id" id="entry_supplier_id" class="form-select form-select-sm">
                                <option value="">-- Opcional --</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="entry_invoice_number" class="form-label small fw-semibold">N° Factura / Remisión:</label>
                            <input type="text" name="invoice_number" id="entry_invoice_number" class="form-control form-control-sm" placeholder="Ej: FAC-1029">
                        </div>
                        <div class="col-6">
                            <label for="entry_notes" class="form-label small fw-semibold">Notas / Observaciones:</label>
                            <input type="text" name="notes" id="entry_notes" class="form-control form-control-sm" placeholder="Ej: Compra semanal">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-califit btn-sm px-3">
                        <i class="bi bi-check-circle me-1"></i> Guardar Entrada
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: REGISTRAR MERMA O PÉRDIDA --}}
<div class="modal fade" id="wasteModal" tabindex="-1" aria-labelledby="wasteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('inventory.waste.store') }}">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-2">
                    <h6 class="modal-title fw-bold" id="wasteModalLabel">
                        <i class="bi bi-trash3 me-1"></i> Registrar Merma / Pérdida
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label for="waste_product_id" class="form-label small fw-semibold">Producto / Insumo:</label>
                        <select name="product_id" id="waste_product_id" class="form-select" required>
                            <option value="">-- Seleccionar --</option>
                            @foreach(($allInventoryProducts ?? $products) as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }} (Stock: {{ $p->formatted_stock }} {{ $p->unidad_base }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="waste_quantity" class="form-label small fw-semibold">Cantidad a Deducir (en unidad base):</label>
                        <input type="text" inputmode="decimal" name="quantity" id="waste_quantity" class="form-control font-monospace cop-qty-input" placeholder="Ej: 500 ó 5.000" required>
                        <small class="text-muted">Gramos para sólidos, ml para líquidos o unidades. Miles con punto (`5.000`), decimales con coma (`2,5`).</small>
                    </div>

                    <div class="mb-2">
                        <label for="waste_reason" class="form-label small fw-semibold">Motivo de la Merma:</label>
                        <input type="text" name="reason" id="waste_reason" class="form-control" placeholder="Ej: Producto dañado por cadena de frío, vencimiento, merma de cocción..." required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">
                        <i class="bi bi-trash3 me-1"></i> Confirmar Merma
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 3: AJUSTE POR CONTEO FÍSICO --}}
<div class="modal fade" id="adjustmentModal" tabindex="-1" aria-labelledby="adjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('inventory.adjustment.store') }}">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold" id="adjustmentModalLabel">
                        <i class="bi bi-sliders me-1"></i> Ajuste por Conteo Físico Real
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label for="adj_product_id" class="form-label small fw-semibold">Producto / Insumo:</label>
                        <select name="product_id" id="adj_product_id" class="form-select" required onchange="onAdjProductChange()">
                            <option value="">-- Seleccionar --</option>
                            @foreach(($allInventoryProducts ?? $products) as $p)
                                <option value="{{ $p->id }}" data-stock="{{ (float)$p->stock }}" data-unit="{{ $p->unidad_base }}">
                                    {{ $p->nombre }} (Stock Teórico: {{ $p->formatted_stock }} {{ $p->unidad_base }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="adj_real_stock" class="form-label small fw-semibold">Conteo Físico Real Encontrado:</label>
                        <input type="text" inputmode="decimal" name="real_stock" id="adj_real_stock" class="form-control font-monospace cop-qty-input" placeholder="Ej: 5 ó 5.000" required oninput="calculateAdjDiff()">
                        <div class="mt-1 small" id="adjDiffText">Diferencia: 0</div>
                    </div>

                    <div class="mb-2">
                        <label for="adj_reason" class="form-label small fw-semibold">Motivo del Ajuste:</label>
                        <input type="text" name="reason" id="adj_reason" class="form-control" placeholder="Ej: Conteo físico semanal, corrección de inventario" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-check-circle me-1"></i> Aplicar Ajuste Físico
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Buscador en tiempo real de inventario
    document.getElementById('inventorySearch').addEventListener('input', filterInventoryTable);

    // Filtros por botón sincronizados con formulario y persistencia
    document.querySelectorAll('.inventory-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.inventory-filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tipoSel = document.getElementById('inventoryTipoSelect');
            const insumoSel = document.getElementById('inventoryInsumoTipoSelect');
            const filterForm = document.getElementById('inventoryFilterForm');
            if ((tipoSel || insumoSel) && filterForm) {
                if (tipoSel) tipoSel.value = btn.dataset.tipoVal || '';
                if (insumoSel) insumoSel.value = btn.dataset.insumoVal || '';
                const hasOtherFilters = Boolean(
                    (document.getElementById('inventorySearch')?.value || '').trim() ||
                    filterForm.querySelector('select[name="category_id"]')?.value ||
                    filterForm.querySelector('select[name="stock_state"]')?.value
                );
                if ((!tipoSel || !tipoSel.value) && (!insumoSel || !insumoSel.value) && !hasOtherFilters) {
                    try { localStorage.removeItem('califit_sticky_filter_inventory'); } catch (e) {}
                    window.location.href = "{{ route('inventory.index', ['clear_filters' => 1]) }}";
                    return;
                }
                filterForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                filterForm.submit();
                return;
            }
            filterInventoryTable();
        });
    });

    onEntryProductChange();
});

function filterInventoryTable() {
    const term = document.getElementById('inventorySearch').value.toLowerCase().trim();
    const activeType = document.querySelector('.inventory-filter-btn.active').dataset.type;

    document.querySelectorAll('.inventory-row').forEach(row => {
        const name = row.dataset.name;
        const sku = row.dataset.sku;
        const type = row.dataset.type;

        const matchesText = name.includes(term) || sku.includes(term);
        const matchesType = activeType === 'all' || type === activeType;

        if (matchesText && matchesType) {
            row.classList.remove('d-none');
        } else {
            row.classList.add('d-none');
        }
    });
}

const ENTRY_UNIT_CATALOG = {
    GRAMO: [
        { value: 'gramo', label: 'Gramos (g)' },
        { value: 'libra', label: 'Libras (1 lb = 500 g)' },
        { value: 'kilo', label: 'Kilos (1 kg = 1.000 g)' },
    ],
    MILILITRO: [
        { value: 'mililitro', label: 'Mililitros (ml)' },
        { value: 'litro', label: 'Litros (1 lt = 1.000 ml)' },
    ],
    UNIDAD: [
        { value: 'unidad', label: 'Unidades (und)' },
    ],
};

function syncEntryPurchaseUnits() {
    const prodSel = document.getElementById('entry_product_id');
    const unitSel = document.getElementById('purchase_unit');
    const hintEl = document.getElementById('entryUnitHint');
    if (!prodSel || !unitSel) return;

    const opt = prodSel.options[prodSel.selectedIndex];
    const hasProd = Boolean(opt && opt.value);
    const baseUnit = hasProd ? (opt.dataset.base || 'UNIDAD').toUpperCase() : null;
    const prodUnidad = hasProd ? (opt.dataset.unidad || '').toLowerCase() : '';

    let optionsList = [];
    if (!baseUnit) {
        optionsList = [
            ...ENTRY_UNIT_CATALOG.UNIDAD,
            ...ENTRY_UNIT_CATALOG.GRAMO,
            ...ENTRY_UNIT_CATALOG.MILILITRO,
        ];
        if (hintEl) hintEl.textContent = 'Selecciona un producto para restringir su medida.';
    } else {
        optionsList = ENTRY_UNIT_CATALOG[baseUnit] || ENTRY_UNIT_CATALOG.UNIDAD;
        if (hintEl) {
            hintEl.textContent = baseUnit === 'UNIDAD'
                ? 'Bloqueado en Unidades porque este producto se maneja por UNIDAD.'
                : (baseUnit === 'GRAMO'
                    ? 'Solo unidades de peso compatibles (g / lb / kg) -> stock en GRAMO.'
                    : 'Solo unidades de volumen compatibles (ml / lt) -> stock en MILILITRO.');
        }
    }

    const prevValue = unitSel.value;
    unitSel.innerHTML = optionsList.map(o => `<option value="${o.value}">${o.label}</option>`).join('');

    // Preseleccionar la unidad con la que se creó el producto (o mantener una compatible)
    let defaultVal = optionsList[0].value;
    if (baseUnit === 'GRAMO') {
        defaultVal = prodUnidad === 'kg' ? 'kilo' : 'gramo';
    } else if (baseUnit === 'MILILITRO') {
        defaultVal = prodUnidad === 'l' ? 'litro' : 'mililitro';
    } else if (baseUnit === 'UNIDAD') {
        defaultVal = 'unidad';
    } else if (optionsList.some(o => o.value === prevValue)) {
        defaultVal = prevValue;
    }
    unitSel.value = defaultVal;
}

function onEntryProductChange() {
    syncEntryPurchaseUnits();
    calculateEntryConversion();
}

function calculateEntryConversion() {
    const qty = window.parseCopQty ? window.parseCopQty(document.getElementById('purchase_quantity').value) : (parseFloat(document.getElementById('purchase_quantity').value) || 0);
    const unit = document.getElementById('purchase_unit').value;
    const sel = document.getElementById('entry_product_id');
    const opt = sel.options[sel.selectedIndex];
    const baseUnit = opt && opt.value ? (opt.dataset.base || 'UNIDAD') : 'UNIDAD';

    let factor = 1;
    let explanation = '';

    if (unit === 'libra') {
        factor = 500;
        explanation = 'Factor oficial SaborCaliFit: 1 lb = 500 g';
    } else if (unit === 'kilo') {
        factor = 1000;
        explanation = 'Factor: 1 kg = 1.000 g';
    } else if (unit === 'litro') {
        factor = 1000;
        explanation = 'Factor: 1 lt = 1.000 ml';
    } else {
        factor = 1;
        explanation = 'Entrada directa en la medida del producto';
    }

    const converted = qty * factor;
    const textBox = document.getElementById('entryConversionPreviewText');
    const formattedConverted = window.formatCopQty ? window.formatCopQty(converted) : converted.toLocaleString('es-CO');
    textBox.innerHTML = `Se ingresarán automáticamente al stock: <strong>${formattedConverted} ${baseUnit}</strong> (${explanation})`;
}

function openEntryForProduct(productId, name, baseUnit) {
    const sel = document.getElementById('entry_product_id');
    sel.value = productId;
    onEntryProductChange();
    const modal = new bootstrap.Modal(document.getElementById('entryModal'));
    modal.show();
}

function openWasteForProduct(productId, name, baseUnit) {
    const sel = document.getElementById('waste_product_id');
    sel.value = productId;
    const modal = new bootstrap.Modal(document.getElementById('wasteModal'));
    modal.show();
}

function openAdjustmentForProduct(productId, name, currentStock, baseUnit) {
    const sel = document.getElementById('adj_product_id');
    sel.value = productId;
    document.getElementById('adj_real_stock').value = window.formatCopQty ? window.formatCopQty(currentStock) : currentStock;
    onAdjProductChange();
    const modal = new bootstrap.Modal(document.getElementById('adjustmentModal'));
    modal.show();
}

function onAdjProductChange() {
    calculateAdjDiff();
}

function calculateAdjDiff() {
    const sel = document.getElementById('adj_product_id');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.dataset.stock) return;

    const theoretical = parseFloat(opt.dataset.stock) || 0;
    const real = window.parseCopQty ? window.parseCopQty(document.getElementById('adj_real_stock').value) : (parseFloat(document.getElementById('adj_real_stock').value) || 0);
    const diff = real - theoretical;
    const unit = opt.dataset.unit || '';
    const diffFmt = window.formatCopQty ? window.formatCopQty(Math.abs(diff)) : Math.abs(diff).toLocaleString('es-CO');
    const realFmt = window.formatCopQty ? window.formatCopQty(real) : real.toLocaleString('es-CO');

    const textEl = document.getElementById('adjDiffText');
    if (Math.abs(diff) < 0.0005) {
        textEl.textContent = `Diferencia: 0 ${unit} · Stock final: ${realFmt} ${unit} (Conteo exacto)`;
        textEl.className = 'mt-1 small text-success fw-bold';
    } else if (diff > 0) {
        textEl.textContent = `Diferencia: +${diffFmt} ${unit} · Stock final: ${realFmt} ${unit} (Sobrante físico a favor)`;
        textEl.className = 'mt-1 small text-primary fw-bold';
    } else {
        textEl.textContent = `Diferencia: -${diffFmt} ${unit} · Stock final: ${realFmt} ${unit} (Faltante físico / Merma no registrada)`;
        textEl.className = 'mt-1 small text-danger fw-bold';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    try {
        const params = new URLSearchParams(window.location.search);
        const entryProdId = params.get('entry_product_id');
        if (entryProdId) {
            openEntryForProduct(entryProdId, '', '');
        } else if (params.get('open_entry') === '1') {
            const modalEl = document.getElementById('entryModal');
            if (modalEl) new bootstrap.Modal(modalEl).show();
        }
    } catch (e) {}
});
</script>
@include('products.partials.disposable-config-modal', [
    'disposableProduct' => $disposableProduct ?? null,
    'disposableSettings' => $disposableSettings ?? [],
])
@endsection
