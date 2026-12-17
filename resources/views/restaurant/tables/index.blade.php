@extends('layouts.app')

@section('title', 'Salón y Mesas | SaborCaliFit')

@section('content')
<div class="container-fluid px-2 px-md-3 py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h1 class="califit-page-title">
                <i class="bi bi-grid-3x3-gap-fill text-success"></i> Salón y Mesas
            </h1>
            <p class="califit-page-subtitle">Gestión en tiempo real de mesas y comandas del salón.</p>
        </div>
        <div class="califit-header-actions">
            @if(auth()->user()?->isAdmin())
                <button type="button" class="btn btn-califit btn-sm rounded-pill px-3 shadow-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalNuevaMesa">
                    <i class="bi bi-plus-circle-fill"></i> Nueva Mesa
                </button>
            @endif
            <a href="{{ route('pos.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-3 text-nowrap">
                <i class="bi bi-calculator"></i> Ir al POS
            </a>
            <a href="{{ route('restaurant.dispatch.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 text-nowrap">
                <i class="bi bi-bicycle"></i> Despacho / Domicilios
            </a>
        </div>
    </div>

    <div id="tablesLiveRegion">
    {{-- Resumen de Estados --}}
    @php
        $totalTables = $tables->count();
        $availableCount = $tables->where('status', 'available')->count();
        $occupiedCount = $tables->where('status', 'occupied')->count();
        $billedCount = $tables->where('status', 'billed')->count();
    @endphp
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center">
                <span class="califit-kpi-label d-block">Total Mesas</span>
                <div class="califit-kpi-value text-dark">{{ $totalTables }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-success">
                <span class="califit-kpi-label d-block">Libres</span>
                <div class="califit-kpi-value text-success">{{ $availableCount }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-danger">
                <span class="califit-kpi-label d-block">Ocupadas</span>
                <div class="califit-kpi-value text-danger">{{ $occupiedCount }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card text-center border-start border-4 border-warning">
                <span class="califit-kpi-label d-block">En Cobro</span>
                <div class="califit-kpi-value text-warning">{{ $billedCount }}</div>
            </div>
        </div>
    </div>

    {{-- Pedidos KOVA recibidos en Salón sin mesa asignada todavía --}}
    @if(isset($unassignedKovaOrders) && $unassignedKovaOrders->isNotEmpty())
        @php $mesasLibresKova = $tables->where('status', 'available')->where('is_active', true); @endphp
        <div class="card border-0 shadow-sm rounded-4 mb-3 border-start border-4 border-primary" style="background: #F5F3FF;">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary rounded-pill px-3 py-1.5"><i class="bi bi-qr-code-scan me-1"></i> Pedidos KOVA en Tienda</span>
                        <span class="small fw-semibold text-dark">Identificados por nombre — asigna la mesa antes o al facturar</span>
                    </div>
                    <a href="{{ route('restaurant.orders.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Ver todas las Comandas</a>
                </div>
                <div class="row g-2">
                    @foreach($unassignedKovaOrders as $ko)
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="bg-white rounded-3 border p-2.5 h-100 d-flex flex-column justify-content-between gap-2 shadow-xs">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-primary font-monospace small">{{ $ko->order_number }}</span>
                                        <span class="fw-black text-success">${{ number_format($ko->total, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="fw-bold text-dark mt-0.5"><i class="bi bi-person-fill text-primary me-1"></i>{{ $ko->customer_name ?: 'Cliente KOVA' }}</div>
                                    <div class="small text-muted text-truncate" title="{{ $ko->items->pluck('product.nombre')->filter()->join(', ') }}">
                                        {{ $ko->items->sum('quantity') }} ítem(s): {{ $ko->items->map(fn ($it) => (int)$it->quantity . 'x ' . ($it->product->nombre ?? 'Plato'))->join(', ') }}
                                    </div>
                                </div>
                                <div class="d-flex gap-1.5 align-items-center pt-1 border-top">
                                    @if($mesasLibresKova->isNotEmpty())
                                        <form action="{{ route('restaurant.orders.change-table', $ko) }}" method="POST" class="d-flex gap-1 flex-grow-1 m-0">
                                            @csrf
                                            <select name="table_id" class="form-select form-select-sm" required>
                                                <option value="" disabled selected>Asignar mesa...</option>
                                                @foreach($mesasLibresKova as $ml)
                                                    <option value="{{ $ml->id }}">{{ $ml->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-success fw-semibold px-2.5 text-nowrap">Asignar</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('restaurant.orders.show', $ko) }}" class="btn btn-sm btn-outline-dark fw-semibold px-2.5 text-nowrap">
                                        Abrir / Cobrar
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Buscador rápido para salones con muchas mesas (ej. 50 mesas) --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3 p-2.5 bg-white">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text"
                           id="salonTableSearchInput"
                           class="form-control border-start-0 ps-0"
                           placeholder="Buscar mesa, cliente o teléfono (ej. Mesa 14, Carlos, 312...)"
                           oninput="filterSalonTables()"
                           autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" onclick="clearSalonTableFilter()" title="Limpiar filtro">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="d-flex flex-wrap gap-1 w-100" role="group">
                    <button type="button" class="btn btn-sm btn-dark salon-status-pill active flex-fill text-nowrap" data-status="all" onclick="setSalonStatusFilter('all', this)">
                        Todas ({{ $totalTables }})
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success salon-status-pill flex-fill text-nowrap" data-status="available" onclick="setSalonStatusFilter('available', this)">
                        Libres ({{ $availableCount }})
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger salon-status-pill flex-fill text-nowrap" data-status="occupied" onclick="setSalonStatusFilter('occupied', this)">
                        Ocupadas ({{ $occupiedCount }})
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary salon-status-pill flex-fill text-nowrap" data-status="kova" onclick="setSalonStatusFilter('kova', this)">
                        KOVA
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning salon-status-pill flex-fill text-nowrap" data-status="billed" onclick="setSalonStatusFilter('billed', this)">
                        En Cobro ({{ $billedCount }})
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Cuadrícula Compacta de Alta Densidad Táctil --}}
    <div class="row row-cols-2 row-cols-md-4 row-cols-xl-6 g-3" id="salonTablesGrid">
        @forelse($tables as $table)
            @php
                $isAvailable = $table->status === 'available';
                $isOccupied = $table->status === 'occupied';
                $isBilled = $table->status === 'billed';
                $activeOrder = $table->activeOrder;
                $isKovaOrder = $activeOrder && ! empty($activeOrder->external_reference);
                $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
                    $table->name,
                    $activeOrder?->order_number,
                    $activeOrder?->customer_name,
                    $activeOrder?->delivery_phone,
                    $activeOrder?->external_reference,
                    $isKovaOrder ? 'kova' : '',
                ]))));

                $borderColor = $isAvailable ? '#10B981' : ($isOccupied ? '#EF4444' : '#F59E0B');
                $badgeBg = $isAvailable ? 'badge-status-available' : ($isOccupied ? 'badge-status-occupied' : 'badge-status-billed');
                $statusText = $isAvailable ? 'LIBRE' : ($isOccupied ? 'OCUPADA' : 'EN COBRO');
            @endphp
            <div class="col salon-table-col"
                 data-status="{{ $table->status }}"
                 data-kova="{{ $isKovaOrder ? '1' : '0' }}"
                 data-search="{{ $searchHaystack }}">
                <div class="card h-100 shadow-sm rounded-3 border-2 d-flex flex-column overflow-hidden" 
                     style="border-color: {{ $borderColor }} !important; min-height: 215px;">
                    {{-- Encabezado de la tarjeta --}}
                    <div class="card-header bg-white border-0 p-2 d-flex justify-content-between align-items-center gap-1">
                        <div class="d-flex align-items-center gap-1 min-w-0">
                            <span class="badge {{ $badgeBg }} rounded-pill px-2 py-1 fw-bold" style="font-size: 0.66rem;">
                                {{ $statusText }}
                            </span>
                            @if(! $table->is_active)
                                <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-1.5" style="font-size: 0.62rem;">Inactiva</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            @if($isKovaOrder)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-1.5" style="font-size: 0.64rem;" title="Pedido enviado desde KOVA">
                                    KOVA
                                </span>
                            @endif
                            <span class="badge bg-light text-muted border" style="font-size: 0.66rem;" title="Capacidad">
                                <i class="bi bi-people-fill me-1"></i>{{ $activeOrder->guest_count ?? $table->capacity }}
                            </span>
                            @if(auth()->user()?->isAdmin())
                                <button type="button"
                                        class="btn btn-light btn-sm border p-0 d-inline-flex align-items-center justify-content-center"
                                        style="width: 24px; height: 24px;"
                                        title="Editar mesa"
                                        onclick="openEditTableModal({{ $table->id }}, '{{ addslashes($table->name) }}', {{ (int) $table->capacity }}, {{ $table->is_active ? 'true' : 'false' }})">
                                    <i class="bi bi-pencil text-secondary" style="font-size: 0.68rem;"></i>
                                </button>
                                @if($isAvailable)
                                    <form method="POST" action="{{ route('restaurant.tables.destroy', $table) }}" class="m-0 d-inline" data-confirm="¿Eliminar '{{ $table->name }}' del salón? Las ventas e historial anteriores no se verán afectados.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-light btn-sm border p-0 d-inline-flex align-items-center justify-content-center"
                                                style="width: 24px; height: 24px;"
                                                title="Eliminar mesa">
                                            <i class="bi bi-trash3 text-danger" style="font-size: 0.68rem;"></i>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Cuerpo de la tarjeta --}}
                    <div class="card-body p-2 text-center d-flex flex-column justify-content-center">
                        <h5 class="fw-bold text-dark mb-1 text-truncate" title="{{ $table->name }}">{{ $table->name }}</h5>

                        @if(($isOccupied || $isBilled) && $activeOrder)
                            <div class="bg-light rounded p-1.5 mb-1 text-start" style="font-size: 0.74rem;">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <span class="fw-bold text-secondary font-monospace">{{ $activeOrder->order_number }}</span>
                                    <span class="text-muted text-nowrap"><i class="bi bi-clock"></i> {{ $activeOrder->created_at->diffForHumans(null, true) }}</span>
                                </div>
                                @if(! empty($activeOrder->customer_name))
                                    <div class="fw-bold text-dark text-truncate mt-1" title="{{ $activeOrder->customer_name }}">
                                        <i class="bi bi-person-fill text-primary me-1"></i>{{ $activeOrder->customer_name }}
                                    </div>
                                @endif
                                @if(! empty($activeOrder->delivery_phone))
                                    <div class="text-muted font-monospace text-truncate" style="font-size: 0.7rem;" title="Teléfono del cliente">
                                        <i class="bi bi-telephone-fill text-success me-1"></i>{{ $activeOrder->delivery_phone }}
                                    </div>
                                @endif
                                <div class="fw-black text-success mt-1" style="font-size: 0.88rem; color: #10B981 !important;">
                                    ${{ number_format($activeOrder->total, 0, ',', '.') }}
                                </div>
                            </div>
                        @else
                            <div class="text-success small py-2">
                                <i class="bi bi-check-circle fs-5 d-block"></i>
                                <span style="font-size: 0.75rem;">Mesa Disponible</span>
                            </div>
                        @endif
                    </div>

                    {{-- Acciones Rápidas (Touch Targets >= 44px) --}}
                    <div class="card-footer bg-white border-0 p-2 pt-0 mt-auto">
                        @if($isAvailable)
                            <button type="button" 
                                    class="btn btn-outline-success w-100 fw-bold d-flex align-items-center justify-content-center py-2" 
                                    style="min-height: 44px; font-size: 0.82rem;" 
                                    onclick="openTableModal({{ $table->id }}, '{{ addslashes($table->name) }}')">
                                <i class="bi bi-plus-circle me-1"></i> Abrir Mesa
                            </button>
                        @elseif($activeOrder)
                            <div class="vstack gap-1.5">
                                <a href="{{ route('restaurant.orders.show', $activeOrder) }}" 
                                   class="btn btn-sm btn-califit w-100 fw-bold d-flex align-items-center justify-content-center py-2" 
                                   style="min-height: 40px; font-size: 0.82rem;">
                                    <i class="bi bi-receipt me-1"></i> Ver / Tandas
                                </a>
                                <div class="row g-1">
                                    <div class="col-6">
                                        <a href="{{ route('prints.orders.kitchen', ['order' => $activeOrder, 'batch' => 'all', 'preview' => 1]) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-dark w-100 py-1 px-1 text-truncate d-block"
                                           style="font-size: 0.71rem;"
                                           title="Ver Comanda 80mm">
                                            Comanda
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <form action="{{ route('restaurant.orders.pre-bill', $activeOrder) }}" method="POST" target="_blank" class="m-0" onsubmit="setTimeout(() => window.location.reload(), 600)">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-warning w-100 py-1 px-1 text-truncate"
                                                    style="font-size: 0.71rem;"
                                                    title="Generar Pre-cuenta en nueva pestaña">
                                                Pre-cuenta
                                            </button>
                                        </form>
                                    </div>
                                    <div class="col-12">
                                        <a href="{{ route('restaurant.orders.show', $activeOrder) }}#cobro"
                                           class="btn btn-sm btn-outline-success w-100 py-1 px-2 fw-semibold d-flex align-items-center justify-content-center gap-1"
                                           style="font-size: 0.74rem;"
                                           title="Ir a cobrar comanda">
                                            <i class="bi bi-wallet2"></i> Cobrar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 py-5 text-center text-muted">
                <i class="bi bi-grid display-4 d-block mb-2 text-secondary opacity-50"></i>
                <p>No hay mesas registradas en el salón.</p>
            </div>
        @endforelse
    </div>
    </div>
