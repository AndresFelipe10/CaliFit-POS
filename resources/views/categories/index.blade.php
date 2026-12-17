@extends('layouts.app')

@section('title', 'Categorías de Productos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
    <div>
        <h1 class="califit-page-title"><i class="bi bi-tags text-success"></i> Categorías del Menú</h1>
        <p class="califit-page-subtitle">Define las secciones de tu carta visibles en <strong>Mesas, Mostrador y KOVA</strong> (ej. Ejecutivos, Bandejas, Bebidas, Batidos, Platos Especiales).</p>
    </div>
    @can('create', App\Models\Category::class)
        <div class="califit-header-actions">
            <a href="{{ route('categories.create') }}" class="btn btn-califit rounded-pill px-3 shadow-sm">
                <i class="bi bi-plus-circle-fill"></i> Nueva Categoría
            </a>
        </div>
    @endcan
</div>

<div class="card card-custom p-3 bg-white mb-4">
    <form method="GET" action="{{ route('categories.index') }}" class="row g-2 align-items-center" data-sticky-filter="categories">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" 
                       name="search" 
                       class="form-control border-start-0 ps-0" 
                       placeholder="Buscar por nombre o descripción..." 
                       value="{{ $search }}">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach(['plato' => 'Platos', 'batido' => 'Batidos', 'bebida' => 'Bebidas', 'agua' => 'Aguas', 'suplemento' => 'Suplementos', 'insumo' => 'Insumos'] as $tk => $tl)
                    <option value="{{ $tk }}" {{ request('tipo') === $tk ? 'selected' : '' }}>{{ $tl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select name="controla_stock" class="form-select">
                <option value="">Stock: Todos</option>
                <option value="1" {{ request('controla_stock') === '1' ? 'selected' : '' }}>Con stock propio</option>
                <option value="0" {{ request('controla_stock') === '0' ? 'selected' : '' }}>Sin stock propio</option>
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary rounded-pill px-3">Filtrar</button>
            @if ($search || request()->hasAny(['tipo', 'controla_stock']))
                <a href="{{ route('categories.index', ['clear_filters' => 1]) }}" class="btn btn-light rounded-pill px-3 text-secondary" data-clear-sticky-filters="categories">Limpiar</a>
            @endif
        </div>
    </form>
</div>

@can('create', App\Models\Category::class)
    @include('components.bulk-select-bar', [
        'action' => route('categories.bulk-destroy'),
        'method' => 'POST',
        'scopeId' => 'bulkCategories',
        'entityName' => 'categoría(s)',
        'actionLabel' => 'Eliminar seleccionadas',
        'confirmTitle' => 'Eliminar categorías seleccionadas',
    ])
@endcan

<div class="card card-custom p-0 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th class="ps-3" style="width: 38px;">
                        <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkCategories" title="Seleccionar visibles">
                    </th>
                    <th>Nombre</th>
                    <th>Estilo y Regla Sugerida</th>
                    <th>Visibilidad por Canal</th>
                    <th>Productos</th>
                    <th>Estado</th>
                    <th class="text-end pe-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkCategories" value="{{ $category->id }}" data-bulk-label="{{ $category->name }} ({{ $category->products_count }} productos)">
                        </td>
                        <td class="fw-semibold">
                            @php
                                $catTipoKey = $category->tipo ?? 'plato';
                                $catIconMeta = match ($catTipoKey) {
                                    'bebida' => ['icon' => 'bi-cup-straw', 'bg' => '', 'style' => 'background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;'],
                                    'agua' => ['icon' => 'bi-droplet-fill', 'bg' => '', 'style' => 'background:#cffafe;color:#0891b2;border:1px solid #a5f3fc;'],
                                    'batido' => ['icon' => 'bi-cup-hot-fill', 'bg' => 'bg-info-subtle text-info', 'style' => ''],
                                    'suplemento' => ['icon' => 'bi-capsule', 'bg' => '', 'style' => 'background:#ede9fe;color:#6d28d9;border:1px solid #ddd6fe;'],
                                    'insumo' => ['icon' => 'bi-archive-fill', 'bg' => 'bg-warning-subtle text-warning', 'style' => ''],
                                    default => ['icon' => 'bi-egg-fried', 'bg' => 'bg-success-subtle text-success', 'style' => ''],
                                };
                            @endphp
                            <div class="d-flex align-items-center gap-2">
                                <span class="p-2 {{ $catIconMeta['bg'] }} rounded-3 d-inline-flex align-items-center justify-content-center" style="{{ $catIconMeta['style'] }}min-width:34px;min-height:34px;">
                                    <i class="bi {{ $catIconMeta['icon'] }}"></i>
                                </span>
                                <div>
                                    <div>{{ $category->name }}</div>
                                    @if ($category->description)
                                        <small class="text-muted fw-normal">{{ $category->description }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge rounded-pill px-2 py-1 text-capitalize" style="{{ $catIconMeta['style'] ?: 'background:#f1f5f9;color:#0f172a;border:1px solid #e2e8f0;' }}">
                                <i class="bi {{ $catIconMeta['icon'] }} me-1"></i>{{ $catTipoKey }}
                            </span>
                            @if ($category->controla_stock)
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1">Con stock ({{ $category->unidad ?? 'unidad' }})</span>
                            @else
                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1">Sin stock propio</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @if ($category->visible_en_mesas || $category->visible_en_mostrador || $category->visible_en_kova)
                                    @if ($category->visible_en_mesas)<span class="badge bg-success-subtle text-success border border-success-subtle">Mesas</span>@endif
                                    @if ($category->visible_en_mostrador)<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Mostrador</span>@endif
                                    @if ($category->visible_en_kova)<span class="badge bg-dark text-white">KOVA</span>@endif
                                @else
                                    <span class="badge bg-secondary-subtle text-dark border"><i class="bi bi-eye-slash me-1"></i>Oculto en Ventas y KOVA</span>
                                @endif
                                @if ($category->controla_stock)
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle"><i class="bi bi-box-seam me-1"></i>Inventario</span>
                                @endif
                                @if ($category->usable_en_recetas)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle"><i class="bi bi-journal-check me-1"></i>Recetas</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border px-2.5 py-1.5 rounded-pill">
                                <i class="bi bi-box-seam me-1 text-primary"></i> {{ $category->products_count }} productos
                            </span>
                        </td>
                        <td>
                            @if ($category->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                    <i class="bi bi-check-circle-fill me-1"></i> Activa
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1">
                                    <i class="bi bi-dash-circle-fill me-1"></i> Inactiva
                                </span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-2">
                                @can('update', $category)
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Editar">
                                        <i class="bi bi-pencil-fill me-1"></i> Editar
                                    </a>
                                @endcan

                                @can('delete', $category)
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" class="d-inline"
                                          data-confirm="¿Estás seguro de eliminar la categoría '{{ $category->name }}'?"
                                          data-confirm-title="¿Eliminar Categoría?"
                                          data-confirm-btn="Sí, Eliminar Categoría">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                            <i class="bi bi-trash-fill me-1"></i> Eliminar
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-tags display-4 d-block mb-2 text-secondary opacity-50"></i>
                            No se encontraron categorías registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($categories->hasPages())
        <div class="p-3 border-top">
            {{ $categories->links() }}
        </div>
    @endif
</div>
@endsection
