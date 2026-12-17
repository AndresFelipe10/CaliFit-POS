@extends('layouts.app')

@section('title', 'Catálogo Maestro de Productos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
        <h1 class="califit-page-title">
            <i class="bi bi-box-seam text-success"></i> Catálogo Maestro de Productos
        </h1>
        <p class="califit-page-subtitle">
            Administración unificada de platos saludables, suplementos deportivos, insumos y recetas de SaborCaliFit.
        </p>
    </div>
    <div class="califit-header-actions">
        <button type="button" class="btn btn-outline-warning text-dark rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#disposableConfigModal">
            <i class="bi bi-box-seam"></i> Desechables ({{ ($disposableSettings['mode'] ?? 'por_plato') === 'por_domicilio' ? 'General' : 'Por plato' }})
        </button>
        <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-journal-text text-success"></i> Gestor de Recetas
        </a>
        <a href="{{ route('products.bulk') }}" class="btn btn-outline-primary rounded-pill px-3">
            <i class="bi bi-lightning-charge-fill"></i> Carga Masiva / CSV
        </a>
        <a href="{{ route('products.create') }}" class="btn btn-califit rounded-pill px-3 shadow-sm">
            <i class="bi bi-plus-circle-fill"></i> Nuevo Producto
        </a>
    </div>
</div>

{{-- Tarjetas de Pestañas y Filtro Rápido por Tipo --}}
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-2 g-md-3 mb-3">
    <div class="col">
        <a href="{{ route('products.index', ['clear_filters' => 1]) }}" class="text-decoration-none d-block h-100" data-clear-sticky-filters="products">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ !request('tipo') ? 'border-start border-4 border-emerald bg-light' : 'bg-white' }}" style="{{ !request('tipo') ? 'border-left-color: #10B981 !important;' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate">Todos</span>
                        <div class="califit-kpi-value text-dark">{{ $totalCount }}</div>
                    </div>
                    <div class="califit-kpi-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-grid-fill"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('products.index', ['tipo' => 'PLATO']) }}" class="text-decoration-none d-block h-100" data-sticky-type-card="products" data-sticky-type-val="PLATO">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ request('tipo') === 'PLATO' ? 'border-start border-4 border-success bg-light' : 'bg-white' }}" style="{{ request('tipo') === 'PLATO' ? 'border-left-color: #10B981 !important;' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate">Platos (Receta)</span>
                        <div class="califit-kpi-value text-success">{{ $platosCount }}</div>
                    </div>
                    <div class="califit-kpi-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-egg-fried"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('products.index', ['tipo' => 'PREPARACION']) }}" class="text-decoration-none d-block h-100" data-sticky-type-card="products" data-sticky-type-val="PREPARACION">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ request('tipo') === 'PREPARACION' ? 'border-start border-4 border-info bg-light' : 'bg-white' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate">Batidos / Prep.</span>
                        <div class="califit-kpi-value text-info">{{ $prepCount }}</div>
                    </div>
                    <div class="califit-kpi-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-cup-hot-fill"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('products.index', ['tipo' => 'bebida']) }}" class="text-decoration-none d-block h-100" data-sticky-type-card="products" data-sticky-type-val="bebida">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ in_array(request('tipo'), ['bebida', 'agua'], true) ? 'border-start border-4 bg-light' : 'bg-white' }}" style="{{ in_array(request('tipo'), ['bebida', 'agua'], true) ? 'border-color: #0284c7 !important;' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate">Bebidas / Aguas</span>
                        <div class="califit-kpi-value" style="color: #0284c7;">{{ $bebidasCount ?? 0 }}</div>
                    </div>
                    <div class="califit-kpi-icon" style="background: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-cup-straw"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('products.index', ['tipo' => 'suplemento']) }}" class="text-decoration-none d-block h-100" data-sticky-type-card="products" data-sticky-type-val="suplemento">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ in_array(request('tipo'), ['SUPLEMENTO', 'suplemento'], true) ? 'border-start border-4 bg-light' : 'bg-white' }}" style="{{ in_array(request('tipo'), ['SUPLEMENTO', 'suplemento'], true) ? 'border-color: #7c3aed !important;' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate">Suplementos</span>
                        <div class="califit-kpi-value" style="color: #6d28d9;">{{ $suplementosCount }}</div>
                    </div>
                    <div class="califit-kpi-icon" style="background-color: #ede9fe; color: #6d28d9;">
                        <i class="bi bi-capsule"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('products.index', ['tipo' => 'INSUMO']) }}" class="text-decoration-none d-block h-100" data-sticky-type-card="products" data-sticky-type-val="INSUMO">
            <div class="card border-0 shadow-sm califit-kpi-card transition-hover {{ request('tipo') === 'INSUMO' ? 'border-start border-4 border-warning bg-light' : 'bg-white' }}">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <span class="califit-kpi-label d-block text-truncate" title="Insumos (g/ml/und)">Insumos (g/ml/und)</span>
                        <div class="califit-kpi-value text-warning">{{ $insumosCount }}</div>
                    </div>
                    <div class="califit-kpi-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-archive-fill"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filtros de Búsqueda -->