</div>

{{-- MODAL PARA ABRIR MESA --}}
<div class="modal fade" id="openTableModal" tabindex="-1" aria-labelledby="openTableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <form id="openTableForm" method="POST" action="" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <input type="hidden" name="items" id="openTableItemsJson" value="[]">

            <div class="modal-header bg-dark text-white py-2.5 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center mb-0" id="openTableModalLabel">
                    <i class="bi bi-door-open-fill text-success me-2 fs-5"></i>
                    <span>Apertura de Mesa: <span id="modalTableName" class="text-success fw-bold">Mesa</span></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-3 p-lg-4 bg-light bg-opacity-50">
                <div class="row g-3 align-items-start">
                    {{-- COLUMNA IZQUIERDA: SELECCIÓN Y CONFIGURACIÓN DEL PLATO --}}
                    <div class="col-lg-7">
                        <div class="bg-white border rounded-4 p-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="bi bi-1-circle-fill text-success me-1"></i>Elige un Plato o Producto (Opcional)
                                </span>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">Paso 1</span>
                            </div>

                            @include('restaurant.partials.product-picker', [
                                'prefix' => 'openTable',
                                'products' => $products ?? collect(),
                                'categories' => $categories ?? collect(),
                                'onChangeFn' => 'onOpenTableProductChange',
                                'placeholder' => 'Buscar plato, batido, suplemento o categoría...',
                            ])

                            {{-- Tarjeta contextual de configuración cuando hay un producto elegido --}}
                            <div id="openTableSelectedConfigCard" class="mt-3 p-3 rounded-4 border border-success border-opacity-50 bg-success bg-opacity-10 d-none">
                                <div class="d-flex justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom border-success border-opacity-25">
                                    <div class="min-w-0">
                                        <span class="badge bg-success text-white mb-1" style="font-size: 0.68rem;">Configurando para Comanda</span>
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" id="openTableConfigDishTitle">Producto</h6>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 shrink-0">
                                        <span class="fw-black text-success font-monospace" id="openTableConfigDishBasePrice">$0</span>
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;" onclick="clearOpenTableProductSearch()">
                                            <i class="bi bi-x-lg me-1"></i>Cambiar
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2.5 mb-2.5 align-items-end">
                                    <div class="col-12 col-sm-auto">
                                        <label class="form-label small fw-semibold text-dark mb-1 d-block">Cantidad:</label>
                                        <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden" style="height: 36px;">
                                            <button type="button" class="btn btn-light border-0 border-end rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('openTable', -1)" aria-label="Disminuir cantidad">
                                                <i class="bi bi-dash-lg"></i>
                                            </button>
                                            <input type="number" id="openTableProductQty" class="form-control border-0 rounded-0 text-center fw-bold no-spinners bg-white px-1" style="width: 48px; min-width: 48px; flex: 0 0 48px; height: 34px;" value="1" min="1" step="1" oninput="window.CALIFIT_STAGE_UX.syncSelectedCard('openTable')">
                                            <button type="button" class="btn btn-light border-0 border-start rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('openTable', 1)" aria-label="Aumentar cantidad">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm">
                                        <label class="form-label small fw-semibold text-dark mb-1">Notas / Prep.:</label>
                                        <input type="text" id="openTableProductNotes" class="form-control form-control-sm bg-white" style="height: 36px;" placeholder="Ej: Término 3/4, sin sal">
                                    </div>
                                </div>

                                {{-- Opciones seleccionables del plato (Proteína, Grano, Bebida) --}}
                                <div id="openTableOptionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none"></div>

                                {{-- Adiciones del plato seleccionado --}}
                                @if(isset($adiciones) && $adiciones->count() > 0)
                                    <div id="openTableAdditionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <label class="form-label small fw-bold text-success mb-0">
                                                <i class="bi bi-plus-square-dotted me-1"></i>Adiciones para este plato:
                                            </label>
                                            <small class="text-muted" style="font-size: 0.72rem;">Ajusta cantidades con + / -</small>
                                        </div>
                                        <div class="d-flex flex-column gap-1.5" style="max-height: 210px; overflow-y: auto; overflow-x: hidden;">
                                            @foreach($adiciones as $add)
                                                <div class="d-flex justify-content-between align-items-center gap-2 bg-light bg-opacity-75 px-2.5 py-2 rounded-3 border stage-addition-row">
                                                    <div style="min-width: 0; flex: 1;">
                                                        <div class="small fw-semibold text-dark lh-sm">{{ $add->nombre }}</div>
                                                        <small class="text-success fw-bold">+${{ number_format($add->precio, 0, ',', '.') }}</small>
                                                    </div>
                                                    <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden shrink-0" style="height: 30px;">
                                                        <button type="button" class="btn btn-light border-0 border-end rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold" style="width: 30px; height: 28px;" onclick="adjustOpenTableAddQty({{ $add->id }}, -1)" aria-label="Quitar {{ $add->nombre }}">-</button>
                                                        <span class="small fw-bold text-center open-table-add-qty" style="min-width: 28px;" id="openTableAddQty_{{ $add->id }}" data-id="{{ $add->id }}" data-name="{{ $add->nombre }}" data-price="{{ $add->precio }}">0</span>
                                                        <button type="button" class="btn btn-light border-0 border-start rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold text-success" style="width: 30px; height: 28px;" onclick="adjustOpenTableAddQty({{ $add->id }}, 1)" aria-label="Agregar {{ $add->nombre }}">+</button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <button type="button" id="btnAddOpenTableItem" class="btn btn-success w-100 py-2.5 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-between gap-2 px-3 mt-2 text-start lh-sm" onclick="addOpenTableStagedItem()">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <i class="bi bi-plus-circle-fill shrink-0"></i>
                                        <span>Añadir "<span id="openTableAddBtnDishName">Plato</span>" a la Comanda</span>
                                    </span>
                                    <span class="badge bg-white text-success font-monospace fs-6 px-2.5 py-1 shrink-0 text-nowrap" id="openTableAddBtnLivePrice">$0</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: DATOS DE LA MESA + RESUMEN EN VIVO DE LA COMANDA --}}
                    <div class="col-lg-5">
                        <div class="bg-white border rounded-4 p-3 shadow-xs mb-3">
                            <div class="small fw-bold text-dark mb-2">
                                <i class="bi bi-person-badge text-success me-1"></i>Datos de Apertura de Mesa
                            </div>
                            <div class="row g-2">
                                <div class="col-8">
                                    <label for="openTableWaiterName" class="form-label small fw-semibold text-dark mb-1">Mesero Responsable: <span class="text-danger">*</span></label>
                                    <input type="text" name="waiter_name" id="openTableWaiterName"
                                           class="form-control form-control-sm fw-semibold"
                                           value="{{ explode(' ', trim(auth()->user()->name ?? ''))[0] ?? 'Mesero' }}"
                                           placeholder="Nombre del mesero" required>
                                </div>
                                <div class="col-4">
                                    <label for="guest_count" class="form-label small fw-semibold text-dark mb-1">Comensales: <span class="text-danger">*</span></label>
                                    <input type="number" name="guest_count" id="guest_count" class="form-control form-control-sm text-center fw-bold" value="2" min="1" max="99" required>
                                </div>
                                <div class="col-12">
                                    <label for="order_notes" class="form-label small fw-semibold text-dark mb-1">Notas Generales de Mesa (opcional):</label>
                                    <input type="text" name="notes" id="order_notes" class="form-control form-control-sm" placeholder="Ej: Terraza, cliente frecuente...">
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border rounded-4 p-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="bi bi-2-circle-fill text-success me-1"></i>Platos en Comanda Inicial
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" id="openTableStagedCountBadge">0 ítems</span>
                            </div>
                            <div class="table-responsive border rounded-3 bg-white" style="max-height: 290px; overflow-y: auto;">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light small sticky-top">
                                        <tr>
                                            <th>Ítem</th>
                                            <th class="text-center" style="width: 14%;">Cant.</th>
                                            <th style="width: 26%;">Adiciones</th>
                                            <th style="width: 22%;">Notas</th>
                                            <th class="text-end" style="width: 10%;">Quitar</th>
                                        </tr>
                                    </thead>
                                    <tbody id="openTableStagedTbody">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3 small">Sin platos agregados (se abrirá la mesa vacía).</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span id="openTableStageFooterStatus" class="badge bg-light text-secondary border px-2.5 py-1.5">Opcional: elige platos o abre la mesa directamente</span>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-califit btn-sm px-4 fw-bold shadow-sm" id="btnSubmitOpenTable">
                        <i class="bi bi-check-circle me-1"></i> Abrir Mesa e Iniciar Comanda
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL PARA CREAR NUEVA MESA (SOLO ADMINISTRADOR) --}}
@if(auth()->user()?->isAdmin())
<div class="modal fade" id="modalNuevaMesa" tabindex="-1" aria-labelledby="modalNuevaMesaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('restaurant.tables.store') }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header text-white py-3 px-4" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                <h6 class="modal-title fw-bold d-flex align-items-center mb-0" id="modalNuevaMesaLabel">
                    <i class="bi bi-plus-circle-fill text-success me-2 fs-5"></i>
                    <span>Registrar Nueva Mesa</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label for="tableNameInput" class="form-label fw-bold text-dark small">
                        Nombre o Número de Mesa <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control rounded-3 py-2 px-3 @error('name') is-invalid @enderror" 
                           id="tableNameInput" 
                           name="name" 
                           placeholder="Ej: Mesa 9, Barra 1, Terraza 2" 
                           required 
                           maxlength="50"
                           data-sanitize="none" 
                           autocomplete="off">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                        Permite números y letras (ej: "Mesa 9"). Identificador único en el salón.
                    </small>
                </div>

                <div class="mb-2">
                    <label for="tableCapacityInput" class="form-label fw-bold text-dark small">
                        Capacidad de Personas (Comensales)
                    </label>
                    <input type="number" 
                           class="form-control rounded-3 py-2 px-3 @error('capacity') is-invalid @enderror" 
                           id="tableCapacityInput" 
                           name="capacity" 
                           value="4" 
                           min="1" 
                           max="50">
                    @error('capacity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                        Cantidad estimada de puestos o sillas (por defecto 4).
                    </small>
                </div>
            </div>

            <div class="modal-footer bg-light py-2.5 px-4 d-flex justify-content-end gap-2 border-top">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold text-secondary" data-bs-dismiss="modal">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" style="background-color: #10B981; border-color: #10B981;">
                    <i class="bi bi-check-lg me-1"></i> Guardar Mesa
                </button>
            </div>
        </form>
    </div>
</div>
{{-- MODAL PARA EDITAR MESA EXISTENTE (SOLO ADMINISTRADOR) --}}
<div class="modal fade" id="modalEditarMesa" tabindex="-1" aria-labelledby="modalEditarMesaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editTableForm" method="POST" action="" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            @method('PUT')
            <div class="modal-header text-white py-3 px-4" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                <h6 class="modal-title fw-bold d-flex align-items-center mb-0" id="modalEditarMesaLabel">
                    <i class="bi bi-pencil-square text-success me-2 fs-5"></i>
                    <span>Editar Mesa</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label for="editTableNameInput" class="form-label fw-bold text-dark small">Nombre o Número de Mesa <span class="text-danger">*</span></label>
                    <input type="text" class="form-control rounded-3 py-2 px-3" id="editTableNameInput" name="name" required maxlength="50" data-sanitize="none" autocomplete="off">
                </div>
                <div class="mb-3">
                    <label for="editTableCapacityInput" class="form-label fw-bold text-dark small">Capacidad de Personas</label>
                    <input type="number" class="form-control rounded-3 py-2 px-3" id="editTableCapacityInput" name="capacity" min="1" max="50" value="4">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="editTableActiveSwitch" name="is_active" value="1" checked>
                    <label class="form-check-label small fw-bold text-dark" for="editTableActiveSwitch">Mesa activa y disponible para asignar en Salón / KOVA</label>
                </div>
            </div>
            <div class="modal-footer bg-light py-2.5 px-4 d-flex justify-content-end gap-2 border-top">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold text-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-califit rounded-pill px-4 fw-bold shadow-sm">
                    <i class="bi bi-check-lg me-1"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@include('restaurant.partials.dish-options-helper', ['products' => $products ?? collect()])

<script>
let salonStatusFilter = 'all';

function openEditTableModal(id, name, capacity, isActive) {
    const form = document.getElementById('editTableForm');
    if (form) form.action = `/restaurant/tables/${id}`;
    const inpName = document.getElementById('editTableNameInput');
    if (inpName) inpName.value = name || '';
    const inpCap = document.getElementById('editTableCapacityInput');
    if (inpCap) inpCap.value = capacity || 4;
    const sw = document.getElementById('editTableActiveSwitch');
    if (sw) sw.checked = Boolean(isActive);
    const modalEl = document.getElementById('modalEditarMesa');
    if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

function setSalonStatusFilter(status, btn) {
    salonStatusFilter = status || 'all';
    document.querySelectorAll('.salon-status-pill').forEach(el => {
        const active = el === btn;
        el.classList.toggle('active', active);
        if (el.dataset.status === 'all') {
            el.classList.toggle('btn-dark', active);
            el.classList.toggle('btn-outline-secondary', !active);
        }
    });
    filterSalonTables();
}

function filterSalonTables() {
    const inp = document.getElementById('salonTableSearchInput');
    const q = (inp ? inp.value : '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    document.querySelectorAll('.salon-table-col').forEach(col => {
        const st = col.dataset.status || '';
        const isKova = col.dataset.kova === '1';
        const hay = (col.dataset.search || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const matchStatus = salonStatusFilter === 'all'
            || (salonStatusFilter === 'kova' ? isKova : st === salonStatusFilter);
        const matchQuery = q === '' || hay.includes(q);
        col.classList.toggle('d-none', !(matchStatus && matchQuery));
    });
}

function clearSalonTableFilter() {
    const inp = document.getElementById('salonTableSearchInput');
    if (inp) inp.value = '';
    const allBtn = document.querySelector('.salon-status-pill[data-status="all"]');
    setSalonStatusFilter('all', allBtn);
}

let openTableStagedItems = [];
let allOpenTableOptions = [];

document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('openTableProductSelect');
    if (sel) {
        allOpenTableOptions = Array.from(sel.querySelectorAll('option')).map(opt => ({
            value: opt.value,
            text: opt.textContent.trim(),
            name: opt.dataset.name || opt.textContent.split(' - ')[0].trim(),
            price: opt.dataset.price || '0',
            isDish: opt.dataset.isDish || '0'
        }));
    }
});

