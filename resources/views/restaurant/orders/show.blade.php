@extends('layouts.app')

@section('title', "Comanda {$order->order_number} | SaborCaliFit")

@section('content')
<style>
    #splitBillModal .modal-content {
        overflow-x: hidden;
    }
    #splitBillModal .min-w-0 {
        min-width: 0;
    }
    #splitBillModal .split-unit-row {
        cursor: pointer;
        user-select: none;
        min-height: 52px;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }
    #splitBillModal .split-unit-row.is-selected {
        background-color: #ECFDF5 !important;
        box-shadow: inset 3px 0 0 #10B981;
    }
    #splitBillModal .split-unit-row:focus-visible {
        outline: 2px solid #10B981;
        outline-offset: -2px;
    }
    #splitBillModal .split-credit-card {
        border: 1.5px solid #E2E8F0;
        border-radius: 14px;
        background-color: #FFFFFF;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    #splitBillModal .split-credit-card.is-credit-active {
        border-color: #F59E0B;
        background-color: #FFFBEB;
    }
    #splitBillModal .split-unit-subtotal,
    #splitBillModal .split-total-num {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    #splitBillModal .split-touch-btn {
        min-height: 44px;
    }
    .califit-order-card {
        border: 1px solid #E5E7EB !important;
        border-radius: 14px !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04) !important;
    }
    #settlementModal .modal-body,
    #splitBillModal .modal-body {
        background-color: #F8FAFC !important;
    }
    #settlementModal .card,
    #splitBillModal .card {
        border-color: #E2E8F0 !important;
    }
    @media (max-width: 575.98px) {
        .califit-tanda-table thead {
            display: none;
        }
        .califit-tanda-table,
        .califit-tanda-table tbody {
            display: block;
            width: 100%;
        }
        .califit-tanda-table tbody tr {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem 0.5rem;
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid #E5E7EB;
        }
        .califit-tanda-table tbody tr td {
            display: block;
            width: auto !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
        }
        .califit-tanda-table tbody tr td.tanda-col-item {
            flex: 1 1 100%;
        }
        .califit-tanda-table tbody tr td.tanda-col-qty::before {
            content: 'Cant: ';
            color: #6B7280;
            font-weight: 500;
            font-size: 0.75rem;
        }
        .califit-tanda-table tbody tr td.tanda-col-unit::before {
            content: 'c/u ';
            color: #6B7280;
            font-size: 0.74rem;
        }
        .califit-tanda-table tbody tr td.tanda-col-action {
            margin-left: auto;
        }
    }
    @media (max-width: 767.98px) {
        #splitBillModal .modal-body {
            padding: 1rem !important;
        }
        #splitBillModal .split-items-scroll {
            max-height: none !important;
            overflow-x: hidden !important;
            overflow-y: visible !important;
        }
        #splitBillModal .split-items-table,
        #splitBillModal .split-items-table tbody {
            display: block;
            width: 100%;
        }
        #splitBillModal .split-items-table thead {
            display: none;
        }
        #splitBillModal .split-items-table tbody tr {
            display: flex;
            flex-wrap: nowrap;
            align-items: flex-start;
            gap: 0.75rem;
            width: 100%;
            padding: 0.85rem 0.75rem;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            margin-bottom: 0.65rem;
            background-color: #FFFFFF;
            box-sizing: border-box;
        }
        #splitBillModal .split-items-table tbody tr.is-selected {
            border-color: #6EE7B7;
            background-color: #ECFDF5 !important;
            box-shadow: inset 3px 0 0 #10B981;
        }
        #splitBillModal .split-items-table tbody tr td {
            display: block;
            border: 0 !important;
            padding: 0 !important;
            background: transparent !important;
        }
        #splitBillModal .split-items-table tbody tr td.split-cell-check {
            flex: 0 0 auto;
            padding-top: 2px !important;
        }
        #splitBillModal .split-items-table tbody tr td.split-cell-info {
            flex: 1 1 auto;
            min-width: 0;
        }
        #splitBillModal .split-items-table tbody tr td.split-cell-qty {
            display: none;
        }
        #splitBillModal .split-items-table tbody tr td.split-cell-subtotal {
            flex: 0 0 auto;
            text-align: right;
            margin-left: auto;
        }
        #splitBillModal .split-items-table tbody tr.split-empty-row {
            display: block;
            text-align: center;
            padding: 1.5rem 1rem;
        }
        #splitBillModal .split-items-table tbody tr.split-empty-row td {
            width: 100%;
        }
        #splitBillModal .split-col-items {
            border-right: 0 !important;
            border-bottom: 1px solid #E5E7EB;
            padding-bottom: 1rem;
        }
        #splitBillModal .split-col-summary-scroll {
            max-height: none !important;
            overflow: visible !important;
            padding-right: 0 !important;
        }
    }