<div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
    <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-center" data-sticky-filter="products">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" 
                       name="search" 
                       class="form-control border-start-0 ps-0" 
                       placeholder="Buscar por SKU, nombre del producto o descripción..." 
                       value="{{ request('search') }}">
            </div>
        </div>

        <div class="col-6 col-md-2">
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                <option value="plato" {{ in_array(request('tipo'), ['plato', 'PLATO'], true) ? 'selected' : '' }}>Platos</option>
                <option value="batido" {{ in_array(request('tipo'), ['batido', 'PREPARACION'], true) ? 'selected' : '' }}>Batidos</option>
                <option value="bebida" {{ request('tipo') === 'bebida' ? 'selected' : '' }}>Bebidas y Aguas</option>
                <option value="suplemento" {{ in_array(request('tipo'), ['suplemento', 'SUPLEMENTO'], true) ? 'selected' : '' }}>Suplementos</option>
                <option value="insumo" {{ in_array(request('tipo'), ['insumo', 'INSUMO'], true) ? 'selected' : '' }}>Insumos</option>
            </select>
        </div>

        <div class="col-6 col-md-2">
            <select name="category_id" class="form-select">
                <option value="">Todas las categorías</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="stock_state" class="form-select">
                <option value="">Todo stock</option>
                <option value="disponible" {{ request('stock_state') === 'disponible' ? 'selected' : '' }}>Disponible</option>
                <option value="bajo" {{ request('stock_state') === 'bajo' ? 'selected' : '' }}>Bajo stock</option>
                <option value="agotado" {{ request('stock_state') === 'agotado' ? 'selected' : '' }}>Agotado</option>
                <option value="sin_control" {{ request('stock_state') === 'sin_control' ? 'selected' : '' }}>Sin control</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Todos los estados</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Activos</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>

        <div class="col-12 col-md-12 col-lg-12 text-end d-flex gap-2 justify-content-end mt-2">
            <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold" style="background-color: #10B981;">
                <i class="bi bi-funnel me-1"></i> Filtrar
            </button>
            @if (request()->hasAny(['search', 'category_id', 'status', 'tipo', 'stock_state']))
                <a href="{{ route('products.index', ['clear_filters' => 1]) }}" class="btn btn-light rounded-pill text-secondary" title="Limpiar filtros" data-clear-sticky-filters="products">
                    <i class="bi bi-x-lg"></i> Limpiar
                </a>
            @endif
        </div>
    </form>
</div>

@include('components.bulk-select-bar', [
    'action' => route('products.bulk-destroy'),
    'method' => 'POST',
    'scopeId' => 'bulkProducts',
    'entityName' => 'producto(s)',
    'actionLabel' => 'Eliminar seleccionados',
    'confirmTitle' => 'Eliminar productos seleccionados',
    'allItems' => $allBulkItems ?? null,
])