function openTableModal(tableId, tableName) {
    // Limpieza de backdrops y estilos residuales
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');

    const submitBtn = document.getElementById('btnSubmitOpenTable');
    if (submitBtn) {
        submitBtn.disabled = false;
        if (submitBtn.dataset.originalHtml) {
            submitBtn.innerHTML = submitBtn.dataset.originalHtml;
        }
    }

    document.getElementById('modalTableName').textContent = tableName;
    const form = document.getElementById('openTableForm');
    form.action = `/restaurant/tables/${tableId}/open`;
    
    // Resetear formulario
    openTableStagedItems = [];
    document.getElementById('openTableItemsJson').value = '[]';
    document.getElementById('guest_count').value = '2';
    document.getElementById('order_notes').value = '';
    
    const waiterInput = document.getElementById('openTableWaiterName');
    if (waiterInput && !waiterInput.value) {
        waiterInput.value = "{{ explode(' ', trim(auth()->user()->name ?? ''))[0] ?? 'Mesero' }}";
    }
    
    clearOpenTableProductSearch();
    renderOpenTableStagedTable();

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('openTableModal'));
    modal.show();
}

function filterOpenTableProducts() {
    if (window.CALIFIT_PICKER) window.CALIFIT_PICKER.filter('openTable');
}

function clearOpenTableProductSearch() {
    if (window.CALIFIT_PICKER) {
        window.CALIFIT_PICKER.clear('openTable');
        return;
    }
    const sel = document.getElementById('openTableProductSelect');
    if (sel) {
        sel.value = '';
        onOpenTableProductChange(false);
    }
}

