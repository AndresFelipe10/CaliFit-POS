@extends('layouts.app')

@section('title', 'Fórmulas de Recetas por Porción')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #111827;">
            <i class="bi bi-journal-text me-2" style="color: #10B981;"></i>Fórmulas de Recetas por Porción
        </h3>
        <p class="text-muted small mb-0">
            Control de despiece e ingeniería de menú: aquí aparecen los productos clasificados como <strong>Plato (Carta)</strong> y <strong>Batido / Preparación</strong> (en g, ml o unidades).
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('recipes.create') }}" class="btn text-white rounded-pill px-3 fw-semibold shadow-sm" style="background-color: #10B981; border-color: #10B981;">
            <i class="bi bi-plus-circle-fill me-1"></i> Crear Receta
        </a>
        <a href="{{ route('products.index', ['tipo' => 'PLATO']) }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
            <i class="bi bi-egg-fried me-1"></i> Ver Platos en Carta
        </a>
        <a href="{{ route('additions.index') }}" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
            <i class="bi bi-plus-square-fill me-1"></i> Adiciones y Extras
        </a>
    </div>
</div>

{{-- Banner Informativo del Motor de Recetas --}}
<div class="card border-0 shadow-sm rounded-4 bg-white p-3 mb-4 border-start border-4 border-emerald" style="border-left-color: #10B981 !important;">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success fs-4">
            <i class="bi bi-shield-check"></i>
        </div>
        <div>
            <h6 class="fw-bold mb-1 text-dark">Política de Descuento Atómico y Cero Stock Negativo</h6>
            <p class="text-muted small mb-0">
                Al cobrar un plato en el punto de venta, el sistema descuenta automáticamente del inventario los gramos, mililitros o unidades exactas configuradas en esta receta. Si algún insumo no cuenta con existencias suficientes, la venta no se procesa para evitar saldos negativos.
            </p>
        </div>
    </div>
</div>

<!-- Barra de Búsqueda y Filtros de Recetas -->
<div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
    <form method="GET" action="{{ route('recipes.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text"
                       name="search"
                       class="form-control border-start-0 ps-0"
                       placeholder="Buscar plato por nombre, SKU o descripción..."
                       value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-3">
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
            <select name="status" class="form-select">
                <option value="">Todos los estados</option>
                <option value="configured" {{ request('status') === 'configured' ? 'selected' : '' }}>Configuradas</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Sin ingredientes</option>
            </select>
        </div>
        <div class="col-md-2 text-end d-flex gap-2">
            <button type="submit" class="btn text-white rounded-pill flex-grow-1 fw-semibold" style="background-color: #10B981;">
                Buscar
            </button>
            @if (request()->hasAny(['search', 'category_id', 'status']))
                <a href="{{ route('recipes.index') }}" class="btn btn-light rounded-pill text-secondary" title="Limpiar búsqueda">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Tabla de Platos y Estado de Recetas -->
<div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                    <th class="ps-3">Plato / Prep.</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th>Insumos Configurados</th>
                    <th class="text-end pe-3">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dishes as $dish)
                    @php
                        $hasRecipe = $dish->receta && $dish->receta->items->isNotEmpty();
                        $itemsCount = $dish->receta ? $dish->receta->items->count() : 0;
                        $groupsCount = $dish->optionGroups ? $dish->optionGroups->count() : 0;
                        $hasOptions = $groupsCount > 0;
                        $isConfigured = $hasRecipe || $hasOptions;
                    @endphp
                    <tr>
                        <td class="ps-3">
                            <span class="badge bg-light text-secondary border font-monospace small px-2 py-1">{{ $dish->sku }}</span>
                            <span class="badge {{ $dish->tipo_producto === 'PREPARACION' ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' }} rounded-pill px-2 py-0.5 ms-1" style="font-size: 0.7rem;">
                                {{ $dish->tipo_producto === 'PREPARACION' ? 'Batido / Prep.' : 'Plato' }}
                            </span>
                            <div class="fw-bold text-dark mt-1">{{ $dish->nombre }}</div>
                            @if($dish->descripcion)
                                <small class="text-muted d-block text-truncate" style="max-width: 210px;">{{ $dish->descripcion }}</small>
                            @endif
                        </td>
                        <td>
                            @if($dish->category)
                                <span class="badge bg-light text-dark border">{{ $dish->category->name }}</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="fw-bold text-dark">${{ number_format($dish->precio_venta, 0, ',', '.') }}</span>
                        </td>
                        <td>
                            @if ($isConfigured)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                    <i class="bi bi-check2-circle me-1"></i> Configurada ({{ $itemsCount }} base{{ $hasOptions ? " · {$groupsCount} grupos" : '' }})
                                </span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2 py-1 rounded-pill">
                                    <i class="bi bi-exclamation-circle me-1"></i> Sin ingredientes
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($isConfigured)
                                <div class="d-flex flex-wrap gap-1" style="max-width: 220px;">
                                    @if ($dish->receta)
                                        @foreach ($dish->receta->items->take(3) as $item)
                                            <span class="badge bg-light text-secondary border small">
                                                {{ $item->ingredient->nombre ?? 'Insumo' }}: {{ (float)$item->cantidad_por_porcion }}{{ strtolower($item->unidad) == 'mililitro' ? 'ml' : (strtolower($item->unidad) == 'unidad' ? ' und' : 'g') }}
                                            </span>
                                        @endforeach
                                        @if($dish->receta->items->count() > 3)
                                            <span class="badge bg-light text-muted border small">+{{ $dish->receta->items->count() - 3 }} más</span>
                                        @endif
                                    @endif
                                    @if ($hasOptions)
                                        @foreach ($dish->optionGroups as $grp)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">
                                                {{ $grp->nombre }} ({{ $grp->options->count() }})
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                            @else
                                <small class="text-danger"><i class="bi bi-info-circle me-1"></i>Requiere configuración para descontar inventario</small>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex align-items-center gap-1 justify-content-end flex-nowrap">
                                <a href="{{ route('recipes.edit', $dish) }}" class="btn btn-sm text-white rounded-pill px-2.5 fw-semibold shadow-sm text-nowrap" style="background-color: #10B981;">
                                    <i class="bi bi-sliders me-1"></i> {{ $isConfigured ? 'Editar' : 'Configurar' }}
                                </a>
                                <form action="{{ route('recipes.duplicate', $dish) }}" method="POST" class="d-inline"
                                      data-confirm="¿Duplicar '{{ $dish->nombre }}' con toda su receta base y grupos de opciones?"
                                      data-confirm-title="Duplicar Receta y Plato"
                                      data-confirm-btn="Sí, Duplicar"
                                      data-confirm-btn-class="btn-primary"
                                      data-confirm-icon="bi-copy">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" title="Duplicar plato + receta + grupos de opciones">
                                        <i class="bi bi-copy"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            No hay platos registrados en el catálogo de tipo PLATO.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($dishes->hasPages())
        <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small text-muted">Mostrando {{ $dishes->firstItem() }} - {{ $dishes->lastItem() }} de {{ $dishes->total() }} platos</span>
            {{ $dishes->links() }}
        </div>
    @endif
</div>
@endsection