</style>
<div class="container-fluid px-2 px-md-3 py-3" style="max-width: 1300px;">

    {{-- ENCABEZADO DE LA COMANDA --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('restaurant.tables.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Salón
                </a>
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h4 class="fw-bold mb-0 text-dark">Comanda <span class="text-success">{{ $order->order_number }}</span></h4>
                        @if($order->table)
                            <span class="badge bg-dark rounded-pill px-3 py-1.5"><i class="bi bi-aspect-ratio me-1"></i> {{ $order->table->name }}</span>
                            @if(in_array($order->status, ['open', 'in_kitchen', 'billed']) && $order->order_type === 'table')
                                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#changeTableModal">
                                    <i class="bi bi-arrow-left-right me-1"></i> Cambiar Mesa
                                </button>
                            @endif
                        @elseif($order->order_type === 'table')
                            <span class="badge bg-primary rounded-pill px-3 py-1.5"><i class="bi bi-person-badge me-1"></i> En Restaurante (Por asignar mesa)</span>
                            @if(in_array($order->status, ['open', 'in_kitchen', 'billed']))
                                <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#changeTableModal">
                                    <i class="bi bi-grid-3x3-gap me-1"></i> Asignar Mesa
                                </button>
                            @endif
                        @else
                            <span class="badge bg-info text-dark rounded-pill px-3 py-1.5"><i class="bi bi-bicycle me-1"></i> {{ $order->order_type_label }}</span>
                        @endif

                        @php
                            $statusStyle = match($order->status) {
                                'open', 'in_kitchen' => 'background-color: #F59E0B; color: #111827;',
                                'billed' => 'background-color: #F59E0B; color: #111827;',
                                'closed' => 'background-color: #059669; color: #FFFFFF;',
                                'cancelled' => 'background-color: #DC2626; color: #FFFFFF;',
                                default => 'background-color: #E5E7EB; color: #111827;'
                            };
                        @endphp
                        <span class="badge rounded-pill px-3 py-1.5 fw-bold shadow-sm" style="{{ $statusStyle }}">{{ $order->status_label }}</span>
                    </div>
                    <small class="text-muted">
                        Mesero: <strong class="text-success"><i class="bi bi-person-badge me-1"></i>{{ $order->waiter_name ?: ($order->user->name ?? 'Personal') }}</strong> &bull;
                        Apertura: {{ $order->created_at->format('d/m/Y H:i') }} &bull;
                        Comensales: <strong>{{ $order->guest_count ?? 1 }}</strong>
                    </small>
                    @if($order->clean_notes)
                        <div class="mt-1.5 d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-3 bg-warning-subtle border border-warning-subtle text-dark small">
                            <i class="bi bi-chat-square-text-fill text-warning-emphasis"></i>
                            <strong>Obs. Mesa:</strong>
                            <span>{{ $order->clean_notes }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="califit-header-actions">
                {{-- Nota General de Mesa / Comanda --}}
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#orderNotesModal">
                        <i class="bi bi-chat-square-text me-1"></i> {{ $order->clean_notes ? 'Editar Nota' : 'Nota de Mesa' }}
                    </button>
                @endif
                {{-- 0. Ver Comanda 80mm / Imprimir Cocina --}}
                @if($order->items->where('status', '!=', 'cancelled')->isNotEmpty())
                    <button type="button" class="btn btn-dark btn-sm rounded-pill px-3 fw-semibold" onclick="openKitchenPreviewModal('all')">
                        <i class="bi bi-printer-fill text-warning"></i> Ver Comanda 80mm
                    </button>
                @endif

                {{-- 1. Botón Cancelar Comanda --}}
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                        <i class="bi bi-x-circle"></i> Cancelar Comanda
                    </button>
                @endif

                {{-- 2. Botón Pre-cuenta --}}
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <form action="{{ route('restaurant.orders.pre-bill', $order) }}" method="POST" class="m-0" onsubmit="handlePreBillSubmit(event, this)">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning text-dark btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-receipt"></i> Pre-cuenta
                        </button>
                    </form>
                @endif

                {{-- 3. Botón Dividir Cuenta por Platos --}}
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold" onclick="openSplitBillModal()">
                        <i class="bi bi-pie-chart"></i> Dividir Cuenta por Platos
                    </button>
                @endif

                {{-- 4. Botón Cobrar / Liquidar Total --}}
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <button type="button" class="btn btn-califit btn-sm rounded-pill px-3 shadow-sm fw-bold" onclick="openSettlementModal()">
                        <i class="bi bi-wallet2"></i> Cobrar Total
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($order->status === 'cancelled')
        <div class="alert alert-danger border-danger border-2 rounded-3 shadow-sm mb-3 p-3">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="bi bi-x-octagon fs-4"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <h6 class="fw-bold text-danger mb-0">
                            <i class="bi bi-shield-exclamation me-1"></i> Comanda Cancelada (Registro de Auditoría)
                        </h6>
                        <span class="badge bg-danger text-white px-2.5 py-1 font-monospace">
                            <i class="bi bi-clock-history me-1"></i>{{ $order->cancelled_at ? $order->cancelled_at->format('d/m/Y H:i:s') : ($order->closed_at ? $order->closed_at->format('d/m/Y H:i:s') : 'Sin fecha') }}
                        </span>
                    </div>
                    <p class="mb-1 text-dark">
                        <strong>Motivo de Cancelación:</strong> 
                        <span class="fst-italic text-danger-emphasis fw-semibold">"{{ $order->cancellation_reason ?: 'Cancelación manual registrada por el operador' }}"</span>
                    </p>
                    <div class="small text-muted">
                        Cancelada por: <strong class="text-dark">{{ $order->cancelledByUser->name ?? ($order->waiter_name ?: 'Administrador') }}</strong> &bull;
                        Estado: <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Operación Bloqueada y Mesa Liberada</span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        {{-- COLUMNA IZQUIERDA: TANDAS DE PREPARACIÓN DE LA COMANDA --}}
        <div class="col-lg-8">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history text-success me-2"></i>Tandas de Cocina</h5>
                @if(!in_array($order->status, ['closed', 'cancelled']))
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-warning text-dark btn-sm fw-bold px-3" data-bs-toggle="modal" data-bs-target="#addDisposableModal">
                            <i class="bi bi-box-seam me-1"></i> Desechable (Para Llevar)
                        </button>
                        <button type="button" class="btn btn-success btn-sm fw-bold px-3" data-bs-toggle="modal" data-bs-target="#newBatchModal" style="background-color: #10B981; border: none;">
                            <i class="bi bi-plus-lg me-1"></i> Agregar Nueva Tanda
                        </button>
                    </div>
                @endif
            </div>

            @if($batches->isEmpty())
                <div class="card border-0 shadow-sm rounded-3 text-center py-5">
                    <i class="bi bi-egg-fried display-4 text-muted opacity-50 mb-2"></i>
                    <p class="text-muted mb-3">No hay tandas de preparación registradas en esta comanda.</p>
                    <div>
                        <button type="button" class="btn btn-califit btn-sm px-4" data-bs-toggle="modal" data-bs-target="#newBatchModal">
                            <i class="bi bi-plus-lg me-1"></i> Agregar Primeros Platos
                        </button>
                    </div>
                </div>
            @else
                @foreach($batches as $batchNumber => $items)
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                            <div>
                                <span class="fw-bold text-dark fs-6"><i class="bi bi-fire text-danger me-1"></i> Tanda #{{ $batchNumber }}</span>
                                <small class="text-muted ms-2">{{ $items->first()->created_at->format('H:i:s') }}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" onclick="openKitchenPreviewModal({{ (int) $batchNumber }})" class="btn btn-dark btn-sm py-1 px-2.5 fw-semibold" title="Ver Vista Previa Comanda 80mm de esta Tanda">
                                    <i class="bi bi-eye me-1 text-warning"></i> Ver 80mm
                                </button>
                                <a href="{{ route('prints.orders.kitchen', ['order' => $order, 'batch' => $batchNumber, 'reprint' => 1]) }}" target="_blank" class="btn btn-outline-dark btn-sm py-1 px-2.5 fw-semibold" title="Imprimir Comanda de Cocina 80mm para esta Tanda">
                                    <i class="bi bi-printer me-1"></i> Imprimir 80mm
                                </a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 califit-tanda-table">
                                <thead class="table-light small">
                                    <tr>
                                        <th class="ps-3">Plato / Suplemento</th>
                                        <th class="text-center" style="width: 80px;">Cant.</th>
                                        <th class="text-end" style="width: 120px;">Unitario</th>
                                        <th class="text-end" style="width: 130px;">Subtotal</th>
                                        <th class="text-center pe-3" style="width: 90px;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $item)
                                        @if($item->status === 'cancelled')
                                            <tr class="table-light" style="opacity: 0.7;">
                                                <td class="ps-3 tanda-col-item">
                                                    <div class="text-decoration-line-through text-muted fw-bold d-flex align-items-center">
                                                        {{ $item->product->nombre }}
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-2 py-0.5" style="font-size: 0.72rem;">
                                                            <i class="bi bi-x-circle me-1"></i>Eliminado / Anulado
                                                        </span>
                                                    </div>
                                                    <div class="small text-danger fst-italic mt-0.5" style="font-size: 0.75rem;">
                                                        "{{ $item->cancellation_reason ?: 'Cancelado en auditoría' }}"
                                                        @if($item->cancelledByUser)
                                                            &bull; Retirado por: <span class="fw-semibold">{{ $item->cancelledByUser->name }}</span>
                                                        @endif
                                                        @if($item->cancelled_at)
                                                            ({{ $item->cancelled_at->format('H:i') }})
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-center text-muted text-decoration-line-through small tanda-col-qty">{{ (float)$item->quantity }}</td>
                                                <td class="text-end text-muted text-decoration-line-through small tanda-col-unit">${{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                                <td class="text-end text-muted text-decoration-line-through small tanda-col-sub">$0</td>
                                                <td class="text-center pe-3 tanda-col-action">
                                                    <span class="badge bg-secondary-subtle text-secondary small py-1 px-2" style="font-size: 0.7rem;">Cancelado</span>
                                                </td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td class="ps-3 tanda-col-item">
                                                    <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-1">
                                                        {{ $item->product->nombre }}
                                                        @if((!empty($disposableProduct) && (int)$item->product_id === (int)$disposableProduct->id) || str_contains(strtolower($item->notes ?? ''), 'desechable'))
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0.5" style="font-size: 0.7rem;">
                                                                <i class="bi bi-box-seam me-1"></i>Para llevar
                                                            </span>
                                                        @endif
                                                        @if($item->is_paid)
                                                            <span class="badge bg-success-subtle text-success border border-success border-opacity-25 ms-1 py-0.5" style="font-size: 0.72rem;">
                                                                <i class="bi bi-check2-all me-1"></i>Pagado
                                                            </span>
                                                        @elseif((float)($item->paid_quantity ?? 0) > 0)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning border-opacity-50 ms-1 py-0.5" style="font-size: 0.72rem;">
                                                                <i class="bi bi-pie-chart-fill me-1"></i>{{ (float)$item->paid_quantity }}/{{ (float)$item->quantity }} Liquidado ({{ $item->pending_quantity }} pend.)
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if($item->options && $item->options->count() > 0)
                                                        <div class="d-flex flex-wrap gap-1 mt-1.5">
                                                            @foreach($item->options as $opt)
                                                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.72rem;">
                                                                    {{ $opt->group_name ? ($opt->group_name . ': ') : '' }}{{ $opt->option_name }}@if((float)$opt->extra_price > 0) <span class="font-monospace">+${{ number_format($opt->extra_price, 0, ',', '.') }}</span>@endif
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if($item->clean_note !== '')
                                                        <div class="text-muted fst-italic small mt-1"><i class="bi bi-chat-left-text me-1"></i>{{ $item->clean_note }}</div>
                                                    @endif

                                                    {{-- Adiciones seleccionadas --}}
                                                    @if($item->additions && $item->additions->count() > 0)
                                                        <div class="mt-1.5 ps-2 border-start border-2 border-success" style="font-size: 0.78rem;">
                                                            @foreach($item->additions as $add)
                                                                <div class="text-muted d-flex justify-content-between" style="max-width: 320px;">
                                                                    <span>+ {{ $add->addition->nombre ?? 'Adición' }} (x{{ (float)$add->quantity }})</span>
                                                                    <span class="text-success fw-bold">+${{ number_format($add->subtotal, 0, ',', '.') }}</span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                @php
                                                    $tandaOptExtra = (float) ($item->options?->sum('extra_price') ?? 0);
                                                    $tandaUnitWithOpts = (float) $item->unit_price + $tandaOptExtra;
                                                @endphp
                                                <td class="text-center fw-bold tanda-col-qty font-monospace">{{ (float)$item->quantity }}</td>
                                                <td class="text-end text-muted small tanda-col-unit font-monospace">
                                                    <span class="fw-semibold text-dark d-block">${{ number_format($tandaUnitWithOpts, 0, ',', '.') }}</span>
                                                    @if($tandaOptExtra > 0)
                                                        <span class="text-muted d-block" style="font-size: 0.68rem;">Base ${{ number_format($item->unit_price, 0, ',', '.') }} + Opc.</span>
                                                    @endif
                                                </td>
                                                <td class="text-end fw-bold text-dark tanda-col-sub font-monospace">
                                                    ${{ number_format($item->subtotal, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center pe-3 tanda-col-action">
                                                    @if($item->is_paid)
                                                        <span class="badge bg-success-subtle text-success border border-success border-opacity-25 py-1 px-2 small" style="font-size: 0.7rem;">
                                                            <i class="bi bi-check2-all me-0.5"></i>Pagado
                                                        </span>
                                                    @elseif((float)($item->paid_quantity ?? 0) > 0)
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning border-opacity-50 py-1 px-2 small" style="font-size: 0.7rem;">
                                                            Parcial
                                                        </span>
                                                    @elseif(!in_array($order->status, ['closed', 'cancelled']))
                                                        <button type="button" 
                                                                class="btn btn-outline-danger btn-sm rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                                style="width: 32px; height: 32px;" 
                                                                title="Eliminar producto de la comanda"
                                                                onclick="openRemoveItemModal({{ $item->id }}, '{{ addslashes($item->product->nombre) }}', {{ (float)$item->quantity }}, {{ (float)$item->subtotal }}, {{ $batchNumber }})">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- HISTORIAL DE DIVISIONES Y COBROS PARCIALES --}}
            @if($order->splits && $order->splits->where('status', 'paid')->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-pie-chart-fill text-success me-1"></i> Historial de Divisiones y Cobros Parciales
                        </h6>
                        <span class="badge bg-light text-secondary border small">
                            {{ $order->splits->where('status', 'paid')->count() }} liquidación(es)
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-3">Factura</th>
                                    <th>Platos / Detalle</th>
                                    <th>Cliente</th>
                                    <th>Modalidad / Estado</th>
                                    <th class="text-end pe-3">Monto</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach($order->splits->where('status', 'paid')->sortBy('share_number') as $split)
                                    @php
                                        $splitSale = $split->sale;
                                        $splitIsCredit = (bool) ($split->is_credit || ($splitSale && $splitSale->is_credit));
                                        $splitCustomerName = $split->customer?->name ?? $splitSale?->customer_name ?? 'Consumidor Final';
                                    @endphp
                                    <tr>
                                        <td class="ps-3 font-monospace fw-semibold">
                                            @if($splitSale)
                                                <a href="{{ route('prints.sales.receipt', $splitSale) }}" target="_blank" class="text-decoration-none text-dark" title="Ver/Reimprimir Comprobante">
                                                    <i class="bi bi-printer text-success me-1"></i>{{ $splitSale->invoice_number }}
                                                </a>
                                            @else
                                                Corte #{{ $split->share_number }}
                                            @endif
                                        </td>
                                        <td>
                                            @if(!empty($split->items_summary))
                                                @foreach($split->items_summary as $sumItem)
                                                    <div class="mb-1">
                                                        <strong>{{ (float)($sumItem['quantity'] ?? 1) }}x</strong> {{ $sumItem['product_name'] ?? 'Plato' }}
                                                        @if(!empty($sumItem['options']))
                                                            <div class="d-flex flex-wrap gap-1 mt-0.5">
                                                                @foreach($sumItem['options'] as $sOpt)
                                                                    <span class="badge bg-success-subtle text-success border border-success-subtle fw-normal" style="font-size: 0.68rem;">
                                                                        {{ !empty($sOpt['group_name']) ? ($sOpt['group_name'] . ': ') : '' }}{{ $sOpt['option_name'] ?? '' }}@if((float)($sOpt['extra_price'] ?? 0) > 0) +${{ number_format($sOpt['extra_price'], 0, ',', '.') }}@endif
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        @if(!empty($sumItem['additions']))
                                                            <span class="text-muted d-block">
                                                                (+{{ collect($sumItem['additions'])->pluck('name')->implode(', ') }})
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            @elseif($splitSale && $splitSale->details->isNotEmpty())
                                                @foreach($splitSale->details as $det)
                                                    <div><strong>{{ (float)$det->quantity }}x</strong> {{ $det->product->nombre ?? 'Plato' }}</div>
                                                @endforeach
                                            @else
                                                <span class="text-muted">Parte {{ $split->share_number }}/{{ $split->total_shares }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $splitCustomerName }}</td>
                                        <td>
                                            @if($splitIsCredit)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                    <i class="bi bi-wallet2 me-1"></i>A Crédito / Fiado
                                                </span>
                                                @if($splitSale && $splitSale->credit_status === 'paid')
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Pagado en Cartera</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">Pendiente</span>
                                                @endif
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-check2-circle me-1"></i>Pagado ({{ strtoupper($split->payment_method ?? 'CONTADO') }})
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 fw-bold font-monospace">${{ number_format($split->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        {{-- COLUMNA DERECHA: RESUMEN MONETARIO --}}
        <div class="col-lg-4" id="cobro">
            <div class="card border-0 shadow-sm rounded-3 position-lg-sticky" style="top: 80px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-calculator text-success me-1"></i> Resumen de Cuenta</h6>
                </div>
                <div class="card-body p-3">
                    @php
                        $resumenActiveItems = $order->items->where('status', '!=', 'cancelled');
                        $resumenPlatosBase = 0.0;
                        $resumenAgrandados = 0.0;
                        $resumenAdiciones = 0.0;
                        $resumenDesechables = 0.0;
                        $resumenDesechablesQty = 0.0;
                        $resumenOpcionesDetalle = [];
                        $resumenAdicionesDetalle = [];
                        foreach ($resumenActiveItems as $rIt) {
                            $rQty = (float) $rIt->quantity;
                            $esDesechableItem = (!empty($disposableProduct) && (int) $rIt->product_id === (int) $disposableProduct->id)
                                || str_contains(strtolower((string) ($rIt->notes ?? '')), 'desechable');
                            if ($esDesechableItem) {
                                $resumenDesechables += ((float) $rIt->unit_price) * $rQty;
                                $resumenDesechablesQty += $rQty;
                                continue;
                            }
                            $resumenPlatosBase += ((float) $rIt->unit_price) * $rQty;
                            foreach (($rIt->options ?? collect()) as $rOpt) {
                                $rOptExtra = (float) ($rOpt->extra_price ?? 0);
                                if ($rOptExtra > 0) {
                                    $rOptTotal = $rOptExtra * $rQty;
                                    $resumenAgrandados += $rOptTotal;
                                    $rLabel = ($rOpt->group_name ? ($rOpt->group_name . ': ') : '') . $rOpt->option_name;
                                    $resumenOpcionesDetalle[] = ['label' => ($rQty > 1 ? ((float)$rQty . 'x ') : '') . $rLabel, 'total' => $rOptTotal];
                                }
                            }
                            foreach (($rIt->additions ?? collect()) as $rAdd) {
                                $rAddSub = (float) ($rAdd->subtotal ?? 0);
                                $resumenAdiciones += $rAddSub;
                                $resumenAdicionesDetalle[] = [
                                    'label' => ($rAdd->addition->nombre ?? 'Adición') . ' x' . (float) ($rAdd->quantity ?? 1),
                                    'total' => $rAddSub,
                                ];
                            }
                        }
                    @endphp

                    <div class="rounded-3 bg-light border p-2.5 mb-2.5">
                        <div class="d-flex justify-content-between align-items-center small mb-1.5">
                            <span class="text-muted">Platos / Productos base:</span>
                            <span class="fw-semibold text-dark font-monospace">${{ number_format($resumenPlatosBase, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-start small {{ count($resumenOpcionesDetalle) > 0 ? 'mb-1' : 'mb-1.5' }}">
                            <div class="pe-2 min-w-0">
                                <span class="text-muted d-block">Agrandados / Opciones:</span>
                                @if(count($resumenOpcionesDetalle) === 1)
                                    <span class="text-success d-block text-truncate" style="font-size: 0.72rem;">{{ $resumenOpcionesDetalle[0]['label'] }}</span>
                                @endif
                            </div>
                            <span class="fw-semibold font-monospace text-nowrap {{ $resumenAgrandados > 0 ? 'text-success' : 'text-muted' }}">
                                {{ $resumenAgrandados > 0 ? '+' : '' }}${{ number_format($resumenAgrandados, 0, ',', '.') }}
                            </span>
                        </div>
                        @if(count($resumenOpcionesDetalle) > 1)
                            <div class="ps-2 border-start border-2 border-success mb-1.5">
                                @foreach($resumenOpcionesDetalle as $od)
                                    <div class="d-flex justify-content-between text-muted" style="font-size: 0.72rem;">
                                        <span class="text-truncate pe-2">{{ $od['label'] }}</span>
                                        <span class="text-success fw-semibold font-monospace text-nowrap">+${{ number_format($od['total'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-start small">
                            <div class="pe-2 min-w-0">
                                <span class="text-muted d-block">Adiciones y Extras:</span>
                                @if(count($resumenAdicionesDetalle) === 1)
                                    <span class="text-success d-block text-truncate" style="font-size: 0.72rem;">+ {{ $resumenAdicionesDetalle[0]['label'] }}</span>
                                @endif
                            </div>
                            <span class="fw-semibold font-monospace text-nowrap {{ $resumenAdiciones > 0 ? 'text-success' : 'text-muted' }}">
                                {{ $resumenAdiciones > 0 ? '+' : '' }}${{ number_format($resumenAdiciones, 0, ',', '.') }}
                            </span>
                        </div>
                        @if(count($resumenAdicionesDetalle) > 1)
                            <div class="ps-2 border-start border-2 border-success mt-1">
                                @foreach($resumenAdicionesDetalle as $adDet)
                                    <div class="d-flex justify-content-between text-muted" style="font-size: 0.72rem;">
                                        <span class="text-truncate pe-2">+ {{ $adDet['label'] }}</span>
                                        <span class="text-success fw-semibold font-monospace text-nowrap">+${{ number_format($adDet['total'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if($resumenDesechables > 0)
                            <div class="d-flex justify-content-between align-items-center small mt-1.5 pt-1.5 border-top border-warning-subtle">
                                <span class="text-warning-emphasis fw-semibold">
                                    <i class="bi bi-box-seam me-1"></i>Desechables ({{ (float)$resumenDesechablesQty }}x):
                                </span>
                                <span class="fw-bold text-warning-emphasis font-monospace text-nowrap">+${{ number_format($resumenDesechables, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted fw-semibold">Subtotal Consumo:</span>
                        <span class="fw-bold text-dark font-monospace">${{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($order->order_type === 'delivery')
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Flete Domicilio:</span>
                            <span class="fw-bold text-dark">${{ number_format($order->delivery_fee ?? 0, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($order->order_type === 'table')
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Propina Sugerida (10%):</span>
                            <span class="text-success small fw-bold">+${{ number_format(round($order->subtotal * 0.10, 2), 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Total con Propina Sugerida:</span>
                            <span class="text-dark small fw-bold">${{ number_format(round($order->total + ($order->subtotal * 0.10), 2), 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($order->tip > 0)
                        <div class="d-flex justify-content-between mb-2 bg-success-subtle p-1.5 rounded-2">
                            <span class="text-success small fw-semibold"><i class="bi bi-heart-fill me-1"></i>Propina Recaudada:</span>
                            <span class="text-success small fw-bold font-monospace">${{ number_format($order->tip, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <hr class="my-2 border-secondary opacity-25">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="h6 mb-0 fw-bold text-dark">TOTAL COMANDA:</span>
                        <h4 class="mb-0 fw-black text-success" style="color: #10B981 !important;">
                            ${{ number_format($order->total, 0, ',', '.') }}
                        </h4>
                    </div>

                    @if(!in_array($order->status, ['closed', 'cancelled']))
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-califit w-100 py-3 fw-bold fs-6 shadow-sm" onclick="openSettlementModal()">
                                <i class="bi bi-wallet2 me-1"></i> COBRAR TOTAL
                            </button>
                            <button type="button" class="btn btn-outline-dark w-100 py-2.5 fw-bold rounded-pill shadow-sm" onclick="openSplitBillModal()">
                                <i class="bi bi-pie-chart text-primary me-1"></i> Dividir Cuenta por Platos
                            </button>
                            <button type="button" class="btn btn-outline-warning text-dark w-100 py-2 fw-semibold rounded-pill" data-bs-toggle="modal" data-bs-target="#addDisposableModal">
                                <i class="bi bi-box-seam me-1"></i> Agregar Desechable (Para Llevar)
                            </button>
                        </div>
                    @else
                        <div class="alert alert-secondary text-center py-2 mb-0 small">
                            Comanda finalizada y archivada.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL ASIGNAR / CAMBIAR MESA --}}
@if(in_array($order->status, ['open', 'in_kitchen', 'billed']) && $order->order_type === 'table')
<div class="modal fade" id="changeTableModal" tabindex="-1" aria-labelledby="changeTableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('restaurant.orders.change-table', $order) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header py-3 px-4 text-white" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                    <div>
                        <h6 class="modal-title fw-bold mb-0 d-flex align-items-center" id="changeTableModalLabel">
                            <i class="bi bi-arrow-left-right text-success me-2 fs-5"></i>
                            {{ $order->table ? 'Reasignar Mesa de la Comanda' : 'Asignar Mesa a la Comanda' }} <span class="text-success ms-1">{{ $order->order_number }}</span>
                        </h6>
                        <small class="text-muted d-block mt-0.5" style="color: #9CA3AF !important;">
                            Cliente: <strong class="text-white">{{ $order->customer_name ?: 'Consumidor Final' }}</strong> &bull;
                            Mesa actual: <strong class="text-white">{{ $order->table->name ?? 'Sin Asignar' }}</strong>
                        </small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4 bg-white">
                    @if(isset($availableTables) && $availableTables->isNotEmpty())
                        <div class="mb-3">
                            <label for="new_table_id" class="form-label fw-bold text-dark small">
                                Seleccionar Mesa Disponible: <span class="text-danger">*</span>
                            </label>
                            <select name="table_id" id="new_table_id" class="form-select form-select-lg border-2 shadow-sm" required style="border-color: #10B981; font-size: 0.95rem;">
                                <option value="" disabled selected>-- Seleccione una mesa libre --</option>
                                @foreach($availableTables as $availableTable)
                                    <option value="{{ $availableTable->id }}">
                                        {{ $availableTable->name }} — Capacidad: {{ $availableTable->capacity }} personas
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted mt-2 small">
                                <i class="bi bi-info-circle text-success me-1"></i>
                                Al confirmar, {{ $order->table ? "la mesa actual ({$order->table->name}) quedará libre y " : '' }}la mesa seleccionada aparecerá en la factura y pasará a estado ocupada.
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning d-flex align-items-center mb-0 p-3 rounded-3" role="alert" style="background-color: #FEF3C7; border: 1px solid #F59E0B; color: #92400E;">
                            <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                            <div>
                                <strong class="d-block mb-1">No hay mesas libres disponibles en este momento.</strong>
                                <span class="small">Espere a que se desocupe o liquide alguna mesa en el salón para realizar el traslado.</span>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer p-3 bg-light border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    @if(isset($availableTables) && $availableTables->isNotEmpty())
                        <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm" style="background-color: #10B981; border-color: #10B981;">
                            <i class="bi bi-check-circle me-1"></i> Confirmar Cambio de Mesa
                        </button>
                    @else
                        <button type="button" class="btn btn-secondary fw-bold px-4" disabled>
                            <i class="bi bi-slash-circle me-1"></i> Confirmar Cambio de Mesa
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL CANCELAR COMANDA --}}
@if(!in_array($order->status, ['closed', 'cancelled']))
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <div class="modal-header bg-light border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-exclamation-triangle text-danger fs-5"></i>
                    </div>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="cancelOrderModalLabel">
                        ¿Deseas cancelar la comanda {{ $order->order_number }}?
                    </h6>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="{{ route('restaurant.orders.cancel', $order) }}" method="POST" class="m-0" id="cancelOrderForm">
                @csrf
                <div class="modal-body py-3 px-4 bg-white">
                    <div class="alert alert-warning border-0 d-flex align-items-center gap-2 py-2 px-3 mb-3 small">
                        <i class="bi bi-shield-lock-fill text-warning fs-5 flex-shrink-0"></i>
                        <span>Esta acción liberará la mesa asociada y quedará registrada en el historial de comandas con tu usuario, hora y motivo para auditoría.</span>
                    </div>

                    <div class="mb-3">
                        <label for="cancellation_reason" class="form-label fw-bold text-dark small mb-1">
                            Motivo de Cancelación (Obligatorio por Auditoría) <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason" id="cancellation_reason" class="form-control" rows="3" required minlength="5" maxlength="500" placeholder="Indique la razón detallada por la cual se cancela esta comanda (mínimo 5 caracteres)..."></textarea>
                    </div>

                    <div>
                        <span class="text-muted small d-block mb-1.5 fw-semibold">Motivos rápidos:</span>
                        <div class="d-flex flex-wrap gap-1.5">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setCancelReason('Cliente se retiró del local')">
                                [Cliente se retiró del local]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setCancelReason('Error de digitación en apertura')">
                                [Error de digitación en apertura]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setCancelReason('Cambio de canal a domicilio/llevar')">
                                [Cambio de canal a domicilio/llevar]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setCancelReason('Producto o insumo no disponible')">
                                [Producto o insumo no disponible]
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-3 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">
                        Volver
                    </button>
                    <button type="submit" class="btn btn-danger px-4 fw-semibold">
                        <i class="bi bi-x-circle me-1"></i> Sí, Cancelar Comanda
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    function setCancelReason(reason) {
        const textarea = document.getElementById('cancellation_reason');
        if (textarea) {
            textarea.value = reason;
            textarea.focus();
        }
    }
</script>
@endif

{{-- MODAL ELIMINAR / ANULAR PRODUCTO DE COMANDA (AUDITORÍA) --}}
@if(!in_array($order->status, ['closed', 'cancelled']))
<div class="modal fade" id="removeOrderItemModal" tabindex="-1" aria-labelledby="removeOrderItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <div class="modal-header bg-light border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-trash3 text-danger fs-5"></i>
                    </div>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="removeOrderItemModalLabel">
                        ¿Eliminar producto de la comanda?
                    </h6>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="" method="POST" class="m-0" id="removeOrderItemForm">
                @csrf
                <div class="modal-body py-3 px-4 bg-white">
                    {{-- Resumen del producto a retirar --}}
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-secondary-subtle text-secondary mb-1" id="removeItemBatchBadge">Tanda #1</span>
                                <h6 class="fw-bold text-dark mb-0" id="removeItemNameLabel">Plato</h6>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small d-block">Subtotal a descontar:</span>
                                <span class="fw-bold text-danger fs-6" id="removeItemSubtotalLabel">$0</span>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 d-flex align-items-center gap-2 py-2 px-3 mb-3 small">
                        <i class="bi bi-shield-lock-fill text-warning fs-5 flex-shrink-0"></i>
                        <span>Esta acción descontará el valor del producto del total de la comanda y quedará registrada en el historial de auditoría.</span>
                    </div>

                    <div class="mb-3">
                        <label for="removeItemReasonInput" class="form-label fw-bold text-dark small mb-1">
                            Motivo de eliminación / anulación (Obligatorio por Auditoría) <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason" id="removeItemReasonInput" class="form-control" rows="3" required minlength="5" maxlength="500" placeholder="Especifique la razón por la que se retira este producto de la comanda (mínimo 5 caracteres)..."></textarea>
                    </div>

                    <div>
                        <span class="text-muted small d-block mb-1.5 fw-semibold">Motivos rápidos:</span>
                        <div class="d-flex flex-wrap gap-1.5">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setRemoveItemReason('Error de digitación del mesero')">
                                [Error de digitación del mesero]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setRemoveItemReason('Cliente cambió de plato')">
                                [Cliente cambió de plato]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setRemoveItemReason('Cliente canceló este producto')">
                                [Cliente canceló este producto]
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="setRemoveItemReason('Insumo agotado en cocina')">
                                [Insumo agotado en cocina]
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-3 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger px-4 fw-semibold">
                        <i class="bi bi-trash3 me-1"></i> Confirmar y Eliminar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    function openRemoveItemModal(itemId, productName, quantity, subtotal, batchNumber) {
        const form = document.getElementById('removeOrderItemForm');
        if (form) {
            form.action = `/restaurant/orders/{{ $order->id }}/items/${itemId}/cancel`;
        }
        const nameEl = document.getElementById('removeItemNameLabel');
        if (nameEl) {
            nameEl.innerText = `${quantity}x ${productName}`;
        }
        const subtotalEl = document.getElementById('removeItemSubtotalLabel');
        if (subtotalEl) {
            subtotalEl.innerText = '$' + new Intl.NumberFormat('es-CO').format(subtotal);
        }
        const batchBadge = document.getElementById('removeItemBatchBadge');
        if (batchBadge) {
            batchBadge.innerText = `Tanda #${batchNumber}`;
        }
        const reasonInput = document.getElementById('removeItemReasonInput');
        if (reasonInput) {
            reasonInput.value = '';
        }

        const modalEl = document.getElementById('removeOrderItemModal');
        if (modalEl) {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
            setTimeout(() => {
                if (reasonInput) reasonInput.focus();
            }, 300);
        }
    }

    function setRemoveItemReason(reason) {
        const textarea = document.getElementById('removeItemReasonInput');
        if (textarea) {
            textarea.value = reason;
            textarea.focus();
        }
    }
</script>
@endif

{{-- MODAL AGREGAR NUEVA TANDA DE PLATOS --}}
<div class="modal fade" id="newBatchModal" tabindex="-1" aria-labelledby="newBatchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-2.5 px-4">
                <h6 class="modal-title fw-bold mb-0" id="newBatchModalLabel">
                    <i class="bi bi-plus-circle text-success me-1"></i> Agregar Platos / Suplementos (Nueva Tanda)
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
                                    <i class="bi bi-1-circle-fill text-success me-1"></i>Elige y Personaliza tu Plato / Producto
                                </span>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">Paso 1</span>
                            </div>

                            @include('restaurant.partials.product-picker', [
                                'prefix' => 'batch',
                                'products' => $products ?? collect(),
                                'categories' => $categories ?? collect(),
                                'onChangeFn' => 'onBatchProductChange',
                                'placeholder' => 'Buscar plato, batido, suplemento o categoría...',
                            ])

                            {{-- Tarjeta contextual de configuración cuando hay un producto elegido --}}
                            <div id="batchSelectedConfigCard" class="mt-3 p-3 rounded-4 border border-success border-opacity-50 bg-success bg-opacity-10 d-none">
                                <div class="d-flex justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom border-success border-opacity-25">
                                    <div class="min-w-0">
                                        <span class="badge bg-success text-white mb-1" style="font-size: 0.68rem;">Configurando para la Tanda</span>
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" id="batchConfigDishTitle">Producto</h6>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 shrink-0">
                                        <span class="fw-black text-success font-monospace" id="batchConfigDishBasePrice">$0</span>
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0" style="font-size: 0.74rem;" onclick="clearBatchProductSearch()">
                                            <i class="bi bi-x-lg me-1"></i>Cambiar
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2.5 mb-2.5 align-items-end">
                                    <div class="col-12 col-sm-auto">
                                        <label class="form-label small fw-semibold text-dark mb-1 d-block">Cantidad:</label>
                                        <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden" style="height: 36px;">
                                            <button type="button" class="btn btn-light border-0 border-end rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('batch', -1)" aria-label="Disminuir cantidad">
                                                <i class="bi bi-dash-lg"></i>
                                            </button>
                                            <input type="number" id="batchProductQty" class="form-control border-0 rounded-0 text-center fw-bold no-spinners bg-white px-1" style="width: 48px; min-width: 48px; flex: 0 0 48px; height: 34px;" value="1" min="1" step="1" oninput="window.CALIFIT_STAGE_UX.syncSelectedCard('batch')">
                                            <button type="button" class="btn btn-light border-0 border-start rounded-0 fw-bold p-0 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" onclick="window.CALIFIT_STAGE_UX.adjustQty('batch', 1)" aria-label="Aumentar cantidad">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm">
                                        <label class="form-label small fw-semibold text-dark mb-1">Notas / Preparación:</label>
                                        <input type="text" id="batchProductNotes" class="form-control form-control-sm bg-white" style="height: 36px;" placeholder="Ej: Término 3/4, sin salsa, etc.">
                                    </div>
                                </div>

                                {{-- Sección de Opciones Seleccionables (Proteína, Grano, Bebida) --}}
                                <div id="batchOptionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none"></div>

                                {{-- Sección de Adiciones para Platos --}}
                                <div id="batchAdditionsSection" class="border rounded-3 p-2.5 mb-2.5 bg-white d-none">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-bold text-success mb-0">
                                            <i class="bi bi-plus-square-dotted me-1"></i>Adiciones para este plato:
                                        </label>
                                        <small class="text-muted" style="font-size: 0.72rem;">Ajusta cantidades con + / -</small>
                                    </div>
                                    <div class="d-flex flex-column gap-1.5" id="batchAdditionsList" style="max-height: 210px; overflow-y: auto; overflow-x: hidden;">
                                        @foreach($adiciones as $add)
                                            <div class="d-flex justify-content-between align-items-center gap-2 bg-light bg-opacity-75 px-2.5 py-2 rounded-3 border stage-addition-row">
                                                <div style="min-width: 0; flex: 1;">
                                                    <div class="small fw-semibold text-dark lh-sm">{{ $add->nombre }}</div>
                                                    <small class="text-success fw-bold">+${{ number_format($add->precio, 0, ',', '.') }}</small>
                                                </div>
                                                <div class="d-inline-flex flex-nowrap align-items-center bg-white border rounded-3 overflow-hidden shrink-0" style="height: 30px;">
                                                    <button type="button" class="btn btn-light border-0 border-end rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold" style="width: 30px; height: 28px;" onclick="adjustBatchAddQty({{ $add->id }}, -1)" aria-label="Quitar {{ $add->nombre }}">-</button>
                                                    <span class="small fw-bold text-center batch-add-qty" style="min-width: 28px;" id="batchAddQty_{{ $add->id }}" data-id="{{ $add->id }}" data-name="{{ $add->nombre }}" data-price="{{ $add->precio }}">0</span>
                                                    <button type="button" class="btn btn-light border-0 border-start rounded-0 p-0 d-flex align-items-center justify-content-center fw-bold text-success" style="width: 30px; height: 28px;" onclick="adjustBatchAddQty({{ $add->id }}, 1)" aria-label="Agregar {{ $add->nombre }}">+</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <button type="button" id="btnAddBatchItem" class="btn btn-success w-100 py-2.5 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-between gap-2 px-3 mt-2 text-start lh-sm" onclick="addStagedBatchItem()">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <i class="bi bi-plus-circle-fill shrink-0"></i>
                                        <span>Añadir "<span id="batchAddBtnDishName">Plato</span>" a la Tanda</span>
                                    </span>
                                    <span class="badge bg-white text-success font-monospace fs-6 px-2.5 py-1 shrink-0 text-nowrap" id="batchAddBtnLivePrice">$0</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: RESUMEN DE LA TANDA A ENVIAR --}}
                    <div class="col-lg-5">
                        <div class="bg-white border rounded-4 p-3 shadow-xs mb-3">
                            <label for="batchOrderNotesInput" class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-chat-square-text text-success me-1"></i>Observación General de Mesa / Comanda (Opcional):
                            </label>
                            <textarea id="batchOrderNotesInput" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Ej: Todo sin sal, cliente pide cubiertos extra, alergia al maní...">{{ $order->clean_notes ?? '' }}</textarea>
                            <small class="text-muted d-block mt-1" style="font-size: 0.71rem;">Esta observación se imprime destacada al final de la comanda de cocina.</small>
                        </div>

                        <div class="bg-white border rounded-4 p-3 shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <i class="bi bi-2-circle-fill text-success me-1"></i>Platos a Enviar en esta Tanda
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" id="batchStagedCountBadge">0 ítems</span>
                            </div>
                            <div class="table-responsive border rounded-3 bg-white" style="max-height: 390px; overflow-y: auto;">
                                <table class="table table-sm align-middle mb-0" id="stagedBatchTable">
                                    <thead class="table-light small sticky-top">
                                        <tr>
                                            <th>Ítem</th>
                                            <th class="text-center">Cant.</th>
                                            <th>Adiciones</th>
                                            <th>Notas</th>
                                            <th class="text-end">Quitar</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stagedBatchTbody">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4 small">Aún no has añadido ítems a la tanda.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span id="batchStageFooterStatus" class="badge bg-light text-secondary border px-2.5 py-1.5">Selecciona productos a la izquierda y pulsa + Añadir</span>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-califit btn-sm px-4 fw-bold shadow-sm" id="btnSubmitBatch" onclick="submitBatch()">
                        <i class="bi bi-send-fill me-1"></i> Enviar Tanda a Cocina
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL DE COBRO / LIQUIDACIÓN (RESTAURANT ORDER SETTLE - CON DETALLE VISIBLE DE LO QUE SE COBRA) --}}
<div class="modal fade" id="settlementModal" tabindex="-1" aria-labelledby="settlementModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Cabecera Limpia y Ergonómica --}}
            <div class="modal-header d-flex align-items-start justify-content-between pb-3 border-bottom bg-white py-3 px-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0">Datos de la Venta / Liquidación</h5>
                            <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.75rem;">
                                <i class="bi bi-calendar3 me-1"></i>{{ now()->format('d/m/Y') }}
                            </span>
                        </div>
                        <p class="text-muted small mb-0 mt-1">
                            Cierre de comanda <strong class="text-dark">{{ $order->order_number }}</strong> &bull; {{ $order->table ? (str_starts_with(trim($order->table->name), 'Mesa') ? $order->table->name : 'Mesa ' . $order->table->name) : $order->order_type_label }}
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4 bg-white">
                @php
                    $unpaidSettleItems = $order->items
                        ->where('status', '!=', 'cancelled')
                        ->filter(fn ($it) => !$it->is_paid && (float) ($it->pending_quantity ?? $it->quantity) > 0.0001)
                        ->values();
                    $settleOrderNotes = trim((string) ($order->clean_notes ?: ($order->notes ?? '')));
                @endphp
                <div class="row g-4">
                    {{-- COLUMNA IZQUIERDA: VENTA A CRÉDITO / FIADO + MÉTODOS DE PAGO --}}
                    <div class="col-lg-7">
                        {{-- Opción Venta a Crédito / Fiado --}}
                        <div class="card p-3 border rounded-3 mb-3 bg-light">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0 mb-0">
                                <label class="form-check-label fw-bold text-dark cursor-pointer mb-0" for="settleCreditSwitch">
                                    <i class="bi bi-wallet2 text-danger me-1"></i> Despachar bajo Venta a Crédito / Fiado
                                </label>
                                <input class="form-check-input ms-2" type="checkbox" id="settleCreditSwitch" onchange="toggleSettleCreditMode(this.checked)" autocomplete="off" style="width: 2.5em; height: 1.3em;">
                            </div>
                            <div id="settleCreditFields" class="mt-3 pt-3 border-top d-none">
                                <div class="alert alert-warning py-2 px-3 rounded-3 small mb-2 d-flex align-items-center">
                                    <i class="bi bi-exclamation-triangle-fill text-warning me-2 fs-5"></i>
                                    <div>
                                        <strong>Aislamiento de Caja:</strong> El inventario se descontará inmediatamente, pero no sumará dinero en caja hoy.
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-bold text-dark mb-1">Cliente Registrado Obligatorio: <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm mb-1">
                                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                        <input type="text" class="form-control" placeholder="Filtrar por cédula, nombre o teléfono..." oninput="filterCustomerSelectBox(this.value, 'settleCreditCustomerSelect')" autocomplete="off">
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <select id="settleCreditCustomerSelect" class="form-select form-select-sm" onchange="onSettleCreditCustomerChange()">
                                            <option value="">-- Seleccione un cliente registrado --</option>
                                            @foreach($customers as $c)
                                                @if($c->document !== '222222222222')
                                                    <option value="{{ $c->id }}" data-doc="{{ $c->document ?? '' }}" data-phone="{{ $c->phone ?? '' }}" data-name="{{ $c->name }}" {{ $order->customer_id == $c->id ? 'selected' : '' }}>
                                                        {{ $c->display_label }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button type="button" class="btn btn-outline-success" onclick="openQuickCustomerModal('credit')" title="Crear Cliente Rápido">
                                            <i class="bi bi-person-plus-fill"></i>
                                        </button>
                                    </div>
                                    <div id="settleCreditCustomerError" class="text-danger small mt-1 d-none fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i>Debe seleccionar un cliente registrado distinto a Consumidor Final.
                                    </div>
                                    <div id="settleCreditPhoneHint" class="mt-1.5 d-none">
                                        <span class="badge rounded-pill fw-normal px-2.5 py-1 d-inline-flex align-items-center gap-1 text-wrap text-start" style="background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; font-size: 0.74rem;">
                                            <i class="bi bi-info-circle flex-shrink-0"></i>
                                            <span>Recomendado: agregar teléfono para seguimiento de cobro</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-bold text-dark mb-1">Fecha Límite de Pago:</label>
                                        <input type="date" id="settleCreditDueDate" class="form-control form-control-sm" value="{{ now()->addDays(15)->format('Y-m-d') }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold text-dark mb-1">Estado de Cartera:</label>
                                        <input type="text" class="form-control form-control-sm bg-white" readonly value="PENDIENTE DE COBRO">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Sección de Pagos Inmediatos --}}
                        <div id="settleStandardPaymentsSection">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="form-label small fw-bold text-dark mb-0">
                                    <i class="bi bi-wallet2 text-success me-1"></i>Métodos de Pago
                                </label>
                                <div class="d-flex gap-1.5 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2.5 rounded-pill fw-semibold text-nowrap" style="font-size: 0.75rem;" onclick="splitSettlePaymentHalf()">
                                        <i class="bi bi-columns-gap me-1"></i>50/50
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success py-0.5 px-2.5 rounded-pill fw-semibold text-nowrap" style="font-size: 0.75rem;" onclick="addSettlePaymentLine()" id="btnSettleAddPayment">
                                        <i class="bi bi-plus-circle me-1"></i>Agregar método
                                    </button>
                                </div>
                            </div>

                            <div id="settlePaymentLinesContainer" class="vstack gap-1.5 mb-2"></div>

                            {{-- Indicador dinámico de saldo / balance --}}
                            <div class="py-1.5 px-2.5 bg-light rounded-3 border small mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Cubierto: <strong id="settleModalCovered" class="text-dark font-monospace">$0</strong></span>
                                    <div id="settleModalDiff"><span class="fw-bold text-success font-monospace">$0 (Exacto)</span></div>
                                </div>
                            </div>

                            {{-- Atajos rápidos de efectivo --}}
                            <div class="d-flex flex-wrap align-items-center gap-1.5 pt-1.5 border-top mb-2">
                                <span class="small text-muted fw-semibold me-1" style="font-size: 0.73rem;"><i class="bi bi-lightning-charge text-warning me-1"></i>Efectivo:</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSettleCashQuick('exact')">Exacto</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSettleCashQuick(10000)">$10.000</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSettleCashQuick(20000)">$20.000</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSettleCashQuick(50000)">$50.000</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSettleCashQuick(100000)">$100.000</button>
                            </div>

                            {{-- Caja destacada de Cambio / Vuelto --}}
                            <div class="py-2 px-3 rounded-3" id="settleChangeBox" style="background-color: #ecfdf5; border: 1px solid #a7f3d0; transition: all 0.2s ease;">
                                <div id="settleChangeAmount" class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-muted text-uppercase mb-0" style="font-size: 0.7rem;">Cambio / Vuelto al Cliente</span>
                                    <h5 class="fw-black mb-0 text-success font-monospace">$0</h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: DETALLE DE PLATOS, CLIENTE, MESA, RESUMEN DE COBRO Y ACCIÓN --}}
                    <div class="col-lg-5">
                        <div class="card p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                {{-- Detalle Visible de lo que estás cobrando --}}
                                <div class="card border rounded-3 bg-white mb-3 shadow-sm">
                                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                                        <span class="fw-bold text-dark small text-uppercase mb-0">
                                            <i class="bi bi-bag-check-fill text-success me-1"></i>Detalle que estás cobrando
                                        </span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                            {{ $unpaidSettleItems->count() }} ítem(s)
                                        </span>
                                    </div>
                                    <div class="card-body p-2.5" style="max-height: 220px; overflow-y: auto;">
                                        @forelse($unpaidSettleItems as $sItem)
                                            @php
                                                $sPendingQty = (float) ($sItem->pending_quantity ?? $sItem->quantity);
                                                $sPendingSubtotal = (float) ($sItem->pending_subtotal ?? $sItem->subtotal);
                                                $sOptUnitExtra = (float) ($sItem->options?->sum('extra_price') ?? 0);
                                                $sAddsSum = (float) ($sItem->additions?->sum(fn ($a) => round(((float) ($a->pending_quantity ?? $a->quantity ?? 0)) * ((float) ($a->unit_price ?? 0)), 2)) ?? 0);
                                                $sBaseTotal = round((float) $sItem->unit_price * $sPendingQty, 2);
                                                $sNoteClean = $sItem->clean_note;
                                            @endphp
                                            <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div class="small fw-bold text-dark lh-sm">
                                                        <span class="text-success font-monospace">{{ $sPendingQty }}x</span>
                                                        {{ $sItem->product->nombre ?? 'Plato' }}
                                                    </div>
                                                    <div class="text-end flex-shrink-0">
                                                        <span class="small fw-bold text-dark font-monospace text-nowrap d-block">
                                                            ${{ number_format($sPendingSubtotal, 0, ',', '.') }}
                                                        </span>
                                                        @if($sOptUnitExtra > 0 || $sAddsSum > 0)
                                                            <span class="text-muted d-block font-monospace" style="font-size: 0.67rem;">
                                                                Base ${{ number_format($sBaseTotal, 0, ',', '.') }}@if($sOptUnitExtra > 0) + Opc. +${{ number_format($sOptUnitExtra * $sPendingQty, 0, ',', '.') }}@endif @if($sAddsSum > 0) + Adic. +${{ number_format($sAddsSum, 0, ',', '.') }}@endif
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if($sItem->options && $sItem->options->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                                        @foreach($sItem->options as $sOpt)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.69rem;">
                                                                {{ $sOpt->group_name ? $sOpt->group_name . ': ' : '' }}{{ $sOpt->option_name }}@if((float)$sOpt->extra_price > 0) +${{ number_format($sOpt->extra_price, 0, ',', '.') }}@endif
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if($sItem->additions && $sItem->additions->count() > 0)
                                                    <div class="mt-0.5 ps-2 text-muted" style="font-size: 0.72rem;">
                                                        @foreach($sItem->additions as $sAdd)
                                                            @php
                                                                $sAddQty = (float) ($sAdd->pending_quantity ?? $sAdd->quantity ?? 0);
                                                                $sAddSub = round($sAddQty * (float) ($sAdd->unit_price ?? 0), 2);
                                                            @endphp
                                                            <div class="d-flex justify-content-between gap-2">
                                                                <span>+ {{ $sAdd->addition->nombre ?? 'Adición' }} (x{{ $sAddQty }})</span>
                                                                <span class="text-success fw-semibold font-monospace text-nowrap">+${{ number_format($sAddSub, 0, ',', '.') }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if($sNoteClean !== '')
                                                    <div class="mt-1 px-2 py-0.5 rounded bg-warning-subtle text-dark border border-warning-subtle" style="font-size: 0.72rem;">
                                                        <strong>Nota:</strong> {{ $sNoteClean }}
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-center text-muted small py-2">No hay ítems pendientes por cobrar.</div>
                                        @endforelse
                                        @if($settleOrderNotes !== '')
                                            <div class="mt-2 pt-2 border-top small text-dark bg-warning-subtle px-2 py-1.5 rounded">
                                                <strong><i class="bi bi-chat-square-text me-1"></i>Nota general:</strong> {{ $settleOrderNotes }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="border-bottom pb-3 mb-3">
                                    <h6 class="fw-bold text-uppercase text-muted small mb-2"><i class="bi bi-calculator me-1"></i>Resumen de Cobro</h6>

                                    {{-- Cliente Facturación --}}
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold text-dark mb-1">
                                            <i class="bi bi-person text-success me-1"></i>Cliente Facturación:
                                        </label>
                                        <div class="input-group input-group-sm mb-1">
                                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                            <input type="text" class="form-control" placeholder="Filtrar por cédula o nombre..." oninput="filterCustomerSelectBox(this.value, 'settleCustomerSelect')" autocomplete="off">
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <select id="settleCustomerSelect" class="form-select form-select-sm">
                                                <option value="" data-name="{{ $order->customer_name ?: 'Consumidor Final' }}" data-doc="222222222222" data-phone="{{ $order->delivery_phone ?? '' }}">{{ $order->customer_name ? ($order->customer_name . ' (Comanda)') : 'Consumidor Final (222222222222)' }}</option>
                                                @foreach($customers as $c)
                                                    @if($c->document !== '222222222222')
                                                        <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-doc="{{ $c->document ?? '' }}" data-phone="{{ $c->phone ?? '' }}" {{ ($order->customer_id == $c->id) ? 'selected' : '' }}>
                                                            {{ $c->display_label }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-outline-success" onclick="openQuickCustomerModal('settle')" title="Crear Cliente Rápido">
                                                <i class="bi bi-person-plus-fill"></i>
                                            </button>
                                        </div>
                                    </div>

                                    @if($order->order_type === 'table')
                                        <div class="mb-2">
                                            <label for="settleTableSelect" class="form-label small fw-bold text-dark mb-1">
                                                <i class="bi bi-grid-3x3-gap text-primary me-1"></i>Mesa (se imprime en la factura):
                                            </label>
                                            <select id="settleTableSelect" class="form-select form-select-sm">
                                                @if($order->table)
                                                    <option value="{{ $order->table->id }}" selected>{{ $order->table->name }} (Mesa actual)</option>
                                                @else
                                                    <option value="" selected>-- Seleccionar mesa (opcional) --</option>
                                                @endif
                                                @foreach($availableTables ?? [] as $avTbl)
                                                    <option value="{{ $avTbl->id }}">{{ $avTbl->name }} (Libre)</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    {{-- Stepper Descuento (%) --}}
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-bold text-dark mb-0">
                                                <i class="bi bi-tag text-danger me-1"></i>Descuento (%):
                                            </label>
                                            <span class="small text-muted font-monospace" id="settleDiscountAmountLabel">$0</span>
                                        </div>
                                        <div class="input-group">
                                            <button type="button" class="btn btn-outline-secondary px-2.5" onclick="changeSettleDiscount(-5)">-</button>
                                            <input type="number" id="settleDiscountPercent" class="form-control text-center fw-bold font-monospace no-spinners" style="min-width: 64px;" min="0" max="100" step="5" value="0" oninput="onSettleDiscountInput()">
                                            <button type="button" class="btn btn-outline-secondary px-2.5" onclick="changeSettleDiscount(5)">+</button>
                                        </div>
                                    </div>

                                    {{-- Switches Táctiles de Propina e Impuesto --}}
                                    <div class="card p-2.5 border rounded-3 mb-2 bg-white">
                                        @if($order->order_type === 'table')
                                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                                <div>
                                                    <label class="form-check-label small fw-bold text-dark cursor-pointer d-block mb-0" for="settleTipSwitch">
                                                        <i class="bi bi-heart-fill text-success me-1"></i>Propina Voluntaria (10%)
                                                    </label>
                                                    <small class="text-muted" style="font-size: 0.72rem;">Sugerido voluntario</small>
                                                </div>
                                                <div class="form-check form-switch m-0">
                                                    <input class="form-check-input" type="checkbox" id="settleTipSwitch" onchange="toggleSettleTip(this.checked)" style="width: 2.3em; height: 1.25em; cursor: pointer;">
                                                </div>
                                            </div>
                                            <div id="settleTipCustomContainer" class="d-none pt-1.5 border-top mb-1">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-light text-muted small">Monto Propina: $</span>
                                                    <input type="text" inputmode="numeric" id="settleTipAmount" class="form-control form-control-sm text-end fw-bold text-success font-monospace cop-currency-input" value="0" oninput="onSettleTipAmountChange()">
                                                </div>
                                            </div>
                                        @endif
                                        <div class="d-flex align-items-center justify-content-between pt-1.5 {{ $order->order_type === 'table' ? 'border-top' : '' }}">
                                            <div>
                                                <label class="form-check-label small fw-bold text-dark cursor-pointer d-block mb-0" for="settleTaxSwitch">
                                                    <i class="bi bi-receipt text-info me-1"></i>Impuesto (INC 8%)
                                                </label>
                                                <small class="text-muted" style="font-size: 0.72rem;">Consumo gravable nacional</small>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="settleTaxSwitch" onchange="toggleSettleTax(this.checked)" style="width: 2.3em; height: 1.25em; cursor: pointer;">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Desglose Numérico --}}
                                    @php
                                        $settlePlatosBase = 0.0;
                                        $settleAgrandados = 0.0;
                                        $settleAdiciones = 0.0;
                                        $settleDesechables = 0.0;
                                        $settleDesechablesQty = 0.0;
                                        foreach ($unpaidSettleItems as $uIt) {
                                            $uQty = (float) ($uIt->pending_quantity ?? $uIt->quantity);
                                            $esDesechableSettle = (!empty($disposableProduct) && (int) $uIt->product_id === (int) $disposableProduct->id)
                                                || str_contains(strtolower((string) ($uIt->notes ?? '')), 'desechable');
                                            if ($esDesechableSettle) {
                                                $settleDesechables += ((float) $uIt->unit_price) * $uQty;
                                                $settleDesechablesQty += $uQty;
                                                continue;
                                            }
                                            $settlePlatosBase += ((float) $uIt->unit_price) * $uQty;
                                            if ($uIt->options) {
                                                $settleAgrandados += ((float) $uIt->options->sum('extra_price')) * $uQty;
                                            }
                                            if ($uIt->additions) {
                                                foreach ($uIt->additions as $uAdd) {
                                                    $uAddQty = (float) ($uAdd->pending_quantity ?? $uAdd->quantity ?? 0);
                                                    $settleAdiciones += ((float) ($uAdd->unit_price ?? 0)) * $uAddQty;
                                                }
                                            }
                                        }
                                    @endphp
                                    @if($settleAgrandados > 0 || $settleAdiciones > 0 || $settleDesechables > 0)
                                        <div class="rounded-3 bg-white border p-2 mb-2 small">
                                            <div class="d-flex justify-content-between text-muted mb-0.5">
                                                <span>Platos base:</span>
                                                <span class="fw-semibold text-dark font-monospace">${{ number_format($settlePlatosBase, 0, ',', '.') }}</span>
                                            </div>
                                            @if($settleAgrandados > 0)
                                                <div class="d-flex justify-content-between text-success mb-0.5">
                                                    <span>Agrandados / opciones:</span>
                                                    <span class="fw-semibold font-monospace">+${{ number_format($settleAgrandados, 0, ',', '.') }}</span>
                                                </div>
                                            @endif
                                            @if($settleAdiciones > 0)
                                                <div class="d-flex justify-content-between text-success mb-0.5">
                                                    <span>Adiciones / extras:</span>
                                                    <span class="fw-semibold font-monospace">+${{ number_format($settleAdiciones, 0, ',', '.') }}</span>
                                                </div>
                                            @endif
                                            @if($settleDesechables > 0)
                                                <div class="d-flex justify-content-between text-warning-emphasis fw-semibold pt-1 mt-1 border-top border-warning-subtle">
                                                    <span><i class="bi bi-box-seam me-1"></i>Desechables ({{ (float)$settleDesechablesQty }}x):</span>
                                                    <span class="font-monospace">+${{ number_format($settleDesechables, 0, ',', '.') }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-muted small">Subtotal Consumo:</span>
                                        <span class="fw-semibold font-monospace" id="settleSummarySubtotal">${{ number_format($pendingSubtotal ?? $order->subtotal, 0, ',', '.') }}</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="settleSummaryDiscountRow">
                                        <span class="text-danger small">Descuento (<span id="settleSummaryDiscountPercent">0</span>%):</span>
                                        <span class="fw-bold font-monospace text-danger" id="settleSummaryDiscount">-$0</span>
                                    </div>

                                    @if($order->order_type === 'delivery')
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small">Flete Domicilio:</span>
                                            <span class="fw-semibold font-monospace">${{ number_format($order->delivery_fee ?? 0, 0, ',', '.') }}</span>
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="settleSummaryTipRow">
                                        <span class="text-success small"><i class="bi bi-heart me-1"></i>Propina voluntaria:</span>
                                        <span class="fw-bold font-monospace text-success" id="settleSummaryTip">+$0</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="settleSummaryTaxRow">
                                        <span class="text-info-emphasis small"><i class="bi bi-receipt me-1"></i>Impuesto INC (8%):</span>
                                        <span class="fw-bold font-monospace text-dark" id="settleSummaryTax">+$0</span>
                                    </div>

                                    {{-- Caja Destacada de Total a Cobrar --}}
                                    <div class="bg-white p-3 rounded-3 border mt-2 text-center shadow-sm">
                                        <span class="text-muted small d-block text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">TOTAL A COBRAR</span>
                                        <span class="fw-black fs-2 font-monospace d-block" id="settleModalTotal" style="color: #10B981;">${{ number_format($pendingTotal ?? $order->total, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2 mt-2">
                                <button type="button" class="btn btn-califit w-100 py-2.5 rounded-pill fw-bold shadow-sm d-flex justify-content-center align-items-center gap-2" style="min-height: 48px;" id="btnSubmitSettlePrint" onclick="submitSettle(true)">
                                    <i class="bi bi-printer-fill fs-5"></i>
                                    <span class="fs-6">Imprimir Factura</span>
                                </button>
                                <button type="button" class="btn btn-outline-dark w-100 py-2.5 rounded-pill fw-bold d-flex justify-content-center align-items-center gap-2" style="min-height: 46px;" id="btnSubmitSettleClose" onclick="submitSettle(false)">
                                    <i class="bi bi-check2-circle fs-5"></i>
                                    <span class="fs-6">Cerrar Venta (Sin Factura)</span>
                                </button>
                                <button type="button" class="btn btn-outline-warning text-dark w-100 py-2 rounded-pill fw-semibold small" onclick="openDisposableFromSettlement()">
                                    <i class="bi bi-box-seam me-1"></i> ¿Pidió desechable para llevar? Agregar
                                </button>
                                <small class="text-muted text-center d-block mt-1" style="font-size: 0.72rem;">
                                    Libera la mesa al instante; elige si deseas emitir la factura de 80 mm o cerrar sin imprimir.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL VISTA PREVIA COMANDA TÉRMICA 80MM --}}
<div class="modal fade" id="kitchenPreviewModal" tabindex="-1" aria-labelledby="kitchenPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 410px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-2.5 px-3 border-bottom border-secondary">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-receipt-cutoff text-warning fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="kitchenPreviewModalLabel">Comanda Cocina / Barra (80mm)</h6>
                        <small class="text-white-50" id="kitchenPreviewSubtitle" style="font-size: 0.74rem;">{{ $order->order_number }} &bull; Papel Térmico 80mm</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-2 bg-secondary-subtle d-flex justify-content-center">
                <div class="bg-white shadow-sm border rounded-2 overflow-hidden" style="width: 328px; max-width: 100%;">
                    <iframe id="kitchenPreviewIframe" src="about:blank" title="Vista Previa Comanda 80mm" style="width: 100%; height: 470px; border: 0;"></iframe>
                </div>
            </div>
            <div class="modal-footer bg-white py-2 px-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cerrar</button>
                <a id="kitchenPreviewPrintBtn" href="{{ route('prints.orders.kitchen', ['order' => $order, 'batch' => 'all', 'reprint' => 1]) }}" target="_blank" class="btn btn-califit btn-sm rounded-pill px-3 fw-bold">
                    <i class="bi bi-printer-fill me-1"></i> Imprimir en 80mm
                </a>
            </div>
        </div>
    </div>
</div>

{{-- MODAL EDITAR NOTA GENERAL DE MESA --}}
@if(!in_array($order->status, ['closed', 'cancelled']))
<div class="modal fade" id="orderNotesModal" tabindex="-1" aria-labelledby="orderNotesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('restaurant.orders.update-notes', $order) }}" method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            @method('PATCH')
            <div class="modal-header py-3 px-4 text-white" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="orderNotesModalLabel">
                        <i class="bi bi-chat-square-text text-success me-2"></i>Observaciones de Mesa {{ $order->table?->name ?? $order->order_number }}
                    </h6>
                    <small class="text-white-50">Se mostrará en las comandas de preparación y en la cabecera de la mesa.</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="mb-3">
                    <label for="orderNotesTextarea" class="form-label small fw-bold text-dark mb-1">Observación General del Cliente:</label>
                    <textarea name="notes" id="orderNotesTextarea" class="form-control" rows="3" maxlength="500" placeholder="Ej: Todo sin sal, servir sopas primero, alergia al maní...">{{ $order->clean_notes ?? '' }}</textarea>
                </div>
                <div>
                    <span class="small text-muted fw-semibold d-block mb-1.5">Atajos frecuentes:</span>
                    <div class="d-flex flex-wrap gap-1.5">
                        @foreach(['Sin sal', 'Salsas aparte', 'Servir todo junto', 'Para llevar después', 'Cubiertos extra'] as $quickNote)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-2.5 small" onclick="appendQuickOrderNote('{{ $quickNote }}')">
                                + {{ $quickNote }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-califit btn-sm px-4 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Guardar Nota de Mesa
                </button>
            </div>
        </form>
    </div>
</div>
<script>
function appendQuickOrderNote(text) {
    const ta = document.getElementById('orderNotesTextarea');
    if (!ta) return;
    const cur = ta.value.trim();
    if (!cur) {
        ta.value = text;
    } else if (!cur.toLowerCase().includes(text.toLowerCase())) {
        ta.value = cur + ', ' + text;
    }
    ta.focus();
}
</script>
@endif

{{-- MODAL DE DIVISIÓN DE CUENTA POR PLATOS (DISEÑO SIMILAR A COBRAR TOTAL) --}}
<div class="modal fade" id="splitBillModal" tabindex="-1" aria-labelledby="splitBillModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Cabecera limpia matching #settlementModal --}}
            <div class="modal-header d-flex align-items-start align-items-md-center justify-content-between gap-2 pb-3 border-bottom bg-white py-3 px-3 px-md-4">
                <div class="d-flex align-items-start align-items-md-center gap-3 min-w-0 flex-grow-1">
                    <div class="p-2 rounded-3 bg-success-subtle text-success d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                        <i class="bi bi-pie-chart-fill fs-4"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="splitBillModalLabel">Cobro Individual / Dividir Cuenta por Platos</h5>
                            <span class="badge bg-light text-secondary border fw-normal flex-shrink-0" style="font-size: 0.74rem;">{{ $order->table ? (str_starts_with(trim($order->table->name), 'Mesa') ? $order->table->name : 'Mesa ' . $order->table->name) : 'Salón' }}</span>
                        </div>
                        <div class="text-muted small mb-0 mt-1 d-flex flex-wrap align-items-center gap-2">
                            <span>Comanda <strong class="text-dark">{{ $order->order_number }}</strong></span>
                            <span class="text-secondary opacity-50">&bull;</span>
                            <span>Total Comanda: <strong class="text-dark font-monospace">${{ number_format($order->total, 0, ',', '.') }}</strong></span>
                            <span class="text-secondary opacity-50">&bull;</span>
                            <span>Pendiente por Liquidar: <strong class="text-success font-monospace" id="splitModalPendingAmount">${{ number_format($order->pending_amount, 0, ',', '.') }}</strong></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close flex-shrink-0 ms-1" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-3 p-md-4 bg-white">
                {{-- BLOQUE 1: SELECCIÓN DE PLATOS CON SUBTOTAL COMPLETO (BASE + OPCIONES + ADICIONES) --}}
                <div class="card border rounded-4 shadow-xs overflow-hidden mb-3">
                    <div class="card-header bg-light py-2.5 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark mb-0">
                                <span class="badge bg-success rounded-pill me-1">1</span>Elige los Platos / Consumos a Cobrar
                            </h6>
                            <small class="text-muted d-block">El subtotal de cada plato ya suma sus elecciones (agrandados) y adiciones.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 fw-semibold" id="splitItemsCountDisplay">0 plato(s) seleccionados</span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="btnToggleSelectAll" onclick="toggleSelectAllUnpaidItems()">
                                Marcar todos
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive split-items-scroll" style="max-height: 290px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 split-items-table">
                            <thead class="table-light small sticky-top">
                                <tr>
                                    <th style="width: 46px;" class="text-center">✓</th>
                                    <th>Plato / Elecciones / Adiciones</th>
                                    <th class="text-center" style="width: 72px;">Cant.</th>
                                    <th class="text-end d-none d-md-table-cell" style="width: 210px;">Desglose Precio</th>
                                    <th class="text-end pe-3" style="width: 130px;">Subtotal Plato</th>
                                </tr>
                            </thead>
                            <tbody id="splitItemsTbody">
                                @forelse(($splitUnitRows ?? []) as $row)
                                    @php
                                        $rowOrderItem = $order->items->firstWhere('id', $row['item_id']);
                                        $rowOptions = $row['options'] ?? [];
                                        $rowOptExtra = (float) ($row['options_extra_price'] ?? 0);
                                        $rowBaseUnit = (float) ($row['base_unit_price'] ?? $row['unit_price']);
                                        $rowQty = (float) ($row['quantity'] ?? 1);
                                        $rowBaseSub = (float) ($row['base_subtotal'] ?? round($rowBaseUnit * $rowQty, 2));
                                        $rowOptsSub = (float) ($row['options_subtotal'] ?? round($rowOptExtra * $rowQty, 2));
                                        $rowAddsSub = (float) ($row['additions_subtotal'] ?? array_sum(array_column($row['additions'] ?? [], 'subtotal')));
                                        $rowNote = trim((string) ($row['notes'] ?? ''));
                                    @endphp
                                    <tr class="split-unit-row"
                                        data-split-row-key="{{ $row['row_key'] }}"
                                        tabindex="0"
                                        role="checkbox"
                                        aria-checked="false"
                                        onclick="toggleItemRowCheckbox(event, '{{ $row['row_key'] }}')"
                                        onkeydown="handleSplitRowKeydown(event, '{{ $row['row_key'] }}')">
                                        <td class="text-center split-cell-check">
                                            <input type="checkbox" class="form-check-input split-item-checkbox m-0"
                                                   id="split_row_{{ $row['row_key'] }}"
                                                   value="{{ $row['row_key'] }}"
                                                   data-item-id="{{ $row['item_id'] }}"
                                                   data-quantity="{{ $row['quantity'] }}"
                                                   data-subtotal="{{ $row['subtotal'] }}"
                                                   data-base-sub="{{ $rowBaseSub }}"
                                                   data-opts-sub="{{ $rowOptsSub }}"
                                                   data-adds-sub="{{ $rowAddsSub }}"
                                                   data-additions='@json($row['additions'])'
                                                   onchange="calculateItemSplitTotal()"
                                                   style="width: 1.35rem; height: 1.35rem; cursor: pointer;">
                                        </td>
                                        <td class="split-cell-info">
                                            <label for="split_row_{{ $row['row_key'] }}" class="fw-bold text-dark mb-0 d-flex align-items-center flex-wrap gap-1.5" style="cursor: pointer;">
                                                <span class="text-break">{{ $row['product_name'] }}</span>
                                                @if(!empty($row['unit_label']))
                                                    <span class="badge bg-light text-secondary border fw-normal flex-shrink-0" style="font-size: 0.72rem;">
                                                        {{ $row['unit_label'] }}
                                                    </span>
                                                @endif
                                            </label>
                                            @if(!empty($rowOptions))
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach($rowOptions as $uOpt)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.7rem;">
                                                            {{ !empty($uOpt['group_name']) ? ($uOpt['group_name'] . ': ') : '' }}{{ $uOpt['option_name'] ?? '' }}@if((float)($uOpt['extra_price'] ?? 0) > 0) <strong class="font-monospace">+${{ number_format($uOpt['extra_price'], 0, ',', '.') }}</strong>@endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @elseif($rowOrderItem && $rowOrderItem->options && $rowOrderItem->options->count() > 0)
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach($rowOrderItem->options as $uOpt)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.7rem;">
                                                            {{ $uOpt->group_name ? ($uOpt->group_name . ': ') : '' }}{{ $uOpt->option_name }}@if((float)$uOpt->extra_price > 0) <strong class="font-monospace">+${{ number_format($uOpt->extra_price, 0, ',', '.') }}</strong>@endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if(!empty($row['additions']))
                                                <div class="small text-muted ps-2 border-start border-2 border-success mt-1">
                                                    @foreach($row['additions'] as $uAdd)
                                                        <div>+ {{ $uAdd['name'] }} (x{{ (float)$uAdd['quantity'] }}) <strong class="text-success font-monospace">+${{ number_format($uAdd['subtotal'], 0, ',', '.') }}</strong></div>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if($rowNote !== '')
                                                <div class="mt-1 px-2 py-0.5 rounded bg-warning-subtle text-dark border border-warning-subtle d-inline-block" style="font-size: 0.72rem;">
                                                    <i class="bi bi-chat-left-text me-1"></i>{{ $rowNote }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center font-monospace split-cell-qty fw-semibold">{{ $rowQty }}</td>
                                        <td class="text-end d-none d-md-table-cell small font-monospace text-muted">
                                            <div>Base: ${{ number_format($rowBaseSub, 0, ',', '.') }}</div>
                                            @if($rowOptsSub > 0)
                                                <div class="text-success">Opc.: +${{ number_format($rowOptsSub, 0, ',', '.') }}</div>
                                            @endif
                                            @if($rowAddsSub > 0)
                                                <div class="text-success">Adic.: +${{ number_format($rowAddsSub, 0, ',', '.') }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 fw-black text-dark font-monospace fs-6 split-cell-subtotal split-unit-subtotal">
                                            ${{ number_format($row['subtotal'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="split-empty-row">
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="bi bi-check-circle text-success fs-2 d-block mb-1"></i>
                                            ¡Todos los platos de la comanda ya han sido liquidados!
                                        </td>
                                    </tr>
                                @endforelse

                                {{-- Trazabilidad de platos ya liquidados --}}
                                @if($order->splits && $order->splits->where('status', 'paid')->isNotEmpty())
                                    @foreach($order->splits->where('status', 'paid')->sortBy('share_number') as $prevSplit)
                                        @php
                                            $prevSale = $prevSplit->sale;
                                            $prevIsCredit = (bool) ($prevSplit->is_credit || ($prevSale && $prevSale->is_credit));
                                            $prevCust = $prevSplit->customer?->name ?? $prevSale?->customer_name ?? 'Consumidor Final';
                                            $prevItemsSummary = $prevSplit->items_summary ?? [];
                                        @endphp
                                        @foreach($prevItemsSummary as $pItem)
                                            <tr class="table-light opacity-75">
                                                <td class="text-center split-cell-check">
                                                    <input type="checkbox" class="form-check-input m-0" checked disabled style="width: 1.35rem; height: 1.35rem;">
                                                </td>
                                                <td class="split-cell-info">
                                                    <div class="text-muted text-decoration-line-through text-break">{{ $pItem['product_name'] ?? 'Plato' }}</div>
                                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-0.5">
                                                        @if($prevIsCredit)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                                                <i class="bi bi-wallet2 me-1"></i>A Crédito / Fiado
                                                            </span>
                                                        @else
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                                                <i class="bi bi-check2-all me-1"></i>Pagado
                                                            </span>
                                                        @endif
                                                        <small class="text-muted" style="font-size: 0.72rem;">{{ $prevCust }}{{ $prevSale ? ' · ' . $prevSale->invoice_number : '' }}</small>
                                                    </div>
                                                </td>
                                                <td class="text-center text-muted font-monospace split-cell-qty">{{ (float)($pItem['quantity'] ?? 1) }}</td>
                                                <td class="text-end d-none d-md-table-cell text-muted small">Liquidado</td>
                                                <td class="text-end pe-3 text-muted font-monospace split-cell-subtotal split-unit-subtotal">${{ number_format($pItem['subtotal'] ?? 0, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                @else
                                    @foreach($order->items->where('status', '!=', 'cancelled')->where('is_paid', true) as $paidItem)
                                        <tr class="table-light opacity-75">
                                            <td class="text-center split-cell-check">
                                                <input type="checkbox" class="form-check-input m-0" checked disabled style="width: 1.35rem; height: 1.35rem;">
                                            </td>
                                            <td class="split-cell-info">
                                                <div class="text-muted text-decoration-line-through text-break">{{ $paidItem->product->nombre }}</div>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 mt-0.5" style="font-size: 0.7rem;">
                                                    <i class="bi bi-check2-all me-1"></i>Pagado
                                                </span>
                                            </td>
                                            <td class="text-center text-muted font-monospace split-cell-qty">{{ (float)$paidItem->quantity }}</td>
                                            <td class="text-end d-none d-md-table-cell text-muted small">Liquidado</td>
                                            <td class="text-end pe-3 text-muted font-monospace split-cell-subtotal split-unit-subtotal">${{ number_format($paidItem->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- BLOQUE 2: GRID DE COBRO (MISMO ORDEN QUE COBRAR TOTAL) --}}
                <div class="row g-3 g-lg-4">
                    {{-- COLUMNA IZQUIERDA (7 cols): CRÉDITO/FIADO + MÉTODOS DE PAGO + EFECTIVO + CAMBIO + NOTA --}}
                    <div class="col-12 col-lg-7">
                        <div class="card p-3 border rounded-3 bg-white h-100">
                            {{-- Venta a Crédito / Fiado --}}
                            <div class="split-credit-card p-3 mb-3" id="splitCreditCard">
                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <label class="d-flex align-items-center gap-2.5 mb-0 min-w-0 flex-grow-1" for="splitCreditSwitch" style="cursor: pointer;">
                                        <span class="rounded-3 bg-warning-subtle text-warning-emphasis d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi bi-wallet2 fs-6"></i>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.9rem;">Despachar bajo Venta a Crédito / Fiado</span>
                                            <small class="text-muted d-block" style="font-size: 0.74rem;">Enviar platos seleccionados a Cartera del cliente</small>
                                        </span>
                                    </label>
                                    <div class="form-check form-switch m-0 p-0 flex-shrink-0">
                                        <input class="form-check-input m-0" type="checkbox" id="splitCreditSwitch" onchange="toggleSplitCreditMode(this.checked)" autocomplete="off" style="width: 2.75rem; height: 1.45rem; cursor: pointer;">
                                    </div>
                                </div>
                                <div id="splitCreditFields" class="mt-3 pt-3 border-top d-none">
                                    <div class="alert alert-warning py-2 px-2.5 rounded-3 small mb-2.5 d-flex align-items-start gap-2" style="font-size: 0.76rem;">
                                        <i class="bi bi-exclamation-triangle-fill text-warning flex-shrink-0 mt-0.5"></i>
                                        <div>
                                            <strong>Aislamiento de Caja:</strong> El inventario se descontará inmediatamente, pero no sumará dinero en caja hoy.
                                        </div>
                                    </div>

                                    <div class="mb-2.5">
                                        <label class="form-label small fw-bold text-dark mb-1">Cliente Registrado Obligatorio: <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm mb-1.5">
                                            <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                            <input type="text" class="form-control" placeholder="Filtrar por nombre, cédula o teléfono..." oninput="filterCustomerSelectBox(this.value, 'splitCreditCustomerSelect')" autocomplete="off">
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <select id="splitCreditCustomerSelect" class="form-select form-select-sm" onchange="onSplitCreditCustomerChange()">
                                                <option value="">-- Seleccione un cliente registrado --</option>
                                                @foreach($customers as $c)
                                                    @if($c->document !== '222222222222')
                                                        <option value="{{ $c->id }}" data-doc="{{ $c->document ?? '' }}" data-phone="{{ $c->phone ?? '' }}" data-name="{{ $c->name }}" {{ $order->customer_id == $c->id ? 'selected' : '' }}>
                                                            {{ $c->display_label }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-outline-success px-2.5" onclick="openQuickCustomerModal('split_credit')" title="Crear Cliente Rápido">
                                                <i class="bi bi-person-plus-fill"></i>
                                            </button>
                                        </div>
                                        <div id="splitCreditCustomerError" class="text-danger small mt-1.5 d-none fw-semibold" style="font-size: 0.75rem;">
                                            <i class="bi bi-x-circle me-1"></i>Debe seleccionar un cliente registrado distinto a Consumidor Final.
                                        </div>
                                        <div id="splitCreditPhoneHint" class="mt-1.5 d-none">
                                            <span class="badge rounded-pill fw-normal px-2.5 py-1 d-inline-flex align-items-center gap-1 text-wrap text-start" style="background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; font-size: 0.74rem;">
                                                <i class="bi bi-info-circle flex-shrink-0"></i>
                                                <span>Recomendado: agregar teléfono para seguimiento de cobro</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="row g-2">
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-bold text-dark mb-1" style="font-size: 0.74rem;">Fecha Límite de Pago:</label>
                                            <input type="date" id="splitCreditDueDate" class="form-control form-control-sm" value="{{ now()->addDays(15)->format('Y-m-d') }}">
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-bold text-dark mb-1" style="font-size: 0.74rem;">Estado de Cartera:</label>
                                            <input type="text" class="form-control form-control-sm bg-white fw-bold text-warning-emphasis" readonly value="PENDIENTE DE COBRO">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Métodos de Pago Mixtos --}}
                            <div id="splitStandardPaymentsSection">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <span class="fw-bold text-dark small text-uppercase mb-0">
                                        <i class="bi bi-credit-card-2-front text-success me-1"></i>Métodos de Pago
                                    </span>
                                    <div class="d-flex gap-1.5 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2.5 rounded-pill fw-semibold" onclick="splitPartialHalf()" style="font-size: 0.74rem;">
                                            <i class="bi bi-columns-gap me-1"></i>50/50
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success py-0.5 px-2.5 rounded-pill fw-semibold" onclick="addSplitPaymentLine()" id="btnSplitAddPayment" style="font-size: 0.74rem;">
                                            <i class="bi bi-plus-circle me-1"></i>Agregar método
                                        </button>
                                    </div>
                                </div>

                                <div id="splitNoItemsAlert" class="alert alert-info py-2 px-3 rounded-3 small mb-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-info-circle-fill fs-5 text-info flex-shrink-0"></i>
                                    <span>Seleccione al menos un plato arriba para habilitar las líneas de pago.</span>
                                </div>

                                <div id="splitPaymentLinesContainer" class="d-flex flex-column gap-2 mb-2"></div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 mb-2 border-top small">
                                    <span class="text-muted">Total Cubierto: <strong class="font-monospace text-dark" id="splitCoveredText">$0</strong></span>
                                    <span class="badge bg-light text-muted border font-monospace px-2 py-1" id="splitCoveredBadge">$0 (Exacto)</span>
                                </div>

                                <div id="splitCashShortcuts" class="d-flex flex-wrap align-items-center gap-1.5 pt-2 border-top mb-2">
                                    <span class="small text-muted fw-semibold me-1" style="font-size: 0.73rem;"><i class="bi bi-lightning-charge text-warning me-1"></i>Efectivo:</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSplitCashQuick('exact')">Exacto</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSplitCashQuick(10000)">$10.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSplitCashQuick(20000)">$20.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSplitCashQuick(50000)">$50.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 fw-semibold rounded-pill" style="font-size: 0.73rem;" onclick="setSplitCashQuick(100000)">$100.000</button>
                                </div>

                                <div class="py-2 px-3 rounded-3 mb-3" id="splitChangeBox" style="background-color: #ecfdf5; border: 1px solid #a7f3d0;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.7rem;">Cambio / Vuelto al Cliente</span>
                                        <h5 class="fw-black mb-0 text-success font-monospace" id="splitChangeDisplay">$0</h5>
                                    </div>
                                </div>
                            </div>

                            {{-- Observaciones de Facturación --}}
                            <div class="mt-auto pt-2 border-top">
                                <label class="form-label small fw-semibold text-dark mb-1" for="splitItemNotes">Observaciones de esta Factura Individual (Opcional):</label>
                                <input type="text" id="splitItemNotes" class="form-control form-control-sm" placeholder="Ej: Cuenta comensal 1, transferencia verificada...">
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA (5 cols): CLIENTE + DESCUENTO + PROPINA/INC + DESGLOSE DE PLATOS + TOTAL --}}
                    <div class="col-12 col-lg-5">
                        <div class="card p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="fw-bold text-uppercase text-muted small mb-2.5">
                                    <i class="bi bi-calculator me-1"></i>Resumen de Cobro Individual
                                </h6>

                                {{-- Cliente Facturación (Contado) --}}
                                <div class="mb-2.5" id="splitStandardClientWrapper">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="bi bi-person text-success me-1"></i>Cliente Facturación:
                                    </label>
                                    <div class="input-group input-group-sm mb-1">
                                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                                        <input type="text" class="form-control" placeholder="Filtrar por cédula o nombre..." oninput="filterCustomerSelectBox(this.value, 'splitItemCustomerSelect')" autocomplete="off">
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <select id="splitItemCustomerSelect" class="form-select form-select-sm">
                                            <option value="" data-name="Consumidor Final" data-doc="222222222222" data-phone="">Consumidor Final (222222222222)</option>
                                            @foreach($customers as $c)
                                                @if($c->document !== '222222222222')
                                                    <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-doc="{{ $c->document ?? '' }}" data-phone="{{ $c->phone ?? '' }}">
                                                        {{ $c->display_label }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button type="button" class="btn btn-outline-success" onclick="openQuickCustomerModal('split')" title="Crear Cliente Rápido">
                                            <i class="bi bi-person-plus-fill"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- Descuento (%) --}}
                                <div class="mb-2.5" id="splitDiscountWrapper">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-bold text-dark mb-0">
                                            <i class="bi bi-tag text-danger me-1"></i>Descuento (%):
                                        </label>
                                        <span class="small text-muted font-monospace" id="splitDiscountAmountLabel">$0</span>
                                    </div>
                                    <div class="input-group">
                                        <button type="button" class="btn btn-outline-secondary px-2.5 fw-bold" onclick="changeSplitDiscount(-5)">-</button>
                                        <input type="number" id="splitItemDiscountPercent" class="form-control text-center fw-bold font-monospace no-spinners" min="0" max="100" step="5" value="0" oninput="onSplitDiscountInput()">
                                        <button type="button" class="btn btn-outline-secondary px-2.5 fw-bold" onclick="changeSplitDiscount(5)">+</button>
                                    </div>
                                </div>

                                {{-- Switches Propina e Impuesto --}}
                                <div class="card p-2.5 border rounded-3 mb-2.5 bg-white">
                                    @if($order->order_type === 'table')
                                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                                            <div>
                                                <label class="form-check-label small fw-bold text-dark cursor-pointer d-block mb-0" for="splitItemTipSwitch">
                                                    <i class="bi bi-heart-fill text-success me-1"></i>Propina Voluntaria (10%)
                                                </label>
                                                <small class="text-muted" style="font-size: 0.72rem;">Sugerido voluntario</small>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="splitItemTipSwitch" onchange="toggleSplitTip(this.checked)" style="width: 2.3em; height: 1.25em; cursor: pointer;">
                                            </div>
                                        </div>
                                        <div id="splitItemTipCustomContainer" class="d-none pt-1.5 border-top mb-1">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light text-muted small">Monto Propina: $</span>
                                                <input type="text" inputmode="numeric" id="splitItemTipAmount" class="form-control form-control-sm text-end fw-bold text-success font-monospace cop-currency-input" value="0" oninput="onSplitTipAmountChange()">
                                            </div>
                                        </div>
                                    @endif
                                    <div class="d-flex align-items-center justify-content-between {{ $order->order_type === 'table' ? 'pt-1.5 border-top' : '' }}">
                                        <div>
                                            <label class="form-check-label small fw-bold text-dark cursor-pointer d-block mb-0" for="splitItemTaxSwitch">
                                                <i class="bi bi-receipt text-info me-1"></i>Impuesto (INC 8%)
                                            </label>
                                            <small class="text-muted" style="font-size: 0.72rem;">Consumo gravable nacional</small>
                                        </div>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" id="splitItemTaxSwitch" onchange="toggleSplitTax(this.checked)" style="width: 2.3em; height: 1.25em; cursor: pointer;">
                                        </div>
                                    </div>
                                </div>

                                {{-- Desglose detallado de Subtotales --}}
                                <div class="rounded-3 bg-white border p-2.5 mb-2 small d-none" id="splitBreakdownCard">
                                    <div class="d-flex justify-content-between text-muted mb-0.5">
                                        <span>Platos base:</span>
                                        <span class="fw-semibold text-dark font-monospace" id="splitBreakdownBase">$0</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-success mb-0.5 d-none" id="splitBreakdownOptsRow">
                                        <span>Agrandados / opciones:</span>
                                        <span class="fw-semibold font-monospace" id="splitBreakdownOpts">+$0</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-success d-none" id="splitBreakdownAddsRow">
                                        <span>Adiciones / extras:</span>
                                        <span class="fw-semibold font-monospace" id="splitBreakdownAdds">+$0</span>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small">Subtotal Seleccionado (<span id="splitSummaryCountBadge">0</span> ref):</span>
                                    <span class="fw-semibold font-monospace text-dark" id="splitSummarySubtotal">$0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="splitSummaryDiscountRow">
                                    <span class="text-danger small">Descuento (<span id="splitSummaryDiscountPercent">0</span>%):</span>
                                    <span class="fw-bold font-monospace text-danger" id="splitSummaryDiscount">-$0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="splitSummaryTipRow">
                                    <span class="text-success small"><i class="bi bi-heart me-1"></i>Propina voluntaria:</span>
                                    <span class="fw-bold font-monospace text-success" id="splitSummaryTip">+$0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1 d-none" id="splitSummaryTaxRow">
                                    <span class="text-info-emphasis small"><i class="bi bi-receipt me-1"></i>Impuesto (INC 8%):</span>
                                    <span class="fw-bold font-monospace text-dark" id="splitSummaryTax">+$0</span>
                                </div>
                            </div>

                            {{-- Caja Destacada de Total a Liquidar --}}
                            <div class="bg-white p-3 rounded-3 border mt-2 text-center shadow-sm">
                                <span class="text-muted small d-block text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">TOTAL A LIQUIDAR</span>
                                <span class="fw-black fs-2 font-monospace d-block" id="splitItemsSelectedTotal" style="color: #10B981;">$0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Fijo Limpio y Organizado --}}
            <div class="modal-footer bg-light border-top py-2.5 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold" id="btnPartialPreBill" onclick="printPartialPreBill()">
                        <i class="bi bi-printer me-1"></i> Pre-cuenta Individual
                    </button>
                    <small class="text-muted d-none d-xl-inline" style="font-size: 0.74rem;">Mantiene los demás platos en la mesa.</small>
                </div>
                <div class="d-flex flex-wrap gap-2 ms-auto">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-outline-dark rounded-pill px-3 fw-bold" id="btnSubmitItemSplitClose" onclick="submitItemSplit(false)">
                        <i class="bi bi-check2-circle me-1"></i> Cerrar Venta (Sin Factura)
                    </button>
                    <button type="button" class="btn btn-califit rounded-pill px-4 fw-bold shadow-sm" id="btnSubmitItemSplitPrint" onclick="submitItemSplit(true)">
                        <i class="bi bi-printer-fill me-1"></i> Imprimir Factura
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL REGISTRO RÁPIDO DE CLIENTE --}}
<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-labelledby="quickCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form id="quickCustomerForm" onsubmit="submitQuickCustomer(event)" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header py-2.5 px-3 text-white" style="background-color: #111827; border-bottom: 3px solid #10B981;">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bi bi-person-plus text-success me-1"></i>Nuevo Cliente Rápido
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 bg-white">
                <div class="mb-2.5">
                    <label class="form-label small fw-bold text-dark mb-1">Nombre Completo: <span class="text-danger">*</span></label>
                    <input type="text" id="quickCustomerName" name="name" class="form-control form-control-sm" required minlength="3" maxlength="100" placeholder="Nombre del cliente">
                </div>
                <div class="mb-2.5">
                    <label class="form-label small fw-bold text-dark mb-1">Cédula / Documento / NIT <span class="text-muted fw-normal">(Opcional)</span>:</label>
                    <input type="text" id="quickCustomerDoc" name="document_number" inputmode="numeric" maxlength="12" class="form-control form-control-sm" placeholder="Opcional · Ej. 1144...">
                    <small class="text-muted d-block mt-0.5" style="font-size: 0.7rem;">Opcional. 222222222222 está reservado para Consumidor Final.</small>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Teléfono <span class="text-muted fw-normal">(Opcional)</span>:</label>
                    <input type="tel" id="quickCustomerPhone" name="phone" inputmode="numeric" maxlength="10" class="form-control form-control-sm" placeholder="Opcional · Ej. 315...">
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm px-3 fw-bold" style="background-color: #10B981; border-color: #10B981;" id="btnSubmitQuickCustomer">
                    Guardar y Asignar
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL AGREGAR DESECHABLE PARA LLEVAR --}}
<div class="modal fade" id="addDisposableModal" tabindex="-1" aria-labelledby="addDisposableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="addDisposableForm" onsubmit="submitAddDisposable(event)" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header py-2.5 px-3 text-white" style="background-color: #111827; border-bottom: 3px solid #F59E0B;">
                <h6 class="modal-title fw-bold mb-0" id="addDisposableModalLabel">
                    <i class="bi bi-box-seam text-warning me-1"></i>Agregar Desechable (Para Llevar)
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 bg-white">
                @if(!empty($disposableProduct))
                    <div class="alert alert-light border rounded-3 py-2 px-3 mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold text-dark small">{{ $disposableProduct->nombre }}</div>
                            <small class="text-muted" style="font-size: 0.72rem;">Se suma a la cuenta de esta mesa y descuenta del inventario al cobrar.</small>
                        </div>
                        <span class="badge {{ (float) $disposableProduct->stock > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} rounded-pill px-2.5 py-1 text-nowrap">
                            Stock: {{ (float) $disposableProduct->stock }} {{ $disposableProduct->unidad_corta }}
                        </span>
                    </div>

                    <div class="row g-2.5 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark mb-1">Cantidad de empaques:</label>
                            <div class="input-group input-group-sm">
                                <button type="button" class="btn btn-outline-secondary px-2.5" onclick="adjustModalDisposableQty(-1)">-</button>
                                <input type="number" id="disposableQtyInput" class="form-control text-center fw-bold font-monospace no-spinners" min="1" step="1" value="1" oninput="updateDisposableModalPreview()" required>
                                <button type="button" class="btn btn-outline-secondary px-2.5" onclick="adjustModalDisposableQty(1)">+</button>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark mb-1">Valor unitario ($):</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light fw-bold">$</span>
                                <input type="number" id="disposablePriceInput" class="form-control text-end fw-bold font-monospace no-spinners" min="0" step="500" value="{{ (int) round($disposableUnitPrice ?? 2000) }}" oninput="updateDisposableModalPreview()" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">Motivo / Nota en comanda:</label>
                        <input type="text" id="disposableNotesInput" class="form-control form-control-sm" maxlength="200" value="Empaque desechable para llevar" placeholder="Ej: Para llevar sobrante de almuerzo">
                    </div>

                    <div class="p-2.5 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold text-muted">Subtotal adicional a cargar:</span>
                        <span class="fs-5 fw-black font-monospace text-success" id="disposablePreviewTotal">+$2.000</span>
                    </div>
                @else
                    <div class="alert alert-warning border-warning rounded-3 mb-0 small">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Falta crear el producto "Desechable"</div>
                        <p class="mb-2 text-muted">Para poder cobrar desechables y descontarlos del inventario, crea primero un producto activo llamado <strong>Desechable</strong> en Productos/Inventario con unidad en <strong>Unidades</strong>.</p>
                        <a href="{{ route('products.create') }}" class="btn btn-sm btn-warning fw-bold text-dark">
                            <i class="bi bi-plus-circle me-1"></i> Crear producto Desechable
                        </a>
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancelar</button>
                @if(!empty($disposableProduct))
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold text-dark" id="btnSubmitDisposable">
                        <i class="bi bi-check2-circle me-1"></i> Agregar a la Cuenta
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

@include('restaurant.partials.dish-options-helper', ['products' => $products ?? collect()])

<script>
const ORDER_BASE_TOTAL = {{ (float)($pendingTotal ?? $order->total) }};
const ORDER_PENDING_SUBTOTAL = {{ (float)($pendingSubtotal ?? $order->subtotal) }};
const ORDER_DELIVERY_FEE = {{ $order->order_type === 'delivery' ? (float)($order->delivery_fee ?? 0) : 0 }};
let ORDER_TOTAL = ORDER_BASE_TOTAL;
const ORDER_ITEMS_DATA = @json($orderItemsData ?? []);

let stagedBatchItems = [];
let settlePaymentLines = [];
let splitPaymentLines = [];

let allBatchOptions = [];

function adjustModalDisposableQty(delta) {
    const inp = document.getElementById('disposableQtyInput');
    if (!inp) return;
    const cur = parseInt(inp.value, 10) || 1;
    inp.value = String(Math.max(1, cur + delta));
    updateDisposableModalPreview();
}

function updateDisposableModalPreview() {
    const qty = Math.max(0, parseFloat(document.getElementById('disposableQtyInput')?.value) || 0);
    const price = Math.max(0, parseFloat(document.getElementById('disposablePriceInput')?.value) || 0);
    const total = Math.round(qty * price);
    const out = document.getElementById('disposablePreviewTotal');
    if (out) out.textContent = '+$' + total.toLocaleString('es-CO');
}

function openDisposableFromSettlement() {
    const settleEl = document.getElementById('settlementModal');
    const settleModal = settleEl ? bootstrap.Modal.getInstance(settleEl) : null;
    if (settleModal) {
        settleModal.hide();
    }
    setTimeout(() => {
        const dispEl = document.getElementById('addDisposableModal');
        if (dispEl) {
            bootstrap.Modal.getOrCreateInstance(dispEl).show();
        }
    }, 220);
}

async function submitAddDisposable(event) {
    event.preventDefault();
    const qty = parseFloat(document.getElementById('disposableQtyInput')?.value || '1');
    const unitPrice = parseFloat(document.getElementById('disposablePriceInput')?.value || '0');
    const notes = document.getElementById('disposableNotesInput')?.value || 'Empaque desechable para llevar';
    const btn = document.getElementById('btnSubmitDisposable');
    if (btn) btn.disabled = true;

    try {
        const res = await fetch("{{ route('restaurant.orders.add-disposable', $order) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                quantity: qty,
                unit_price: unitPrice,
                notes: notes
            })
        });
        const data = await res.json();
        if (res.ok && data.success) {
            if (typeof califitNotify === 'function') {
                califitNotify(data.message || 'Desechable agregado a la comanda.', 'success', 'Empaque Agregado');
            }
            window.location.reload();
        } else {
            if (typeof califitNotify === 'function') {
                califitNotify(data.message || 'No se pudo agregar el desechable.', 'danger', 'Error');
            }
            if (btn) btn.disabled = false;
        }
    } catch (err) {
        console.error(err);
        if (typeof califitNotify === 'function') {
            califitNotify('Error de comunicación al agregar el desechable.', 'danger', 'Error');
        }
        if (btn) btn.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateDisposableModalPreview();
    const sel = document.getElementById('batchProductSelect');
    if (sel) {
        allBatchOptions = Array.from(sel.querySelectorAll('option')).map(opt => ({
            value: opt.value,
            text: opt.textContent.trim(),
            name: opt.dataset.name || opt.textContent.split(' - ')[0].trim(),
            price: opt.dataset.price || '0',
            isDish: opt.dataset.isDish || '0'
        }));
    }
});

function filterBatchProducts() {
    if (window.CALIFIT_PICKER) window.CALIFIT_PICKER.filter('batch');
}

function clearBatchProductSearch() {
    if (window.CALIFIT_PICKER) {
        window.CALIFIT_PICKER.clear('batch');
        return;
    }
    const sel = document.getElementById('batchProductSelect');
    if (sel) {
        sel.value = '';
        onBatchProductChange(false);
    }
}

// Manejo de nueva tanda
function onBatchProductChange(syncInput = true) {
    const sel = document.getElementById('batchProductSelect');
    const opt = sel.options[sel.selectedIndex];
    const isDish = opt ? opt.dataset.isDish === '1' : false;
    const sec = document.getElementById('batchAdditionsSection');

    if (syncInput && opt && opt.value) {
        const searchInput = document.getElementById('batchProductSearch');
        if (searchInput) {
            searchInput.value = opt.dataset.name || opt.text.split(' - ')[0].trim();
        }
    }

    if (isDish) {
        sec.classList.remove('d-none');
    } else {
        sec.classList.add('d-none');
        // Reset adiciones
        document.querySelectorAll('.batch-add-qty').forEach(el => el.textContent = '0');
    }

    if (typeof window.renderDishOptionGroupsUI === 'function') {
        window.renderDishOptionGroupsUI('batchOptionsSection', opt ? opt.value : '', 'batch');
    }
    if (window.CALIFIT_STAGE_UX) {
        window.CALIFIT_STAGE_UX.syncSelectedCard('batch');
    }
}

function adjustBatchAddQty(id, delta) {
    const el = document.getElementById(`batchAddQty_${id}`);
    if (!el) return;
    let qty = parseInt(el.textContent) || 0;
    qty = Math.max(0, qty + delta);
    el.textContent = qty;
    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncSelectedCard('batch');
}

function addStagedBatchItem() {
    const sel = document.getElementById('batchProductSelect');
    const productId = parseInt(sel.value);
    if (!productId) {
        califitNotify('Por favor selecciona un producto o plato para agregar.', 'warning', 'Plato Requerido');
        return;
    }

    const optRes = typeof window.collectDishOptionGroupsSelection === 'function'
        ? window.collectDishOptionGroupsSelection('batchOptionsSection')
        : { ok: true, optionIds: [], labels: [] };
    if (!optRes.ok) return;

    const opt = sel.options[sel.selectedIndex];
    const productName = opt.dataset.name || opt.text.split(' - ')[0].trim();
    const qty = parseFloat(document.getElementById('batchProductQty').value) || 1;
    const notes = document.getElementById('batchProductNotes').value.trim();

    const selectedAdds = [];
    document.querySelectorAll('.batch-add-qty').forEach(el => {
        const aQty = parseInt(el.textContent) || 0;
        if (aQty > 0) {
            selectedAdds.push({
                addition_id: parseInt(el.dataset.id),
                name: el.dataset.name,
                quantity: aQty
            });
        }
    });

    const combinedNotes = [optRes.skipNote, notes].filter(Boolean).join(' | ');

    stagedBatchItems.push({
        product_id: productId,
        name: productName,
        quantity: qty,
        notes: combinedNotes || null,
        additions: selectedAdds,
        options: optRes.optionIds,
        optionLabels: optRes.labels
    });

    // Resetear formulario
    clearBatchProductSearch();
    document.getElementById('batchProductQty').value = 1;
    document.getElementById('batchProductNotes').value = '';
    document.querySelectorAll('.batch-add-qty').forEach(el => el.textContent = '0');
    document.getElementById('batchAdditionsSection').classList.add('d-none');
    if (typeof window.clearDishOptionGroupsUI === 'function') {
        window.clearDishOptionGroupsUI('batchOptionsSection');
    }

    renderStagedBatchTable();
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

function renderStagedBatchTable() {
    const tbody = document.getElementById('stagedBatchTbody');
    const countBadge = document.getElementById('batchStagedCountBadge');
    tbody.innerHTML = '';

    if (countBadge) {
        countBadge.textContent = `${stagedBatchItems.length} ítem(s)`;
    }

    if (stagedBatchItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4 small">Aún no has añadido ítems a la tanda.</td></tr>';
        if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('batch', 0);
        return;
    }

    stagedBatchItems.forEach((item, index) => {
        const tr = document.createElement('tr');
        const addsStr = item.additions.map(a => `+ ${escapeHtml(a.name)} (x${escapeHtml(a.quantity)})`).join(', ') || '-';
        const optsStr = item.optionLabels && item.optionLabels.length > 0
            ? '<div class="d-flex flex-wrap gap-1 mt-1">' + item.optionLabels.map(o => `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">${escapeHtml(o)}</span>`).join('') + '</div>'
            : '';
        tr.innerHTML = `
            <td class="fw-semibold">${escapeHtml(item.name)}${optsStr}</td>
            <td class="text-center fw-bold">${escapeHtml(item.quantity)}</td>
            <td class="small text-muted">${addsStr}</td>
            <td class="small text-muted">${escapeHtml(item.notes || '-')}</td>
            <td class="text-end">
                <button type="button" class="btn btn-link text-danger p-0" onclick="removeStagedBatchItem(${index})"><i class="bi bi-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (window.CALIFIT_STAGE_UX) window.CALIFIT_STAGE_UX.syncFooterBadge('batch', stagedBatchItems.length);
}

function removeStagedBatchItem(index) {
    stagedBatchItems.splice(index, 1);
    renderStagedBatchTable();
}

async function submitBatch() {
    if (window.CALIFIT_STAGE_UX && !window.CALIFIT_STAGE_UX.guardBeforeSubmit('batch', 'btnAddBatchItem', 'la tanda')) {
        return;
    }
    if (stagedBatchItems.length === 0) {
        califitNotify('Debes agregar al menos un plato a la tanda para enviar a cocina.', 'warning', 'Tanda Vacía');
        return;
    }

    const batchOrderNotesInp = document.getElementById('batchOrderNotesInput');
    const payload = {
        items: stagedBatchItems.map(item => ({
            product_id: item.product_id,
            quantity: item.quantity,
            notes: item.notes,
            additions: item.additions.map(a => ({
                addition_id: a.addition_id,
                quantity: a.quantity
            })),
            options: item.options || []
        })),
        order_notes: batchOrderNotesInp ? batchOrderNotesInp.value.trim() : null,
        replace_order_notes: true
    };

    const btn = document.getElementById('btnSubmitBatch');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Enviando...';

    try {
        const res = await fetch("{{ route('restaurant.orders.add-items', $order) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            // Impresión automática gestionada en segundo plano por PrintQueueService (ESC/POS Pull-Queue)
            // window.open(`/prints/orders/{{ $order->id }}/kitchen/${data.batch_number}`, '_blank', 'width=340,height=620');
            location.reload();
        } else {
            califitNotify('Error al agregar tanda: ' + (data.message || JSON.stringify(data.errors || data)), 'danger', 'Error al Guardar');
        }
    } catch (err) {
        console.error(err);
        califitNotify('Ocurrió un error al enviar la tanda.', 'danger', 'Error de Red');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-fill me-1"></i> Enviar Tanda a Cocina';
    }
}

// ==========================================
// REGISTRO RÁPIDO DE CLIENTE (MODAL)
// ==========================================
let quickCustomerTarget = 'split';

function formatOrderCustomerOptionLabel(name, doc, phone) {
    const parts = [name];
    if (doc && doc !== '222222222222') parts.push(doc);
    if (phone) parts.push('Tel: ' + phone);
    return parts.join(' · ');
}

function openQuickCustomerModal(target = 'split') {
    quickCustomerTarget = target;
    const form = document.getElementById('quickCustomerForm');
    if (form) form.reset();
    const modal = new bootstrap.Modal(document.getElementById('quickCustomerModal'));
    modal.show();
}

async function submitQuickCustomer(e) {
    e.preventDefault();
    const name = document.getElementById('quickCustomerName').value.trim();
    const doc = document.getElementById('quickCustomerDoc').value.trim();
    const phone = document.getElementById('quickCustomerPhone').value.trim();

    if (!name) {
        califitNotify('El nombre del cliente es obligatorio.', 'warning', 'Validación');
        return;
    }

    const btn = document.getElementById('btnSubmitQuickCustomer');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    try {
        const res = await fetch("{{ route('customers.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                name: name,
                document: doc || null,
                document_number: doc || null,
                phone: phone || null
            })
        });

        const data = await res.json();
        if (res.ok && data.success && data.customer) {
            const newCust = data.customer;
            const splitSelect = document.getElementById('splitItemCustomerSelect');
            const splitCreditSelect = document.getElementById('splitCreditCustomerSelect');
            const settleSelect = document.getElementById('settleCustomerSelect');
            const settleCreditSelect = document.getElementById('settleCreditCustomerSelect');

            const docVal = newCust.document_number || newCust.document || '';
            const phoneVal = newCust.phone || '';
            const optLabel = formatOrderCustomerOptionLabel(newCust.name, docVal, phoneVal);

            // 1. Selector en división de platos (#splitBillModal - contado)
            if (splitSelect) {
                const newOptSplit = new Option(optLabel, newCust.id, true, true);
                newOptSplit.dataset.name = newCust.name;
                newOptSplit.dataset.doc = docVal;
                newOptSplit.dataset.phone = phoneVal;
                splitSelect.add(newOptSplit);
            }

            // 1b. Selector de crédito obligatorio en división de platos (#splitBillModal)
            if (splitCreditSelect) {
                const newOptSplitCredit = new Option(optLabel, newCust.id, true, true);
                newOptSplitCredit.dataset.doc = docVal;
                newOptSplitCredit.dataset.phone = phoneVal;
                newOptSplitCredit.dataset.name = newCust.name;
                splitCreditSelect.add(newOptSplitCredit);
            }

            // 2. Selector de facturación en liquidación (#settlementModal)
            if (settleSelect) {
                const newOptSettle = new Option(optLabel, newCust.id, true, true);
                newOptSettle.dataset.name = newCust.name;
                newOptSettle.dataset.doc = docVal;
                newOptSettle.dataset.phone = phoneVal;
                settleSelect.add(newOptSettle);
            }

            // 3. Selector de crédito obligatorio (#settlementModal)
            if (settleCreditSelect) {
                const newOptCredit = new Option(optLabel, newCust.id, true, true);
                newOptCredit.dataset.doc = docVal;
                newOptCredit.dataset.phone = phoneVal;
                newOptCredit.dataset.name = newCust.name;
                settleCreditSelect.add(newOptCredit);
            }

            // Seleccionar y disparar eventos según el origen del modal
            if (quickCustomerTarget === 'split' && splitSelect) {
                splitSelect.value = newCust.id;
                splitSelect.dispatchEvent(new Event('change'));
            } else if (quickCustomerTarget === 'split_credit' && splitCreditSelect) {
                splitCreditSelect.value = newCust.id;
                splitCreditSelect.dispatchEvent(new Event('change'));
                if (typeof onSplitCreditCustomerChange === 'function') {
                    onSplitCreditCustomerChange();
                }
                if (splitSelect) {
                    splitSelect.value = newCust.id;
                    splitSelect.dispatchEvent(new Event('change'));
                }
            } else if (quickCustomerTarget === 'credit' && settleCreditSelect) {
                settleCreditSelect.value = newCust.id;
                settleCreditSelect.dispatchEvent(new Event('change'));
                if (typeof onSettleCreditCustomerChange === 'function') {
                    onSettleCreditCustomerChange();
                }
                if (settleSelect) {
                    settleSelect.value = newCust.id;
                    settleSelect.dispatchEvent(new Event('change'));
                }
            } else {
                if (settleSelect) {
                    settleSelect.value = newCust.id;
                    settleSelect.dispatchEvent(new Event('change'));
                }
                if (settleCreditSelect) {
                    settleCreditSelect.value = newCust.id;
                    settleCreditSelect.dispatchEvent(new Event('change'));
                    if (typeof onSettleCreditCustomerChange === 'function') {
                        onSettleCreditCustomerChange();
                    }
                }
            }

            // Cerrar el modal rápido limpiamente
            const modalEl = document.getElementById('quickCustomerModal');
            const bsModal = bootstrap.Modal.getInstance(modalEl);
            if (bsModal) {
                bsModal.hide();
            }

            // Preservar estado modal-open si el modal principal sigue abierto debajo
            setTimeout(() => {
                if (document.querySelector('#settlementModal.show') || document.querySelector('#splitBillModal.show')) {
                    document.body.classList.add('modal-open');
                }
            }, 300);

            califitNotify(data.message || `Cliente '${newCust.name}' registrado exitosamente.`, 'success', 'Cliente Registrado');
        } else {
            const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Error al guardar cliente');
            califitNotify('Error al guardar cliente: ' + errMsg, 'danger', 'Error al Guardar');
        }
    } catch (err) {
        console.error(err);
        califitNotify('Ocurrió un error al guardar el cliente.', 'danger', 'Error de Red');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Guardar y Asignar';
    }
}

function openKitchenPreviewModal(batch = 'all') {
    const iframe = document.getElementById('kitchenPreviewIframe');
    const printBtn = document.getElementById('kitchenPreviewPrintBtn');
    const sub = document.getElementById('kitchenPreviewSubtitle');
    const baseUrl = @json(route('prints.orders.kitchen', ['order' => $order, 'batch' => '__BATCH__']));
    const batchStr = String(batch ?? 'all');
    const urlPreview = baseUrl.replace('__BATCH__', encodeURIComponent(batchStr)) + '?preview=1';
    const urlPrint = baseUrl.replace('__BATCH__', encodeURIComponent(batchStr)) + '?reprint=1';

    if (iframe) iframe.src = urlPreview;
    if (printBtn) printBtn.href = urlPrint;
    if (sub) {
        sub.textContent = batchStr === 'all'
            ? '{{ $order->order_number }} • Todas las tandas (80mm)'
            : `{{ $order->order_number }} • Tanda #${batchStr} (80mm)`;
    }

    const modalEl = document.getElementById('kitchenPreviewModal');
    if (modalEl) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

// ==========================================
// LIQUIDACIÓN TOTAL (COBRAR TOTAL / SETTLEMENT)
// ==========================================
let settleDiscountPercent = 0;
let settleTipActive = false;
let settleTipAmount = 0;
let settleTaxActive = false;

function openSettlementModal() {
    settleDiscountPercent = 0;
    const discInp = document.getElementById('settleDiscountPercent');
    if (discInp) discInp.value = 0;
    settleTipActive = false;
    const tipSw = document.getElementById('settleTipSwitch');
    if (tipSw) tipSw.checked = false;
    const tipCont = document.getElementById('settleTipCustomContainer');
    if (tipCont) tipCont.classList.add('d-none');
    settleTaxActive = false;
    const taxSw = document.getElementById('settleTaxSwitch');
    if (taxSw) taxSw.checked = false;

    const creditSw = document.getElementById('settleCreditSwitch');
    if (creditSw) {
        creditSw.checked = false;
        toggleSettleCreditMode(false);
    }

    recalculateSettleOrderTotal();

    settlePaymentLines = [{
        method: 'cash',
        amount: ORDER_TOTAL,
        cash_received: ORDER_TOTAL,
        reference: ''
    }];

    renderSettlePaymentLines();
    const modal = new bootstrap.Modal(document.getElementById('settlementModal'));
    modal.show();
}

function changeSettleDiscount(delta) {
    let current = parseInt(document.getElementById('settleDiscountPercent').value) || 0;
    current = Math.max(0, Math.min(100, current + delta));
    document.getElementById('settleDiscountPercent').value = current;
    onSettleDiscountInput();
}

function onSettleDiscountInput() {
    const input = document.getElementById('settleDiscountPercent');
    settleDiscountPercent = Math.max(0, Math.min(100, parseFloat(input.value) || 0));
    input.value = settleDiscountPercent;
    recalculateSettleOrderTotal();
}

function toggleSettleTip(checked) {
    settleTipActive = checked;
    const container = document.getElementById('settleTipCustomContainer');
    if (checked) {
        if (container) container.classList.remove('d-none');
        settleTipAmount = Math.round(ORDER_PENDING_SUBTOTAL * 0.10);
        const amtInput = document.getElementById('settleTipAmount');
        if (amtInput) amtInput.value = window.CalifitPayUI ? window.CalifitPayUI.fmtInput(settleTipAmount) : settleTipAmount;
    } else {
        if (container) container.classList.add('d-none');
        settleTipAmount = 0;
    }
    recalculateSettleOrderTotal();
}

function onSettleTipAmountChange() {
    const raw = document.getElementById('settleTipAmount').value;
    const val = window.parseCopNumber ? window.parseCopNumber(raw) : (parseFloat(raw) || 0);
    settleTipAmount = Math.max(0, val);
    recalculateSettleOrderTotal();
}

function toggleSettleTax(checked) {
    settleTaxActive = checked;
    recalculateSettleOrderTotal();
}

function recalculateSettleOrderTotal() {
    const subtotal = ORDER_PENDING_SUBTOTAL;
    const discount = Math.round(subtotal * (settleDiscountPercent / 100));
    const baseAfterDiscount = Math.max(0, subtotal - discount);
    const tax = settleTaxActive ? Math.round(baseAfterDiscount * 0.08) : 0;
    const tip = settleTipActive ? settleTipAmount : 0;
    const delivery = ORDER_DELIVERY_FEE;

    ORDER_TOTAL = Math.max(0, Math.round(subtotal - discount + delivery + tax + tip));

    const discRow = document.getElementById('settleSummaryDiscountRow');
    if (discRow) {
        if (discount > 0) {
            discRow.classList.remove('d-none');
            document.getElementById('settleSummaryDiscountPercent').textContent = settleDiscountPercent;
            document.getElementById('settleSummaryDiscount').textContent = '-$' + discount.toLocaleString('es-CO');
            document.getElementById('settleDiscountAmountLabel').textContent = '-$' + discount.toLocaleString('es-CO');
        } else {
            discRow.classList.add('d-none');
            document.getElementById('settleDiscountAmountLabel').textContent = '$0';
        }
    }

    const tipRow = document.getElementById('settleSummaryTipRow');
    if (tipRow) {
        if (settleTipActive && tip > 0) {
            tipRow.classList.remove('d-none');
            document.getElementById('settleSummaryTip').textContent = '+$' + tip.toLocaleString('es-CO');
        } else {
            tipRow.classList.add('d-none');
        }
    }

    const taxRow = document.getElementById('settleSummaryTaxRow');
    if (taxRow) {
        if (settleTaxActive && tax > 0) {
            taxRow.classList.remove('d-none');
            document.getElementById('settleSummaryTax').textContent = '+$' + tax.toLocaleString('es-CO');
        } else {
            taxRow.classList.add('d-none');
        }
    }

    const totalEl = document.getElementById('settleModalTotal');
    if (totalEl) totalEl.textContent = '$' + ORDER_TOTAL.toLocaleString('es-CO');

    if (settlePaymentLines.length === 1) {
        settlePaymentLines[0].amount = ORDER_TOTAL;
        if (settlePaymentLines[0].method === 'cash') {
            settlePaymentLines[0].cash_received = ORDER_TOTAL;
        }
        renderSettlePaymentLines();
    } else {
        renderSettlePaymentLines();
    }
}

function renderSettlePaymentLines() {
    const container = document.getElementById('settlePaymentLinesContainer');
    if (!container) return;

    const covered = settlePaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
    const diff = ORDER_TOTAL - covered;

    container.innerHTML = settlePaymentLines.map((line, idx) => window.CalifitPayUI.buildPaymentCardHtml({
        line: line,
        idx: idx,
        lines: settlePaymentLines,
        targetTotal: ORDER_TOTAL,
        remaining: diff,
        canRemove: settlePaymentLines.length > 1,
        amountInputClass: 'settle-amount-input',
        cashInputClass: 'settle-cash-input',
        onMethodChange: 'updateSettleMethod',
        onAmountInput: 'updateSettleAmount',
        onCashInput: 'updateSettleCashReceived',
        onRemove: 'removeSettleLine',
        onAssignRemaining: 'assignRemainingToSettleLine',
        onExactCash: 'setSettleRowExactCash'
    })).join('');

    const addBtn = document.getElementById('btnSettleAddPayment');
    if (addBtn) addBtn.disabled = !window.CalifitPayUI.pickNextAvailableMethod(settlePaymentLines);
    recalculateSettleSummary();
}

function splitSettlePaymentHalf() {
    if (ORDER_TOTAL <= 0) return;
    const h1 = Math.round(ORDER_TOTAL / 2);
    const h2 = ORDER_TOTAL - h1;
    const m1 = settlePaymentLines[0]?.method || 'cash';
    const m2 = (settlePaymentLines[1]?.method && settlePaymentLines[1].method !== m1)
        ? settlePaymentLines[1].method
        : (window.CalifitPayUI.pickNextAvailableMethod([{ method: m1 }]) || 'transfer');
    settlePaymentLines = [
        { method: m1, amount: h1, cash_received: m1 === 'cash' ? h1 : null, reference: '', _baseCashTarget: h1 },
        { method: m2, amount: h2, cash_received: m2 === 'cash' ? h2 : null, reference: '', _baseCashTarget: h2 }
    ];
    renderSettlePaymentLines();
}

function setSettleRowExactCash(idx) {
    if (!settlePaymentLines[idx] || settlePaymentLines[idx].method !== 'cash') return;
    if (settlePaymentLines.length === 1) {
        settlePaymentLines[idx].amount = ORDER_TOTAL;
        settlePaymentLines[idx].cash_received = ORDER_TOTAL;
    } else {
        settlePaymentLines[idx].cash_received = parseFloat(settlePaymentLines[idx].amount) || 0;
    }
    renderSettlePaymentLines();
}

function addSettlePaymentLine() {
    if (window.CalifitPayUI.pushSmartLine(settlePaymentLines, ORDER_TOTAL)) {
        renderSettlePaymentLines();
    }
}

function removeSettleLine(idx) {
    settlePaymentLines.splice(idx, 1);
    if (settlePaymentLines.length === 1) {
        settlePaymentLines[0].amount = ORDER_TOTAL;
        settlePaymentLines[0]._baseCashTarget = ORDER_TOTAL;
        if (settlePaymentLines[0].method === 'cash') {
            settlePaymentLines[0].cash_received = ORDER_TOTAL;
        }
    }
    renderSettlePaymentLines();
}

function updateSettleMethod(idx, method) {
    window.CalifitPayUI.changeLineMethod(settlePaymentLines, idx, method);
    renderSettlePaymentLines();
}

function updateSettleAmount(idx, val) {
    window.CalifitPayUI.applyAmountChange(settlePaymentLines, idx, val, ORDER_TOTAL, '.settle-amount-input', '.settle-cash-input');
    recalculateSettleSummary();
}

function assignRemainingToSettleLine(idx) {
    window.CalifitPayUI.applyRemainingToLine(settlePaymentLines, idx, ORDER_TOTAL);
    renderSettlePaymentLines();
}

function updateSettleCashReceived(idx, val) {
    window.CalifitPayUI.applyCashDeliveredChange(settlePaymentLines, idx, val, ORDER_TOTAL, '.settle-amount-input');
    recalculateSettleSummary();
}

function updateSettleRef(idx, val) {
    settlePaymentLines[idx].reference = val;
}

function setSettleCashQuick(val) {
    if (window.CalifitPayUI.applyCashQuick(settlePaymentLines, val, ORDER_TOTAL, '.settle-amount-input')) {
        renderSettlePaymentLines();
    }
}

function recalculateSettleSummary() {
    const covered = settlePaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
    const diff = ORDER_TOTAL - covered;

    const covEl = document.getElementById('settleModalCovered');
    if (covEl) covEl.textContent = '$' + covered.toLocaleString('es-CO');

    const diffEl = document.getElementById('settleModalDiff');
    if (diffEl) {
        if (Math.abs(diff) < 0.01) {
            diffEl.innerHTML = '<span class="fw-bold text-success"><i class="bi bi-check-circle me-1"></i>$0 (Exacto)</span>';
        } else if (diff > 0) {
            diffEl.innerHTML = '<span class="fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i>Faltan $' + diff.toLocaleString('es-CO') + '</span>';
        } else {
            diffEl.innerHTML = '<span class="fw-bold text-primary"><i class="bi bi-info-circle me-1"></i>Excedente $' + Math.abs(diff).toLocaleString('es-CO') + '</span>';
        }
    }

    const cashLine = settlePaymentLines.find(p => p.method === 'cash');
    const changeBox = document.getElementById('settleChangeBox');
    const changeAmountEl = document.getElementById('settleChangeAmount');

    if (changeBox && changeAmountEl) {
        if (cashLine) {
            const received = parseFloat(cashLine.cash_received) || 0;
            const toPay = parseFloat(cashLine.amount) || 0;
            const missingSingle = settlePaymentLines.length === 1 && diff > 0.01 ? diff : 0;
            const change = missingSingle > 0 ? -missingSingle : (received - toPay);

            if (change >= 0) {
                changeAmountEl.innerHTML = `
                    <div class="small fw-bold text-muted mb-1 text-uppercase">Cambio / Vuelto al Cliente</div>
                    <h4 class="fw-black mb-0 text-success font-monospace">$${change.toLocaleString('es-CO')}</h4>
                `;
                changeBox.style.backgroundColor = '#ecfdf5';
                changeBox.style.borderColor = '#a7f3d0';
            } else {
                const extraBtn = window.CalifitPayUI && window.CalifitPayUI.buildInsufficientCashBtnHtml
                    ? window.CalifitPayUI.buildInsufficientCashBtnHtml(settlePaymentLines, Math.abs(change), 'addSettlePaymentLine()')
                    : '';
                changeAmountEl.innerHTML = `
                    <div class="small fw-bold text-danger mb-1 text-uppercase"><i class="bi bi-exclamation-triangle me-1"></i>Saldo Faltante</div>
                    <h4 class="fw-black mb-0 text-danger font-monospace">Faltan $${Math.abs(change).toLocaleString('es-CO')}</h4>
                    ${extraBtn}
                `;
                changeBox.style.backgroundColor = '#fef2f2';
                changeBox.style.borderColor = '#fca5a5';
            }
        } else {
            changeAmountEl.innerHTML = `
                <div class="small fw-bold text-muted mb-1 text-uppercase">Pago Electrónico</div>
                <h4 class="fw-black mb-0 text-secondary font-monospace">$0 <span class="fs-6 fw-normal">(Sin vuelto)</span></h4>
            `;
            changeBox.style.backgroundColor = '#f8fafc';
            changeBox.style.borderColor = '#e2e8f0';
        }
    }
}

function toggleSettleCreditMode(isCredit) {
    const creditFields = document.getElementById('settleCreditFields');
    const standardSection = document.getElementById('settleStandardPaymentsSection');
    const btnPrint = document.getElementById('btnSubmitSettlePrint');
    const btnClose = document.getElementById('btnSubmitSettleClose');

    if (isCredit) {
        creditFields.classList.remove('d-none');
        standardSection.classList.add('d-none');
        if (btnPrint) btnPrint.innerHTML = '<i class="bi bi-printer-fill fs-5"></i> <span class="fs-6">Crédito e Imprimir Factura</span>';
        if (btnClose) btnClose.innerHTML = '<i class="bi bi-wallet2 fs-5"></i> <span class="fs-6">Cerrar Crédito (Sin Factura)</span>';
        onSettleCreditCustomerChange();
    } else {
        creditFields.classList.add('d-none');
        standardSection.classList.remove('d-none');
        if (btnPrint) btnPrint.innerHTML = '<i class="bi bi-printer-fill fs-5"></i> <span class="fs-6">Imprimir Factura</span>';
        if (btnClose) btnClose.innerHTML = '<i class="bi bi-check2-circle fs-5"></i> <span class="fs-6">Cerrar Venta (Sin Factura)</span>';
        recalculateSettleSummary();
    }
}

function onSettleCreditCustomerChange() {
    const sel = document.getElementById('settleCreditCustomerSelect');
    const err = document.getElementById('settleCreditCustomerError');
    const phoneHint = document.getElementById('settleCreditPhoneHint');
    if (!sel) return;

    const selectedOpt = sel.options[sel.selectedIndex];
    const doc = selectedOpt ? (selectedOpt.dataset.doc || '').trim() : '';
    const phone = selectedOpt ? (selectedOpt.dataset.phone || '').trim() : '';
    const isValidCustomer = Boolean(sel.value) && doc !== '222222222222';

    if (err) {
        err.classList.toggle('d-none', isValidCustomer);
    }
    if (phoneHint) {
        phoneHint.classList.toggle('d-none', !isValidCustomer || phone !== '');
    }
}

async function submitSettle(shouldPrintSettle = true) {
    const isCredit = document.getElementById('settleCreditSwitch').checked;
    const custSel = document.getElementById('settleCustomerSelect');
    const custOpt = custSel ? custSel.options[custSel.selectedIndex] : null;

    const discountAmount = Math.round(ORDER_PENDING_SUBTOTAL * (settleDiscountPercent / 100));
    const baseAfterDiscount = Math.max(0, ORDER_PENDING_SUBTOTAL - discountAmount);
    const taxAmount = settleTaxActive ? Math.round(baseAfterDiscount * 0.08) : 0;
    const tipAmount = settleTipActive ? settleTipAmount : 0;

    const printFlag = Boolean(shouldPrintSettle);
    const custIdVal = custSel && custSel.value ? parseInt(custSel.value) : null;
    const settleTableSel = document.getElementById('settleTableSelect');
    const selectedTableId = settleTableSel && settleTableSel.value ? parseInt(settleTableSel.value) : null;
    let payload = {
        customer_id: custIdVal,
        customer_name: custOpt ? custOpt.dataset.name : (@json($order->customer_name) || 'Consumidor Final'),
        customer_document: custIdVal ? ((custOpt?.dataset.doc || '').trim() || null) : '222222222222',
        table_id: selectedTableId,
        delivery_fee: ORDER_DELIVERY_FEE,
        discount_percentage: settleDiscountPercent,
        discount: discountAmount,
        tip: tipAmount,
        tax_inc: taxAmount,
        print_receipt: printFlag,
        skip_print: !printFlag,
        items: ORDER_ITEMS_DATA
    };

    if (isCredit) {
        const sel = document.getElementById('settleCreditCustomerSelect');
        const selectedOpt = sel.options[sel.selectedIndex];
        const doc = selectedOpt ? (selectedOpt.dataset.doc || '').trim() : '';
        if (!sel.value || doc === '222222222222') {
            califitNotify('Debe seleccionar un cliente registrado distinto a Consumidor Final para otorgar crédito.', 'warning', 'Cliente Obligatorio');
            return;
        }

        payload.customer_id = parseInt(sel.value);
        payload.customer_name = selectedOpt.dataset.name;
        payload.customer_document = doc || null;
        payload.is_credit = true;
        payload.credit_due_date = document.getElementById('settleCreditDueDate').value;
        payload.payments = [];
    } else {
        const covered = settlePaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
        if (Math.abs(ORDER_TOTAL - covered) > 0.01) {
            califitNotify(`La suma de los pagos ($${covered.toLocaleString('es-CO')}) debe coincidir exactamente con el total de la comanda ($${ORDER_TOTAL.toLocaleString('es-CO')}).`, 'warning', 'Descuadre en Pagos');
            return;
        }

        const cashLine = settlePaymentLines.find(p => p.method === 'cash');
        if (cashLine && (parseFloat(cashLine.cash_received) || 0) < cashLine.amount) {
            califitNotify('El dinero recibido en efectivo no puede ser inferior al monto asignado en la línea de efectivo.', 'warning', 'Efectivo Insuficiente');
            return;
        }

        payload.is_credit = false;
        payload.payments = settlePaymentLines.map(p => window.CalifitPayUI.mapLineForBackend(p));
    }

    const btnPrint = document.getElementById('btnSubmitSettlePrint');
    const btnClose = document.getElementById('btnSubmitSettleClose');
    const activeBtn = printFlag ? btnPrint : btnClose;
    if (btnPrint) btnPrint.disabled = true;
    if (btnClose) btnClose.disabled = true;
    if (activeBtn) activeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';

    try {
        const res = await fetch("{{ route('restaurant.orders.settle', $order) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            if (printFlag) {
                window.open(`/prints/sales/${data.sale_id}/receipt`, '_blank', 'width=340,height=620');
            }
            window.location.href = "{{ route('restaurant.tables.index') }}";
        } else {
            califitNotify(data.message || 'Error al liquidar comanda', 'danger', 'Inventario o Validación');
        }
    } catch (err) {
        console.error(err);
        califitNotify('Ocurrió un error en el servidor al liquidar.', 'danger', 'Error de Conexión');
    } finally {
        if (btnPrint) {
            btnPrint.disabled = false;
            btnPrint.innerHTML = isCredit
                ? '<i class="bi bi-printer-fill fs-5"></i> <span class="fs-6">Crédito e Imprimir Factura</span>'
                : '<i class="bi bi-printer-fill fs-5"></i> <span class="fs-6">Imprimir Factura</span>';
        }
        if (btnClose) {
            btnClose.disabled = false;
            btnClose.innerHTML = isCredit
                ? '<i class="bi bi-wallet2 fs-5"></i> <span class="fs-6">Cerrar Crédito (Sin Factura)</span>'
                : '<i class="bi bi-check2-circle fs-5"></i> <span class="fs-6">Cerrar Venta (Sin Factura)</span>';
        }
    }
}

// ==========================================
// DIVISIÓN DE CUENTA POR PLATOS
// ==========================================
let splitDiscountPercent = 0;
let splitTipActive = false;
let splitTipAmount = 0;
let splitTaxActive = false;
let splitIsCredit = false;

let splitSubtotal = 0;
let splitDiscount = 0;
let splitTax = 0;
let splitTip = 0;
let splitFinalTotal = 0;

function openSplitBillModal() {
    splitDiscountPercent = 0;
    const discInp = document.getElementById('splitItemDiscountPercent');
    if (discInp) discInp.value = 0;
    splitTipActive = false;
    const tipSw = document.getElementById('splitItemTipSwitch');
    if (tipSw) tipSw.checked = false;
    const tipCont = document.getElementById('splitItemTipCustomContainer');
    if (tipCont) tipCont.classList.add('d-none');
    splitTaxActive = false;
    const taxSw = document.getElementById('splitItemTaxSwitch');
    if (taxSw) taxSw.checked = false;

    const splitCreditSw = document.getElementById('splitCreditSwitch');
    if (splitCreditSw) {
        splitCreditSw.checked = false;
    }
    toggleSplitCreditMode(false);
    calculateItemSplitTotal();

    const modal = new bootstrap.Modal(document.getElementById('splitBillModal'));
    modal.show();
}

function toggleItemRowCheckbox(event, rowKey) {
    if (event.target && event.target.closest('input.split-item-checkbox, label[for]')) {
        return;
    }
    const cb = document.getElementById('split_row_' + rowKey);
    if (cb && !cb.disabled) {
        cb.checked = !cb.checked;
        cb.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function handleSplitRowKeydown(event, rowKey) {
    if (event.key === ' ' || event.key === 'Enter') {
        if (event.target && event.target.tagName === 'INPUT') {
            return;
        }
        event.preventDefault();
        const cb = document.getElementById('split_row_' + rowKey);
        if (cb && !cb.disabled) {
            cb.checked = !cb.checked;
            cb.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
}

function syncSplitRowVisualStates() {
    document.querySelectorAll('.split-unit-row').forEach(row => {
        const key = row.dataset.splitRowKey;
        const cb = document.getElementById('split_row_' + key);
        const isChecked = Boolean(cb && cb.checked);
        row.classList.toggle('is-selected', isChecked);
        row.setAttribute('aria-checked', isChecked ? 'true' : 'false');
    });

    const allCbs = document.querySelectorAll('.split-item-checkbox:not(:disabled)');
    const btnAll = document.getElementById('btnToggleSelectAll');
    if (btnAll && allCbs.length > 0) {
        const anyUnchecked = Array.from(allCbs).some(cb => !cb.checked);
        btnAll.innerText = anyUnchecked ? 'Marcar todos' : 'Desmarcar todos';
    }
}

function toggleSplitCreditMode(isCredit) {
    splitIsCredit = Boolean(isCredit);
    const creditCard = document.getElementById('splitCreditCard');
    const creditFields = document.getElementById('splitCreditFields');
    const standardClientWrapper = document.getElementById('splitStandardClientWrapper');
    const standardPayments = document.getElementById('splitStandardPaymentsSection');

    if (creditCard) {
        creditCard.classList.toggle('is-credit-active', splitIsCredit);
    }

    if (splitIsCredit) {
        if (creditFields) creditFields.classList.remove('d-none');
        if (standardClientWrapper) standardClientWrapper.classList.add('d-none');
        if (standardPayments) standardPayments.classList.add('d-none');
        onSplitCreditCustomerChange();
    } else {
        if (creditFields) creditFields.classList.add('d-none');
        if (standardClientWrapper) standardClientWrapper.classList.remove('d-none');
        if (standardPayments) standardPayments.classList.remove('d-none');
    }

    updateSplitActionButtonState();
}

function isSplitCreditCustomerValid() {
    const sel = document.getElementById('splitCreditCustomerSelect');
    if (!sel || !sel.value) return false;
    const selectedOpt = sel.options[sel.selectedIndex];
    const doc = selectedOpt ? (selectedOpt.dataset.doc || '').trim() : '';
    return doc !== '222222222222';
}

function onSplitCreditCustomerChange() {
    const sel = document.getElementById('splitCreditCustomerSelect');
    const err = document.getElementById('splitCreditCustomerError');
    const phoneHint = document.getElementById('splitCreditPhoneHint');
    const isValidCustomer = isSplitCreditCustomerValid();

    if (err) {
        err.classList.toggle('d-none', !splitIsCredit || isValidCustomer);
    }

    if (phoneHint && sel) {
        const selectedOpt = sel.options[sel.selectedIndex];
        const phone = selectedOpt ? (selectedOpt.dataset.phone || '').trim() : '';
        phoneHint.classList.toggle('d-none', !splitIsCredit || !isValidCustomer || phone !== '');
    }

    updateSplitActionButtonState();
}

function updateSplitActionButtonState() {
    const btnPrint = document.getElementById('btnSubmitItemSplitPrint');
    const btnClose = document.getElementById('btnSubmitItemSplitClose');
    const selectedCount = document.querySelectorAll('.split-item-checkbox:checked').length;
    const isDisabled = splitIsCredit && (selectedCount === 0 || splitSubtotal <= 0 || !isSplitCreditCustomerValid());

    if (btnPrint) {
        btnPrint.innerHTML = splitIsCredit
            ? '<i class="bi bi-printer-fill me-1"></i> Crédito e Imprimir Factura'
            : '<i class="bi bi-printer-fill me-1"></i> Imprimir Factura';
        btnPrint.style.backgroundColor = splitIsCredit ? '#D97706' : '#10B981';
        btnPrint.style.borderColor = splitIsCredit ? '#D97706' : '#10B981';
        btnPrint.disabled = isDisabled;
    }
    if (btnClose) {
        btnClose.innerHTML = splitIsCredit
            ? '<i class="bi bi-wallet2 me-1"></i> Cerrar Crédito (Sin Factura)'
            : '<i class="bi bi-check2-circle me-1"></i> Cerrar Venta (Sin Factura)';
        btnClose.disabled = isDisabled;
    }
}

function getSelectedSplitSelectionPayload() {
    const checkboxes = document.querySelectorAll('.split-item-checkbox:checked');
    const grouped = {};

    checkboxes.forEach(cb => {
        const itemId = parseInt(cb.dataset.itemId);
        const qty = parseFloat(cb.dataset.quantity) || 1;
        let rowAdds = [];
        try {
            rowAdds = JSON.parse(cb.dataset.additions || '[]');
        } catch (e) {
            rowAdds = [];
        }

        if (!grouped[itemId]) {
            grouped[itemId] = {
                item_id: itemId,
                quantity: 0,
                additionsMap: {}
            };
        }

        grouped[itemId].quantity = Math.round((grouped[itemId].quantity + qty) * 1000) / 1000;

        if (Array.isArray(rowAdds)) {
            rowAdds.forEach(a => {
                const addId = parseInt(a.addition_id);
                const addQty = parseFloat(a.quantity) || 0;
                if (addId > 0 && addQty > 0) {
                    grouped[itemId].additionsMap[addId] = Math.round(((grouped[itemId].additionsMap[addId] || 0) + addQty) * 1000) / 1000;
                }
            });
        }
    });

    return Object.values(grouped).map(entry => ({
        item_id: entry.item_id,
        quantity: entry.quantity,
        additions: Object.entries(entry.additionsMap).map(([addId, qty]) => ({
            addition_id: parseInt(addId),
            quantity: qty
        }))
    }));
}

function toggleSelectAllUnpaidItems() {
    const checkboxes = document.querySelectorAll('.split-item-checkbox:not(:disabled)');
    if (!checkboxes.length) return;

    const anyUnchecked = Array.from(checkboxes).some(cb => !cb.checked);
    checkboxes.forEach(cb => cb.checked = anyUnchecked);

    const btn = document.getElementById('btnToggleSelectAll');
    if (btn) {
        btn.innerText = anyUnchecked ? 'Desmarcar todos' : 'Marcar todos';
    }
    calculateItemSplitTotal();
}

function changeSplitDiscount(delta) {
    let current = parseInt(document.getElementById('splitItemDiscountPercent').value) || 0;
    current = Math.max(0, Math.min(100, current + delta));
    document.getElementById('splitItemDiscountPercent').value = current;
    onSplitDiscountInput();
}

function onSplitDiscountInput() {
    const input = document.getElementById('splitItemDiscountPercent');
    splitDiscountPercent = Math.max(0, Math.min(100, parseFloat(input.value) || 0));
    input.value = splitDiscountPercent;
    calculateItemSplitTotal();
}

function toggleSplitTip(checked) {
    splitTipActive = checked;
    const container = document.getElementById('splitItemTipCustomContainer');
    if (checked) {
        if (container) container.classList.remove('d-none');
        splitTipAmount = Math.round(splitSubtotal * 0.10);
        const amtInput = document.getElementById('splitItemTipAmount');
        if (amtInput) amtInput.value = window.CalifitPayUI ? window.CalifitPayUI.fmtInput(splitTipAmount) : splitTipAmount;
    } else {
        if (container) container.classList.add('d-none');
        splitTipAmount = 0;
    }
    calculateItemSplitTotal();
}

function onSplitTipAmountChange() {
    const raw = document.getElementById('splitItemTipAmount').value;
    const val = window.parseCopNumber ? window.parseCopNumber(raw) : (parseFloat(raw) || 0);
    splitTipAmount = Math.max(0, val);
    calculateItemSplitTotal();
}

function toggleSplitTax(checked) {
    splitTaxActive = checked;
    calculateItemSplitTotal();
}

function calculateItemSplitTotal() {
    const checkboxes = document.querySelectorAll('.split-item-checkbox:checked');
    syncSplitRowVisualStates();
    let subtotal = 0;
    let baseSum = 0;
    let optsSum = 0;
    let addsSum = 0;
    checkboxes.forEach(cb => {
        subtotal += parseFloat(cb.dataset.subtotal) || 0;
        baseSum += parseFloat(cb.dataset.baseSub) || 0;
        optsSum += parseFloat(cb.dataset.optsSub) || 0;
        addsSum += parseFloat(cb.dataset.addsSub) || 0;
    });
    subtotal = Math.round(subtotal);
    baseSum = Math.round(baseSum);
    optsSum = Math.round(optsSum);
    addsSum = Math.round(addsSum);

    splitSubtotal = subtotal;

    const count = checkboxes.length;
    const countDisplay = document.getElementById('splitItemsCountDisplay');
    if (countDisplay) countDisplay.innerText = `${count} plato(s) seleccionados`;
    const countBadge = document.getElementById('splitSummaryCountBadge');
    if (countBadge) countBadge.innerText = count;

    const bdCard = document.getElementById('splitBreakdownCard');
    if (bdCard) {
        if (count > 0 && (optsSum > 0 || addsSum > 0)) {
            bdCard.classList.remove('d-none');
            const bdBase = document.getElementById('splitBreakdownBase');
            const bdOptsRow = document.getElementById('splitBreakdownOptsRow');
            const bdOpts = document.getElementById('splitBreakdownOpts');
            const bdAddsRow = document.getElementById('splitBreakdownAddsRow');
            const bdAdds = document.getElementById('splitBreakdownAdds');
            if (bdBase) bdBase.textContent = '$' + baseSum.toLocaleString('es-CO');
            if (bdOptsRow) bdOptsRow.classList.toggle('d-none', optsSum <= 0);
            if (bdOpts) bdOpts.textContent = '+$' + optsSum.toLocaleString('es-CO');
            if (bdAddsRow) bdAddsRow.classList.toggle('d-none', addsSum <= 0);
            if (bdAdds) bdAdds.textContent = '+$' + addsSum.toLocaleString('es-CO');
        } else {
            bdCard.classList.add('d-none');
        }
    }

    const subtotalEl = document.getElementById('splitSummarySubtotal');
    if (subtotalEl) subtotalEl.innerText = '$' + subtotal.toLocaleString('es-CO');

    splitDiscount = Math.round(subtotal * (splitDiscountPercent / 100));
    const discLbl = document.getElementById('splitDiscountAmountLabel');
    if (discLbl) discLbl.textContent = splitDiscount > 0 ? '-$' + splitDiscount.toLocaleString('es-CO') : '$0';
    const discRow = document.getElementById('splitSummaryDiscountRow');
    if (discRow) {
        if (splitDiscount > 0) {
            discRow.classList.remove('d-none');
            document.getElementById('splitSummaryDiscountPercent').textContent = splitDiscountPercent;
            document.getElementById('splitSummaryDiscount').textContent = '-$' + splitDiscount.toLocaleString('es-CO');
        } else {
            discRow.classList.add('d-none');
        }
    }

    if (splitTipActive && splitTipAmount === 0 && subtotal > 0) {
        splitTipAmount = Math.round(subtotal * 0.10);
        const amtInp = document.getElementById('splitItemTipAmount');
        if (amtInp) amtInp.value = window.CalifitPayUI ? window.CalifitPayUI.fmtInput(splitTipAmount) : splitTipAmount;
    }
    splitTip = splitTipActive ? Math.round(splitTipAmount) : 0;
    const tipRow = document.getElementById('splitSummaryTipRow');
    if (tipRow) {
        if (splitTipActive && splitTip > 0) {
            tipRow.classList.remove('d-none');
            document.getElementById('splitSummaryTip').textContent = '+$' + splitTip.toLocaleString('es-CO');
        } else {
            tipRow.classList.add('d-none');
        }
    }

    const baseAfterDiscount = Math.max(0, subtotal - splitDiscount);
    splitTax = splitTaxActive ? Math.round(baseAfterDiscount * 0.08) : 0;
    const taxRow = document.getElementById('splitSummaryTaxRow');
    if (taxRow) {
        if (splitTaxActive && splitTax > 0) {
            taxRow.classList.remove('d-none');
            document.getElementById('splitSummaryTax').textContent = '+$' + splitTax.toLocaleString('es-CO');
        } else {
            taxRow.classList.add('d-none');
        }
    }

    splitFinalTotal = Math.max(0, Math.round(subtotal - splitDiscount + splitTax + splitTip));
    const totalEl = document.getElementById('splitItemsSelectedTotal');
    if (totalEl) totalEl.innerText = '$' + splitFinalTotal.toLocaleString('es-CO');

    const alertEl = document.getElementById('splitNoItemsAlert');
    const shortcutsEl = document.getElementById('splitCashShortcuts');
    const container = document.getElementById('splitPaymentLinesContainer');

    if (subtotal <= 0) {
        if (alertEl) alertEl.classList.remove('d-none');
        if (shortcutsEl) shortcutsEl.classList.add('d-none');
        if (container) container.innerHTML = '';
        splitPaymentLines = [];
        recalculateSplitPaymentSummary();
        updateSplitActionButtonState();
        return;
    } else {
        if (alertEl) alertEl.classList.add('d-none');
        if (shortcutsEl) shortcutsEl.classList.remove('d-none');
    }

    if (splitPaymentLines.length === 0) {
        splitPaymentLines = [{
            method: 'cash',
            amount: splitFinalTotal,
            cash_received: splitFinalTotal,
            reference: ''
        }];
        renderSplitPaymentLines();
    } else if (splitPaymentLines.length === 1) {
        splitPaymentLines[0].amount = splitFinalTotal;
        if (splitPaymentLines[0].method === 'cash') {
            splitPaymentLines[0].cash_received = splitFinalTotal;
        }
        renderSplitPaymentLines();
    } else {
        renderSplitPaymentLines();
    }

    updateSplitActionButtonState();
}

function renderSplitPaymentLines() {
    const container = document.getElementById('splitPaymentLinesContainer');
    if (!container) return;

    const covered = splitPaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
    const diff = splitFinalTotal - covered;

    container.innerHTML = splitPaymentLines.map((line, idx) => window.CalifitPayUI.buildPaymentCardHtml({
        line: line,
        idx: idx,
        lines: splitPaymentLines,
        targetTotal: splitFinalTotal,
        remaining: diff,
        canRemove: splitPaymentLines.length > 1,
        amountInputClass: 'split-amount-input',
        cashInputClass: 'split-cash-input',
        onMethodChange: 'updateSplitMethod',
        onAmountInput: 'updateSplitAmount',
        onCashInput: 'updateSplitCashReceived',
        onRemove: 'removeSplitLine',
        onAssignRemaining: 'assignRemainingToSplitLine',
        onExactCash: 'setSplitRowExactCash'
    })).join('');

    const addBtn = document.getElementById('btnSplitAddPayment');
    if (addBtn) addBtn.disabled = !window.CalifitPayUI.pickNextAvailableMethod(splitPaymentLines);
    recalculateSplitPaymentSummary();
}

function splitPartialHalf() {
    if (splitFinalTotal <= 0) return;
    const h1 = Math.round(splitFinalTotal / 2);
    const h2 = splitFinalTotal - h1;
    const m1 = splitPaymentLines[0]?.method || 'cash';
    const m2 = (splitPaymentLines[1]?.method && splitPaymentLines[1].method !== m1)
        ? splitPaymentLines[1].method
        : (window.CalifitPayUI.pickNextAvailableMethod([{ method: m1 }]) || 'transfer');
    splitPaymentLines = [
        { method: m1, amount: h1, cash_received: m1 === 'cash' ? h1 : null, reference: '', _baseCashTarget: h1 },
        { method: m2, amount: h2, cash_received: m2 === 'cash' ? h2 : null, reference: '', _baseCashTarget: h2 }
    ];
    renderSplitPaymentLines();
}

function setSplitRowExactCash(idx) {
    if (!splitPaymentLines[idx] || splitPaymentLines[idx].method !== 'cash') return;
    if (splitPaymentLines.length === 1) {
        splitPaymentLines[idx].amount = splitFinalTotal;
        splitPaymentLines[idx].cash_received = splitFinalTotal;
    } else {
        splitPaymentLines[idx].cash_received = parseFloat(splitPaymentLines[idx].amount) || 0;
    }
    renderSplitPaymentLines();
}

function addSplitPaymentLine() {
    if (window.CalifitPayUI.pushSmartLine(splitPaymentLines, splitFinalTotal)) {
        renderSplitPaymentLines();
    }
}

function removeSplitLine(idx) {
    splitPaymentLines.splice(idx, 1);
    if (splitPaymentLines.length === 1) {
        splitPaymentLines[0].amount = splitFinalTotal;
        splitPaymentLines[0]._baseCashTarget = splitFinalTotal;
        if (splitPaymentLines[0].method === 'cash') {
            splitPaymentLines[0].cash_received = splitFinalTotal;
        }
    }
    renderSplitPaymentLines();
}

function updateSplitMethod(idx, method) {
    window.CalifitPayUI.changeLineMethod(splitPaymentLines, idx, method);
    renderSplitPaymentLines();
}

function updateSplitAmount(idx, val) {
    window.CalifitPayUI.applyAmountChange(splitPaymentLines, idx, val, splitFinalTotal, '.split-amount-input', '.split-cash-input');
    recalculateSplitPaymentSummary();
}

function assignRemainingToSplitLine(idx) {
    window.CalifitPayUI.applyRemainingToLine(splitPaymentLines, idx, splitFinalTotal);
    renderSplitPaymentLines();
}

function updateSplitCashReceived(idx, val) {
    window.CalifitPayUI.applyCashDeliveredChange(splitPaymentLines, idx, val, splitFinalTotal, '.split-amount-input');
    recalculateSplitPaymentSummary();
}

function updateSplitRef(idx, val) {
    splitPaymentLines[idx].reference = val;
}

function setSplitCashQuick(val) {
    if (window.CalifitPayUI.applyCashQuick(splitPaymentLines, val, splitFinalTotal, '.split-amount-input')) {
        renderSplitPaymentLines();
    }
}

function recalculateSplitPaymentSummary() {
    const covered = splitPaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
    const covText = document.getElementById('splitCoveredText');
    if (covText) {
        covText.textContent = '$' + covered.toLocaleString('es-CO');
    }
    const badge = document.getElementById('splitCoveredBadge');
    if (badge) {
        const diff = splitFinalTotal - covered;
        if (Math.abs(diff) < 0.01) {
            badge.className = 'badge bg-success-subtle text-success border border-success font-monospace px-2 py-1';
            badge.textContent = `Cubierto: $${covered.toLocaleString('es-CO')} (Exacto)`;
        } else if (diff > 0) {
            badge.className = 'badge bg-danger-subtle text-danger border border-danger font-monospace px-2 py-1';
            badge.textContent = `Faltan: $${diff.toLocaleString('es-CO')}`;
        } else {
            badge.className = 'badge bg-primary-subtle text-primary border border-primary font-monospace px-2 py-1';
            badge.textContent = `Excedente: $${Math.abs(diff).toLocaleString('es-CO')}`;
        }
    }

    const cashLine = splitPaymentLines.find(p => p.method === 'cash');
    const changeBox = document.getElementById('splitChangeBox');
    const changeDisplay = document.getElementById('splitChangeDisplay');

    if (!changeBox || !changeDisplay) return;

    let splitActionWrap = document.getElementById('splitInsufficientCashWrap');
    if (!splitActionWrap) {
        splitActionWrap = document.createElement('div');
        splitActionWrap.id = 'splitInsufficientCashWrap';
        changeBox.appendChild(splitActionWrap);
    }

    if (cashLine) {
        const received = parseFloat(cashLine.cash_received) || 0;
        const toPay = parseFloat(cashLine.amount) || 0;
        const splitDiff = splitFinalTotal - covered;
        const missingSingle = splitPaymentLines.length === 1 && splitDiff > 0.01 ? splitDiff : 0;
        const change = missingSingle > 0 ? -missingSingle : (received - toPay);

        if (change >= 0) {
            changeDisplay.textContent = '$' + change.toLocaleString('es-CO');
            changeDisplay.className = 'fw-black mb-0 text-success font-monospace';
            changeBox.style.backgroundColor = '#ecfdf5';
            changeBox.style.borderColor = '#a7f3d0';
            splitActionWrap.innerHTML = '';
        } else {
            changeDisplay.textContent = 'Faltan $' + Math.abs(change).toLocaleString('es-CO');
            changeDisplay.className = 'fw-black mb-0 text-danger font-monospace';
            changeBox.style.backgroundColor = '#fef2f2';
            changeBox.style.borderColor = '#fca5a5';
            splitActionWrap.innerHTML = window.CalifitPayUI && window.CalifitPayUI.buildInsufficientCashBtnHtml
                ? window.CalifitPayUI.buildInsufficientCashBtnHtml(splitPaymentLines, Math.abs(change), 'addSplitPaymentLine()')
                : '';
        }
    } else {
        changeDisplay.textContent = '$0 (Sin vuelto)';
        changeDisplay.className = 'fw-black mb-0 text-secondary font-monospace';
        changeBox.style.backgroundColor = '#f8fafc';
        changeBox.style.borderColor = '#e2e8f0';
        splitActionWrap.innerHTML = '';
    }
}

async function handlePreBillSubmit(e, form) {
    e.preventDefault();
    const btn = form.querySelector('button');
    if (btn) btn.disabled = true;
    try {
        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
            }
        });
        const data = await res.json();
        if (data.success) {
            califitNotify(data.message || 'Pre-cuenta enviada a la impresora térmica', 'success', 'Impresión ESC/POS');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            califitNotify(data.message || 'Error al emitir pre-cuenta', 'danger', 'Error');
            if (btn) btn.disabled = false;
        }
    } catch (err) {
        califitNotify('Pre-cuenta enviada a impresión', 'success', 'Impresión ESC/POS');
        setTimeout(() => window.location.reload(), 1000);
    }
}

async function printPartialPreBill() {
    const selectionPayload = getSelectedSplitSelectionPayload();
    if (!selectionPayload.length) {
        califitNotify('Debe seleccionar al menos un plato pendiente para imprimir la pre-cuenta individual.', 'warning', 'Platos Requeridos');
        return;
    }

    const encodedSelection = encodeURIComponent(JSON.stringify(selectionPayload));
    const url = "{{ route('restaurant.orders.pre-bill-partial', $order) }}?selection=" + encodedSelection;

    try {
        const res = await fetch("{{ route('restaurant.orders.pre-bill-partial', $order) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
            },
            body: JSON.stringify({ selection: selectionPayload, enqueue: 1 })
        });
        const data = await res.json();
        if (data.success) {
            califitNotify(data.message || 'Pre-cuenta parcial enviada a la impresora', 'success', 'Impresión ESC/POS');
        } else {
            window.open(url, '_blank', 'width=340,height=620');
        }
    } catch (err) {
        window.open(url, '_blank', 'width=340,height=620');
    }
}

async function submitItemSplit(shouldPrintSplit = true) {
    const selectionPayload = getSelectedSplitSelectionPayload();
    if (!selectionPayload.length || splitSubtotal <= 0) {
        califitNotify('Debe seleccionar al menos un plato pendiente en el Paso 1 para liquidar.', 'warning', 'Platos Requeridos');
        return;
    }

    const printFlag = Boolean(shouldPrintSplit);

    const payload = {
        split_type: 'items',
        items: selectionPayload,
        discount_percentage: splitDiscountPercent,
        discount: splitDiscount,
        tip: splitTip,
        tax_inc: splitTax,
        notes: document.getElementById('splitItemNotes').value || null,
        print_receipt: printFlag,
        skip_print: !printFlag,
        is_credit: splitIsCredit
    };

    if (splitIsCredit) {
        const creditSel = document.getElementById('splitCreditCustomerSelect');
        const selectedOpt = creditSel ? creditSel.options[creditSel.selectedIndex] : null;
        const doc = selectedOpt ? (selectedOpt.dataset.doc || '').trim() : '';

        if (!creditSel || !creditSel.value || doc === '222222222222') {
            califitNotify('Debe seleccionar un cliente registrado distinto a Consumidor Final para otorgar crédito.', 'warning', 'Cliente Obligatorio');
            return;
        }

        payload.customer_id = parseInt(creditSel.value);
        payload.customer_name = selectedOpt.dataset.name;
        payload.customer_document = doc || null;
        payload.credit_due_date = document.getElementById('splitCreditDueDate')?.value || null;
        payload.payments = [];
    } else {
        const covered = splitPaymentLines.reduce((acc, p) => acc + (parseFloat(p.amount) || 0), 0);
        if (Math.abs(splitFinalTotal - covered) > 0.01) {
            califitNotify(`La suma de los métodos de pago ($${covered.toLocaleString('es-CO')}) debe coincidir exactamente con el Total a Liquidar ($${splitFinalTotal.toLocaleString('es-CO')}).`, 'warning', 'Descuadre en Pagos');
            return;
        }

        const cashLine = splitPaymentLines.find(p => p.method === 'cash');
        if (cashLine && (parseFloat(cashLine.cash_received) || 0) < cashLine.amount) {
            califitNotify('El efectivo entregado no puede ser menor al monto asignado en la línea de efectivo.', 'warning', 'Efectivo Insuficiente');
            return;
        }

        const custSel = document.getElementById('splitItemCustomerSelect');
        const custOpt = custSel ? custSel.options[custSel.selectedIndex] : null;
        const custIdVal = custSel && custSel.value ? parseInt(custSel.value) : null;

        payload.customer_id = custIdVal;
        payload.customer_name = custOpt ? custOpt.dataset.name : 'Consumidor Final';
        payload.customer_document = custIdVal ? ((custOpt?.dataset.doc || '').trim() || null) : '222222222222';
        payload.payments = splitPaymentLines.map(p => window.CalifitPayUI.mapLineForBackend(p));
    }

    const btnPrint = document.getElementById('btnSubmitItemSplitPrint');
    const btnClose = document.getElementById('btnSubmitItemSplitClose');
    const activeBtn = printFlag ? btnPrint : btnClose;
    if (btnPrint) btnPrint.disabled = true;
    if (btnClose) btnClose.disabled = true;
    if (activeBtn) {
        activeBtn.innerHTML = splitIsCredit
            ? '<span class="spinner-border spinner-border-sm me-1"></span> Registrando crédito...'
            : '<span class="spinner-border spinner-border-sm me-1"></span> Cobrando platos...';
    }

    try {
        const res = await fetch("{{ route('restaurant.orders.split-settle', $order) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            if (printFlag) {
                window.open(`/prints/sales/${data.sale_id}/receipt`, '_blank', 'width=340,height=620');
            }
            if (data.is_order_closed) {
                califitNotify(
                    data.message || 'Todos los platos han sido liquidados. La mesa ha sido liberada exitosamente.',
                    'success',
                    'Comanda Finalizada'
                );
                setTimeout(() => window.location.href = "{{ route('restaurant.tables.index') }}", 1200);
            } else {
                califitNotify(
                    data.message || 'Liquidación parcial registrada exitosamente.',
                    'success',
                    splitIsCredit ? 'Crédito Registrado' : 'Pago Registrado'
                );
                setTimeout(() => location.reload(), 900);
            }
        } else {
            califitNotify(data.message || 'Error al liquidar platos', 'danger', 'Inventario o Validación');
            updateSplitActionButtonState();
        }
    } catch (err) {
        console.error(err);
        califitNotify('Ocurrió un error al liquidar los platos.', 'danger', 'Error de Servidor');
        updateSplitActionButtonState();
    }
}

// Abrir modal de cobro automáticamente si se ingresa con ancla #cobro
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.hash === '#cobro') {
        openSettlementModal();
    }

    const settleModalEl = document.getElementById('settlementModal');
    if (settleModalEl) {
        settleModalEl.addEventListener('show.bs.modal', () => {
            const creditSw = document.getElementById('settleCreditSwitch');
            if (creditSw) {
                creditSw.checked = false;
                toggleSettleCreditMode(false);
            }
        });
        settleModalEl.addEventListener('hidden.bs.modal', () => {
            const creditSw = document.getElementById('settleCreditSwitch');
            if (creditSw) {
                creditSw.checked = false;
                toggleSettleCreditMode(false);
            }
        });
    }

    const splitModalEl = document.getElementById('splitBillModal');
    if (splitModalEl) {
        splitModalEl.addEventListener('hidden.bs.modal', () => {
            const splitCreditSw = document.getElementById('splitCreditSwitch');
            if (splitCreditSw) {
                splitCreditSw.checked = false;
                toggleSplitCreditMode(false);
            }
        });
    }
});

function filterCustomerSelectBox(query, selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    const q = (query || '').toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    let firstMatched = -1;
    for (let i = 0; i < select.options.length; i++) {
        const opt = select.options[i];
        const text = (opt.text || '').toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
        const doc = (opt.dataset.doc || '').toLowerCase();
        const phone = (opt.dataset.phone || '').toLowerCase();
        const matches = text.includes(q) || doc.includes(q) || phone.includes(q);
        opt.style.display = matches ? '' : 'none';
        if (matches && firstMatched === -1 && q !== '') {
            firstMatched = i;
        }
    }
    if (firstMatched !== -1) {
        select.selectedIndex = firstMatched;
        select.dispatchEvent(new Event('change'));
    }
}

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
</script>
@endsection