function onOpenTableProductChange(syncInput = true) {
    const sel = document.getElementById('openTableProductSelect');
    const opt = sel.options[sel.selectedIndex];
    const isDish = opt ? opt.dataset.isDish === '1' : false;
    const sec = document.getElementById('openTableAdditionsSection');

    if (syncInput && opt && opt.value) {
        const searchInput = document.getElementById('openTableProductSearch');
        if (searchInput) {
            searchInput.value = opt.dataset.name || opt.text.split(' - ')[0].trim();
        }
    }

    if (sec) {
        if (isDish) {
            sec.classList.remove('d-none');
        } else {
            sec.classList.add('d-none');
            document.querySelectorAll('.open-table-add-qty').forEach(el => el.textContent = '0');
        }
    }

    if (typeof window.renderDishOptionGroupsUI === 'function') {
        window.renderDishOptionGroupsUI('openTableOptionsSection', opt ? opt.value : '', 'openTable');
    }
    if (window.CALIFIT_STAGE_UX) {
        window.CALIFIT_STAGE_UX.syncSelectedCard('openTable');
    }
}

function adjustOpenTableAddQty(id, delta) {
    const el = document.getElementById(`openTableAddQty_${id}`);
    if (!el) return;
    let qty = parseInt(el.textContent) || 0;
    qty = Math.max(0, qty + delta);
    el.textContent = qty;
    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncSelectedCard('openTable');
}