<!-- Tabla de Productos -->
<div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                    <th class="ps-3" style="width: 38px;">
                        <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkProducts" title="Seleccionar visibles">
                    </th>
                    <th>SKU / Producto</th>
                    <th>Tipo</th>
                    <th>Unidad</th>
                    <th>Stock Físico</th>
                    <th>P. Compra</th>
                    <th>P. Venta</th>
                    <th>Estado</th>
                    <th class="text-end pe-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $prod)
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkProducts" value="{{ $prod->id }}" data-bulk-label="{{ $prod->sku }} - {{ $prod->nombre }}">
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div>
                                    <span class="badge bg-light text-secondary border font-monospace small px-2 py-1">{{ $prod->sku }}</span>
                                    <div class="fw-bold text-dark mt-1">{{ $prod->nombre }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-0.5 align-items-center">
                                        @if($prod->category)
                                            <small class="text-muted"><i class="bi bi-tag me-1"></i>{{ $prod->category->name }}</small>
                                        @endif
                                        @if($prod->visible_en_mesas || $prod->visible_en_kova)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">
                                                {{ $prod->visible_en_mesas && $prod->visible_en_kova ? 'Mesas · KOVA' : ($prod->visible_en_kova ? 'KOVA' : 'Mesas') }}
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.65rem;">Solo Inventario</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @php $tipoMostrar = $prod->tipo ?? strtolower($prod->tipo_producto); @endphp
                            @switch($tipoMostrar)
                                @case('plato')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill fw-semibold">
                                        <i class="bi bi-egg-fried me-1"></i> Plato
                                    </span>
                                    @break
                                @case('bebida')
                                    <span class="badge px-2.5 py-1 rounded-pill fw-semibold" style="background-color: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd;">
                                        <i class="bi bi-cup-straw me-1"></i> Bebida
                                    </span>
                                    @break
                                @case('agua')
                                    <span class="badge px-2.5 py-1 rounded-pill fw-semibold" style="background-color: #cffafe; color: #0891b2; border: 1px solid #a5f3fc;">
                                        <i class="bi bi-droplet-fill me-1"></i> Agua
                                    </span>
                                    @break
                                @case('suplemento')
                                    <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe;">
                                        <i class="bi bi-capsule me-1"></i> Suplemento
                                    </span>
                                    @break
                                @case('insumo')
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2.5 py-1 rounded-pill fw-semibold">
                                        <i class="bi bi-archive me-1"></i> Insumo Base
                                    </span>
                                    @break
                                @case('batido')
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2.5 py-1 rounded-pill fw-semibold">
                                        <i class="bi bi-cup-hot me-1"></i> Batido / Prep.
                                    </span>
                                    @break
                            @endswitch
                        </td>
                        <td>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold">
                                {{ $prod->unidad ?? strtolower($prod->unidad_base) }}
                            </span>
                        </td>
                        <td>
                            @if($prod->usesRecipe())
                                <span class="text-muted small" title="No maneja stock propio: se descuenta por ingredientes en Recetas">
                                    <i class="bi bi-diagram-3 me-1"></i> Por Receta
                                </span>
                            @else
                                <div class="fw-bold {{ (float)$prod->stock <= (float)$prod->stock_minimo ? 'text-danger' : 'text-dark' }}">
                                    {{ $prod->formatted_stock }} <span class="small text-muted">{{ strtolower($prod->unidad_base) }}</span>
                                </div>
                                <small class="text-muted">Mín: {{ \App\Models\Product::formatQuantity($prod->stock_minimo) }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="text-muted">${{ number_format($prod->precio_compra, 0, ',', '.') }}</span>
                        </td>
                        <td>
                            <span class="fw-bold text-dark">${{ number_format($prod->precio_venta, 0, ',', '.') }}</span>
                        </td>
                        <td>
                            <form action="{{ route('products.toggle-status', $prod) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm p-0 border-0" title="Click para alternar estado">
                                    @if ($prod->activo)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                            <i class="bi bi-check-circle-fill me-1"></i> Activo
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill">
                                            <i class="bi bi-x-circle-fill me-1"></i> Inactivo
                                        </span>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                @if($prod->usesRecipe())
                                    <a href="{{ route('recipes.edit', $prod) }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" title="Configurar porciones e insumos de la receta">
                                        <i class="bi bi-journal-text me-1"></i> Receta
                                    </a>
                                @endif
                                <a href="{{ route('products.edit', $prod) }}" class="btn btn-sm btn-light border rounded-pill px-2.5" title="Editar producto">
                                    <i class="bi bi-pencil-square text-secondary"></i>
                                </a>
                                <form action="{{ route('products.duplicate', $prod) }}" method="POST" class="d-inline"
                                      data-confirm="¿Duplicar '{{ $prod->nombre }}' con su configuración{{ $prod->usesRecipe() ? ' y receta' : '' }}?"
                                      data-confirm-title="Duplicar Producto"
                                      data-confirm-btn="Sí, Duplicar"
                                      data-confirm-btn-class="btn-primary"
                                      data-confirm-icon="bi-copy">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border rounded-pill px-2.5" title="Duplicar producto{{ $prod->usesRecipe() ? ' y receta' : '' }}">
                                        <i class="bi bi-copy text-primary"></i>
                                    </button>
                                </form>
                                <form action="{{ route('products.destroy', $prod) }}" method="POST" class="d-inline"
                                      data-confirm="¿Eliminar '{{ $prod->nombre }}' del catálogo? Todas las ventas anteriores y reportes históricos permanecerán intactos."
                                      data-confirm-title="Eliminar Producto"
                                      data-confirm-btn="Sí, Eliminar"
                                      data-confirm-btn-class="btn-danger"
                                      data-confirm-icon="bi-trash3">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Eliminar producto sin afectar ventas anteriores">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            No se encontraron productos registrados con los criterios seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($products->hasPages())
        <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small text-muted">Mostrando {{ $products->firstItem() }} - {{ $products->lastItem() }} de {{ $products->total() }} registros</span>
            {{ $products->links() }}
        </div>
    @endif
</div>
@include('products.partials.disposable-config-modal', [
    'disposableProduct' => $disposableProduct ?? null,
    'disposableSettings' => $disposableSettings ?? [],
])
@endsection