function addOpenTableStagedItem() {
    const sel = document.getElementById('openTableProductSelect');
    const pid = parseInt(sel.value);
    if (!pid) {
        califitNotify('Selecciona un producto o plato para añadir a la comanda inicial.', 'warning', 'Producto Requerido');
        return;
    }

    const optRes = typeof window.collectDishOptionGroupsSelection === 'function'
        ? window.collectDishOptionGroupsSelection('openTableOptionsSection')
        : { ok: true, optionIds: [], labels: [] };
    if (!optRes.ok) return;

    const opt = sel.options[sel.selectedIndex];
    const name = opt.dataset.name || opt.text.split(' - ')[0].trim();
    const qty = parseFloat(document.getElementById('openTableProductQty').value) || 1;
    const notes = document.getElementById('openTableProductNotes').value.trim();

    const adds = [];
    document.querySelectorAll('.open-table-add-qty').forEach(el => {
        const q = parseInt(el.textContent) || 0;
        if (q > 0) {
            adds.push({
                addition_id: parseInt(el.dataset.id),
                name: el.dataset.name,
                quantity: q
            });
        }
    });

    const combinedNotes = [optRes.skipNote, notes].filter(Boolean).join(' | ');

    openTableStagedItems.push({
        product_id: pid,
        name: name,
        quantity: qty,
        notes: combinedNotes || null,
        additions: adds,
        options: optRes.optionIds,
        optionLabels: optRes.labels
    });

    // Resetear formulario
    clearOpenTableProductSearch();
    document.getElementById('openTableProductQty').value = 1;
    document.getElementById('openTableProductNotes').value = '';
    document.querySelectorAll('.open-table-add-qty').forEach(el => el.textContent = '0');
    const sec = document.getElementById('openTableAdditionsSection');
    if (sec) sec.classList.add('d-none');
    if (typeof window.clearDishOptionGroupsUI === 'function') {
        window.clearDishOptionGroupsUI('openTableOptionsSection');
    }

    renderOpenTableStagedTable();
}

function removeOpenTableStagedItem(idx) {
    openTableStagedItems.splice(idx, 1);
    renderOpenTableStagedTable();
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function renderOpenTableStagedTable() {
    const tbody = document.getElementById('openTableStagedTbody');
    const countBadge = document.getElementById('openTableStagedCountBadge');
    tbody.innerHTML = '';

    if (countBadge) {
        countBadge.textContent = `${openTableStagedItems.length} ítem(s)`;
    }

    if (openTableStagedItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3 small">Sin platos agregados (se abrirá la mesa vacía).</td></tr>';
        document.getElementById('openTableItemsJson').value = '[]';
        if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('openTable', 0);
        return;
    }

    openTableStagedItems.forEach((item, idx) => {
        const tr = document.createElement('tr');
        const addsText = item.additions && item.additions.length > 0 
            ? item.additions.map(a => `<span class="badge bg-light text-dark border">+${escapeHtml(a.name)} (x${escapeHtml(a.quantity)})</span>`).join(' ') 
            : '<span class="text-muted small">Ninguna</span>';
        
        const optsText = item.optionLabels && item.optionLabels.length > 0
            ? '<div class="d-flex flex-wrap gap-1 mt-1">' + item.optionLabels.map(o => `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">${escapeHtml(o)}</span>`).join('') + '</div>'
            : '';

        tr.innerHTML = `
            <td><strong class="text-dark small">${escapeHtml(item.name)}</strong>${optsText}</td>
            <td class="text-center"><span class="badge bg-dark-subtle text-dark">${escapeHtml(item.quantity)}</span></td>
            <td><small>${addsText}</small></td>
            <td><small class="text-muted">${escapeHtml(item.notes || '-')}</small></td>
            <td class="text-end">
                <button type="button" class="btn btn-outline-danger btn-sm p-0 rounded-circle d-flex align-items-center justify-content-center ms-auto" style="width: 24px; height: 24px;" onclick="removeOpenTableStagedItem(${idx})" title="Eliminar plato">
                    <i class="bi bi-trash" style="font-size: 0.7rem;"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('openTableItemsJson').value = JSON.stringify(openTableStagedItems);
    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('openTable', openTableStagedItems.length);
}

document.getElementById('openTableForm').addEventListener('submit', function(e) {
    if (window.CALIFIT_STAGE_UX && !window.CALIFIT_STAGE_UX.guardBeforeSubmit('openTable', 'btnAddOpenTableItem', 'la comanda inicial')) {
        e.preventDefault();
        return false;
    }
    document.getElementById('openTableItemsJson').value = JSON.stringify(openTableStagedItems);
});

@if(session('auto_print_kitchen_url'))
document.addEventListener('DOMContentLoaded', function() {
    const printUrl = @json(session('auto_print_kitchen_url'));
    if (printUrl) {
        const printWindow = window.open(printUrl, '_blank', 'width=340,height=620,menubar=no,toolbar=no,location=no,status=no');
        if (printWindow) {
            printWindow.focus();
        }
    }
});
@endif

document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.califitStartLiveSectionRefresh === 'function') {
        window.califitStartLiveSectionRefresh('tablesLiveRegion', {
            intervalMs: 4000,
            beforeSwap: function() {
                const searchVal = document.getElementById('salonTableSearchInput')?.value || '';
                const activePill = document.querySelector('.salon-status-pill.active');
                const activeStatus = activePill?.dataset?.status || 'all';
                return { searchVal: searchVal, activeStatus: activeStatus };
            },
            afterSwap: function(_region, state) {
                if (!state) return;
                const inp = document.getElementById('salonTableSearchInput');
                if (inp) inp.value = state.searchVal || '';
                if (state.activeStatus && typeof window.setSalonStatusFilter === 'function') {
                    const btn = document.querySelector(`.salon-status-pill[data-status="${state.activeStatus}"]`);
                    if (btn) window.setSalonStatusFilter(state.activeStatus, btn);
                } else if (typeof window.filterSalonTables === 'function') {
                    window.filterSalonTables();
                }
            }
        });
    }
});
</script>
@endsection
