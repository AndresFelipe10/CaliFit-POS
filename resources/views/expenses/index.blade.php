@extends('layouts.app')

@section('title', 'Gastos y Facturas de Compra | SaborCaliFit')

@section('content')
<div class="container-fluid px-2 px-md-3 py-3">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="califit-page-title">
                <i class="bi bi-receipt-cutoff text-success"></i> Gastos Operativos y Facturas
            </h1>
            <p class="califit-page-subtitle">Control de egresos, facturas de compras y cuentas por pagar (SaborCaliFit Bochalema).</p>
        </div>
        <div class="califit-header-actions">
            <button type="button" class="btn btn-califit btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createExpenseModal">
                <i class="bi bi-plus-circle"></i> Registrar Gasto / Factura
            </button>
        </div>
    </div>

    {{-- Alert de resumen y conciliación de facturas --}}
    <div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 rounded-4 small text-dark">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-receipt-cutoff text-success fs-5"></i>
            <span><strong>Resumen de Facturas:</strong> Puedes consultar qué productos entraron al inventario en cada compra y <strong>editar o eliminar</strong> facturas erróneas (si los insumos no han sido vendidos, el stock se ajusta automáticamente).</span>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <a href="{{ route('expenses.index', request()->except(['type', 'page'])) }}"
               class="btn btn-sm rounded-pill {{ !request('type') ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}">
                Todas las Facturas
            </a>
            <a href="{{ route('expenses.index', array_merge(request()->except('page'), ['type' => 'inventory'])) }}"
               class="btn btn-sm rounded-pill {{ request('type') === 'inventory' ? 'btn-success fw-bold' : 'btn-outline-success' }}">
                <i class="bi bi-box-seam me-1"></i>Facturas de Inventario
            </a>
            <a href="{{ route('expenses.index', array_merge(request()->except('page'), ['type' => 'business'])) }}"
               class="btn btn-sm rounded-pill {{ request('type') === 'business' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">
                <i class="bi bi-building me-1"></i>Solo Gastos del Negocio
            </a>
        </div>
    </div>

    {{-- Tarjetas de Resumen Consolidado --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-primary">
                <span class="califit-kpi-label d-block">Facturas del Mes</span>
                <div class="califit-kpi-value text-dark">${{ number_format($totalMonthExpenses, 0, ',', '.') }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">
                    Inv: {{ $monthInventoryCount ?? 0 }} (${{ number_format($monthInventoryAmount ?? 0, 0, ',', '.') }})
                </small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-success">
                <span class="califit-kpi-label d-block">Total Pagado en Mes</span>
                <div class="califit-kpi-value text-success">${{ number_format($totalMonthPaid, 0, ',', '.') }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Egresos liquidados</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-warning">
                <span class="califit-kpi-label d-block">Pendiente por Pagar</span>
                <div class="califit-kpi-value text-warning-emphasis">${{ number_format($totalPending, 0, ',', '.') }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Cuentas por pagar</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm califit-kpi-card border-start border-4 border-danger">
                <span class="califit-kpi-label d-block">Facturas Vencidas</span>
                <div class="califit-kpi-value text-danger">${{ number_format($overdueAmount, 0, ',', '.') }}</div>
                <small class="text-danger fw-semibold" style="font-size: 0.74rem;">{{ $overdueCount }} factura(s) en mora</small>
            </div>
        </div>
    </div>

    {{-- Filtros de Búsqueda --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Buscar</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Factura, descripción..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Tipo</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">-- Todos --</option>
                        <option value="inventory" {{ request('type') === 'inventory' ? 'selected' : '' }}>Compra de Inventario</option>
                        <option value="business" {{ request('type') === 'business' ? 'selected' : '' }}>Gasto del Negocio</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Categoría</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">-- Todas --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->value }}" {{ request('category') === $cat->value ? 'selected' : '' }}>
                                {{ $cat->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Estado</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- Todos --</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Pagada</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pendiente</option>
                        <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Vencida</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Proveedor</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">-- Todos --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ (string)request('supplier_id') === (string)$sup->id ? 'selected' : '' }}>
                                {{ $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-1 d-flex gap-1">
                    <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                    <button type="submit" class="btn btn-califit btn-sm w-100 fw-bold" title="Filtrar">
                        <i class="bi bi-funnel"></i>
                    </button>
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpiar">
                        <i class="bi bi-x-circle"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    @include('components.bulk-select-bar', [
        'action' => route('expenses.bulk-destroy'),
        'method' => 'POST',
        'scopeId' => 'bulkExpenses',
        'entityName' => 'gasto(s)',
        'actionLabel' => 'Eliminar seleccionados',
        'confirmTitle' => 'Eliminar gastos seleccionados',
    ])

    {{-- Tabla de Gastos --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3" style="width: 38px;">
                            <input type="checkbox" class="form-check-input bulk-master-checkbox" data-bulk-scope="bulkExpenses" title="Seleccionar visibles">
                        </th>
                        <th style="width: 110px;">Emisión</th>
                        <th style="width: 130px;">Factura #</th>
                        <th>Proveedor / Descripción</th>
                        <th style="width: 140px;">Categoría</th>
                        <th class="text-end" style="width: 130px;">Monto</th>
                        <th style="width: 110px;">Vencimiento</th>
                        <th class="text-center" style="width: 120px;">Estado</th>
                        <th class="text-center" style="width: 90px;">Adjunto</th>
                        <th class="text-end pe-3" style="width: 165px;">Acciones</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($expenses as $expense)
                        @php
                            $isOverdue = $expense->is_overdue;
                            $statusBadge = match($expense->status) {
                                'paid' => 'bg-success text-white',
                                'pending' => $isOverdue ? 'bg-danger text-white' : 'bg-warning text-dark',
                                default => 'bg-secondary text-white',
                            };
                            $statusLabel = match($expense->status) {
                                'paid' => 'Pagada',
                                'pending' => $isOverdue ? 'Vencida' : 'Pendiente',
                                default => $expense->status,
                            };
                            $entradaMovements = $expense->inventoryMovements
                                ->where('type', \App\Models\InventoryMovement::TYPE_ENTRADA_COMPRA)
                                ->values();
                            $inventoryItemsPayload = $entradaMovements->map(function ($mov) {
                                $prod = $mov->product;
                                return [
                                    'product_name' => $prod?->nombre ?: ('Producto #' . $mov->product_id),
                                    'sku' => $prod?->sku ?: '-',
                                    'quantity' => rtrim(rtrim(number_format((float) $mov->quantity, 3, '.', ''), '0'), '.'),
                                    'unit' => $prod?->unidad ?: ($prod?->unidad_base ?: 'UND'),
                                    'reason' => $mov->reason ?: '',
                                ];
                            })->values()->all();
                            $isInventoryInvoice = count($inventoryItemsPayload) > 0;
                            $detailPayload = [
                                'id' => $expense->id,
                                'invoice_number' => $expense->invoice_number ?: 'S/N',
                                'supplier' => $expense->supplier?->name ?: 'Gasto General / Interno',
                                'category' => $expense->category_label,
                                'amount' => '$' . number_format($expense->amount, 0, ',', '.'),
                                'issue_date' => $expense->issue_date->format('d/m/Y'),
                                'due_date' => $expense->due_date ? $expense->due_date->format('d/m/Y') : 'No aplica',
                                'status' => $expense->status,
                                'status_label' => $statusLabel,
                                'status_badge' => $statusBadge,
                                'is_overdue' => $isOverdue,
                                'paid_at' => $expense->paid_at ? $expense->paid_at->format('d/m/Y') : null,
                                'payment_method' => match($expense->payment_method) {
                                    'cash' => 'Efectivo',
                                    'transfer' => 'Transferencia / Nequi',
                                    'card' => 'Tarjeta / Datáfono',
                                    'other' => 'Otro',
                                    default => $expense->payment_method ?: 'No especificado',
                                },
                                'description' => $expense->description ?: 'Sin descripción u observaciones adicionales.',
                                'creator' => $expense->creator?->name ?: 'Sistema',
                                'created_at' => $expense->created_at->format('d/m/Y H:i'),
                                'has_attachment' => !empty($expense->attachment_path),
                                'attachment_url' => $expense->attachment_path ? route('expenses.attachment', $expense) : null,
                                'edit_url' => route('expenses.edit', $expense),
                                'show_url' => route('expenses.show', $expense),
                                'inventory_items' => $inventoryItemsPayload,
                            ];
                            $deleteConfirmMsg = $isInventoryInvoice
                                ? '¿Seguro que deseas eliminar la factura ' . ($expense->invoice_number ?: 'S/N') . ' por $' . number_format($expense->amount, 0, ',', '.') . '? Se revertirá el inventario ingresado (' . count($inventoryItemsPayload) . ' producto(s)) siempre que aún haya stock disponible.'
                                : '¿Seguro que deseas eliminar el gasto ' . ($expense->invoice_number ? 'con factura ' . $expense->invoice_number : '') . ' por valor de $' . number_format($expense->amount, 0, ',', '.') . '? Esta acción no se puede deshacer.';
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <input type="checkbox" class="form-check-input bulk-row-checkbox" data-bulk-scope="bulkExpenses" value="{{ $expense->id }}" data-bulk-label="{{ $expense->invoice_number ?: 'S/N' }} - ${{ number_format($expense->amount, 0, ',', '.') }}">
                            </td>
                            <td class="text-muted">
                                {{ $expense->issue_date->format('d/m/Y') }}
                            </td>
                            <td class="font-monospace fw-semibold text-dark">
                                {{ $expense->invoice_number ?: 'S/N' }}
                            </td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="fw-bold text-dark">{{ $expense->supplier?->name ?: 'Gasto General' }}</span>
                                    @if($isInventoryInvoice)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.7rem;">
                                            <i class="bi bi-box-seam me-1"></i>Inv: {{ count($inventoryItemsPayload) }} prod.
                                        </span>
                                    @endif
                                </div>
                                @if($isInventoryInvoice)
                                    <small class="text-success-emphasis d-block text-truncate" style="max-width: 280px;">
                                        {{ collect($inventoryItemsPayload)->map(fn($it) => $it['product_name'] . ' (' . $it['quantity'] . ' ' . $it['unit'] . ')')->implode(' · ') }}
                                    </small>
                                @elseif($expense->description)
                                    <small class="text-muted d-block text-truncate" style="max-width: 250px;">{{ $expense->description }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $expense->category_label }}
                                </span>
                            </td>
                            <td class="text-end font-monospace fw-bold text-dark">
                                ${{ number_format($expense->amount, 0, ',', '.') }}
                            </td>
                            <td class="text-muted">
                                {{ $expense->due_date ? $expense->due_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $statusBadge }} px-2 py-1 rounded-pill fw-semibold">
                                    @if($isOverdue)<i class="bi bi-exclamation-triangle-fill me-1"></i>@endif
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($expense->attachment_path)
                                    <a href="{{ route('expenses.attachment', $expense) }}" target="_blank" class="btn btn-outline-secondary btn-sm p-1" title="Ver comprobante privado">
                                        <i class="bi bi-paperclip fs-6"></i>
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary p-1 btn-view-expense" title="Ver resumen de factura"
                                            data-expense="{{ json_encode($detailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                                            onclick="openExpenseDetailsModalFromButton(this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-secondary p-1" title="Editar factura o productos">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if($expense->status === 'pending')
                                        <button type="button" class="btn btn-sm btn-outline-success p-1" title="Marcar como pagada"
                                                onclick="openPayModal({{ $expense->id }}, '{{ $expense->invoice_number }}', {{ $expense->amount }})">
                                            <i class="bi bi-check2-circle"></i>
                                        </button>
                                    @endif
                                    <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="d-inline"
                                          data-confirm="{{ $deleteConfirmMsg }}"
                                          data-confirm-title="¿Eliminar Factura / Gasto?"
                                          data-confirm-btn="Sí, Eliminar">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger p-1" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt-cutoff fs-2 d-block mb-2 text-secondary"></i>
                                No se encontraron gastos ni facturas registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Registrar Gasto / Factura --}}
<div class="modal fade" id="createExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-success"></i>Registrar Gasto / Factura</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                @if($errors->any())
                    <div class="alert alert-danger border-0 rounded-3 small mb-3 py-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Revisa los siguientes campos:</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Categoría de Gasto <span class="text-danger">*</span></label>
                        <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">-- Seleccionar categoría --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->value }}" {{ old('category') === $cat->value ? 'selected' : '' }}>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Proveedor (Opcional)</label>
                        <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="">-- Sin proveedor / Gasto interno --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ (string)old('supplier_id') === (string)$sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Monto ($ COP) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" name="amount" class="form-control cop-currency-input @error('amount') is-invalid @enderror" placeholder="0" value="{{ old('amount') }}" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Número de Factura / Remisión</label>
                        <input type="text" name="invoice_number" class="form-control @error('invoice_number') is-invalid @enderror" placeholder="FAC-1234" value="{{ old('invoice_number') }}">
                        <div id="modalDupInvoiceWarning" class="small text-danger fw-bold mt-1 d-none"></div>
                        @error('invoice_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fecha de Emisión <span class="text-danger">*</span></label>
                        <input type="date" name="issue_date" class="form-control @error('issue_date') is-invalid @enderror" value="{{ old('issue_date', date('Y-m-d')) }}" required>
                        @error('issue_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fecha de Vencimiento</label>
                        <input type="date" name="due_date" class="form-control @error('due_date') is-invalid @enderror" value="{{ old('due_date') }}">
                        @error('due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Descripción o Concepto</label>
                        <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="Ej: Compra de pollo, pago energía eléctrica Arbolatta Mall..." value="{{ old('description') }}">
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @include('expenses.partials.invoice-inventory-builder', [
                        'prefix' => 'modalExp',
                        'inventoryProducts' => $inventoryProducts ?? collect(),
                        'existingSupplierInvoices' => $existingSupplierInvoices ?? [],
                        'amountSelector' => '#createExpenseModal input[name="amount"]',
                        'categorySelector' => '#createExpenseModal select[name="category"]',
                        'supplierSelector' => '#createExpenseModal select[name="supplier_id"]',
                        'invoiceSelector' => '#createExpenseModal input[name="invoice_number"]',
                        'dupWarningId' => 'modalDupInvoiceWarning',
                    ])
                    <div class="col-12">
                        <label class="form-label small fw-semibold d-block mb-2">Estado de Pago <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="expense-status-card p-3 rounded-3 border bg-warning-subtle border-warning shadow-sm"
                                     id="statusCardPending"
                                     onclick="selectExpenseStatus('pending')"
                                     style="cursor: pointer; transition: all 0.2s; border-width: 2px !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i>Por Pagar</span>
                                        <i class="bi bi-check-circle-fill text-warning fs-5 check-icon" id="checkIconPending"></i>
                                    </div>
                                    <div class="fw-bold text-dark">Pendiente por Pagar</div>
                                    <div class="small text-muted" style="font-size: 0.78rem;">Cuenta por pagar con fecha de vencimiento (se liquida posteriormente)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="expense-status-card p-3 rounded-3 border bg-white border-light-subtle"
                                     id="statusCardPaid"
                                     onclick="selectExpenseStatus('paid')"
                                     style="cursor: pointer; transition: all 0.2s; border-width: 2px !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="badge bg-success px-2 py-1"><i class="bi bi-check2-all me-1"></i>Liquidado</span>
                                        <i class="bi bi-circle text-muted fs-5 check-icon" id="checkIconPaid"></i>
                                    </div>
                                    <div class="fw-bold text-dark">Pagado Inmediatamente</div>
                                    <div class="small text-muted" style="font-size: 0.78rem;">Desembolso de contado inmediato (se registra método de pago)</div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="status" id="expenseStatusInput" value="{{ old('status', 'pending') }}" required>
                    </div>
                    <div class="col-md-6 payment-fields" style="display: none;">
                        <label class="form-label small fw-semibold">Fecha de Pago <span class="text-danger">*</span></label>
                        <input type="date" name="paid_at" class="form-control @error('paid_at') is-invalid @enderror" value="{{ old('paid_at', date('Y-m-d')) }}">
                        @error('paid_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 payment-fields" style="display: none;">
                        <label class="form-label small fw-semibold">Método de Pago <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                            <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Efectivo</option>
                            <option value="transfer" {{ old('payment_method') === 'transfer' ? 'selected' : '' }}>Transferencia / Nequi / Daviplata</option>
                            <option value="card" {{ old('payment_method') === 'card' ? 'selected' : '' }}>Tarjeta / Datáfono</option>
                            <option value="other" {{ old('payment_method') === 'other' ? 'selected' : '' }}>Otro</option>
                        </select>
                        @error('payment_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Comprobante / Factura Digital (PDF, JPG, PNG)</label>
                        <input type="file" name="attachment" class="form-control @error('attachment') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Se almacenará en disco privado con cifrado/hashing seguro. Máx 3 MB.</small>
                        @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-califit btn-sm fw-bold px-4">Guardar Gasto</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Marcar como Pagada --}}
<div class="modal fade" id="payExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="payExpenseForm" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-check2-circle me-2"></i>Registrar Pago de Factura</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <p class="mb-2">Factura: <strong id="payInvoiceDisplay">-</strong></p>
                <p class="mb-3">Monto a liquidar: <strong id="payAmountDisplay" class="text-success fs-5">-</strong></p>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Fecha de Pago <span class="text-danger">*</span></label>
                    <input type="date" name="paid_at" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Método de Pago <span class="text-danger">*</span></label>
                    <select name="payment_method" class="form-select" required>
                        <option value="cash">Efectivo</option>
                        <option value="transfer">Transferencia / Nequi / Daviplata</option>
                        <option value="card">Tarjeta / Datáfono</option>
                        <option value="other">Otro</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-bold px-4">Confirmar Pago</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ver Detalles de Gasto / Factura --}}
<div class="modal fade" id="expenseDetailsModal" tabindex="-1" aria-labelledby="expenseDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-success bg-opacity-25 p-2 text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-receipt fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-white mb-0" id="expenseDetailsModalLabel">Detalle de Factura / Gasto</h6>
                        <small class="text-white-50" id="detailInvoiceSubtitle">FAC-1234</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center py-2 px-3 bg-light rounded-3 mb-3 border">
                    <span class="small text-muted text-uppercase fw-semibold d-block mb-1">Monto Registrado</span>
                    <h3 class="fw-black text-dark mb-1" id="detailAmount">$0</h3>
                    <div id="detailStatusBadgeContainer">
                        <span class="badge bg-success px-3 py-1 rounded-pill fw-semibold" id="detailStatusBadge">Pagada</span>
                    </div>
                </div>

                <div class="row g-3 small">
                    <div class="col-6">
                        <span class="text-muted d-block">Proveedor / Beneficiario:</span>
                        <strong class="text-dark fs-6" id="detailSupplier">-</strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Categoría de Gasto:</span>
                        <span class="badge bg-light text-dark border px-2 py-1" id="detailCategory">-</span>
                    </div>

                    <div class="col-6">
                        <span class="text-muted d-block">Fecha de Emisión:</span>
                        <strong class="text-dark" id="detailIssueDate">-</strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Fecha de Vencimiento:</span>
                        <span class="text-dark" id="detailDueDate">-</span>
                    </div>

                    <div class="col-6" id="detailPaidAtCol">
                        <span class="text-muted d-block">Fecha de Pago:</span>
                        <span class="text-success fw-bold" id="detailPaidAt">-</span>
                    </div>
                    <div class="col-6" id="detailPaymentMethodCol">
                        <span class="text-muted d-block">Método de Pago:</span>
                        <span class="text-dark fw-semibold" id="detailPaymentMethod">-</span>
                    </div>

                    <div class="col-12 d-none" id="detailInventoryCol">
                        <span class="text-muted d-block mb-1 fw-semibold">
                            <i class="bi bi-box-seam text-success me-1"></i>Productos Ingresados al Inventario:
                        </span>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-striped mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Producto / Insumo</th>
                                        <th class="text-end">Cantidad</th>
                                        <th>Detalle</th>
                                    </tr>
                                </thead>
                                <tbody id="detailInventoryBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-12">
                        <span class="text-muted d-block mb-1">Descripción / Concepto:</span>
                        <div class="p-2 bg-light rounded border text-secondary" id="detailDescription" style="min-height: 44px;">-</div>
                    </div>

                    <div class="col-6">
                        <span class="text-muted d-block">Registrado por:</span>
                        <span class="text-dark fw-semibold" id="detailCreator">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Fecha de Registro:</span>
                        <span class="text-dark" id="detailCreatedAt">-</span>
                    </div>

                    <div class="col-12" id="detailAttachmentCol">
                        <span class="text-muted d-block mb-1">Comprobante Digital:</span>
                        <a href="#" id="detailAttachmentLink" target="_blank" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                            <i class="bi bi-paperclip"></i> Ver / Descargar Documento Adjunto
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <div class="d-flex gap-2">
                    <a href="#" id="detailShowLink" class="btn btn-outline-primary btn-sm px-3">
                        <i class="bi bi-file-text me-1"></i>Ficha Completa
                    </a>
                    <a href="#" id="detailEditLink" class="btn btn-outline-secondary btn-sm px-3">
                        <i class="bi bi-pencil me-1"></i>Editar Factura
                    </a>
                </div>
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
function selectExpenseStatus(status) {
    const cardPending = document.getElementById('statusCardPending');
    const cardPaid = document.getElementById('statusCardPaid');
    const iconPending = document.getElementById('checkIconPending');
    const iconPaid = document.getElementById('checkIconPaid');
    const statusInput = document.getElementById('expenseStatusInput');
    const paymentFields = document.querySelectorAll('.payment-fields');

    statusInput.value = status;

    if (status === 'pending') {
        cardPending.className = 'expense-status-card p-3 rounded-3 border bg-warning-subtle border-warning shadow-sm';
        iconPending.className = 'bi bi-check-circle-fill text-warning fs-5 check-icon';

        cardPaid.className = 'expense-status-card p-3 rounded-3 border bg-white border-light-subtle';
        iconPaid.className = 'bi bi-circle text-muted fs-5 check-icon';

        paymentFields.forEach(f => f.style.display = 'none');
    } else {
        cardPaid.className = 'expense-status-card p-3 rounded-3 border bg-success-subtle border-success shadow-sm';
        iconPaid.className = 'bi bi-check-circle-fill text-success fs-5 check-icon';

        cardPending.className = 'expense-status-card p-3 rounded-3 border bg-white border-light-subtle';
        iconPending.className = 'bi bi-circle text-muted fs-5 check-icon';

        paymentFields.forEach(f => f.style.display = 'block');
    }
}

function openPayModal(id, invoice, amount) {
    const form = document.getElementById('payExpenseForm');
    form.action = `/expenses/${id}/pay`;
    document.getElementById('payInvoiceDisplay').textContent = invoice || 'S/N';
    document.getElementById('payAmountDisplay').textContent = '$' + new Intl.NumberFormat('es-CO').format(amount);
    new bootstrap.Modal(document.getElementById('payExpenseModal')).show();
}

function openExpenseDetailsModalFromButton(btn) {
    try {
        const raw = btn.getAttribute('data-expense');
        const data = JSON.parse(raw);
        openExpenseDetailsModal(data);
    } catch (e) {
        console.error('Error al abrir detalle de gasto:', e);
    }
}

function openExpenseDetailsModal(data) {
    document.getElementById('detailInvoiceSubtitle').textContent = 'Factura #' + data.invoice_number;
    document.getElementById('detailAmount').textContent = data.amount;

    const badgeEl = document.getElementById('detailStatusBadge');
    badgeEl.className = 'badge px-3 py-1 rounded-pill fw-semibold ' + data.status_badge;
    badgeEl.textContent = data.status_label;

    document.getElementById('detailSupplier').textContent = data.supplier;
    document.getElementById('detailCategory').textContent = data.category;
    document.getElementById('detailIssueDate').textContent = data.issue_date;
    document.getElementById('detailDueDate').textContent = data.due_date;

    const paidAtCol = document.getElementById('detailPaidAtCol');
    const paymentMethodCol = document.getElementById('detailPaymentMethodCol');
    if (data.status === 'paid' && data.paid_at) {
        paidAtCol.style.display = 'block';
        paymentMethodCol.style.display = 'block';
        document.getElementById('detailPaidAt').textContent = data.paid_at;
        document.getElementById('detailPaymentMethod').textContent = data.payment_method;
    } else {
        paidAtCol.style.display = 'none';
        paymentMethodCol.style.display = 'none';
    }

    document.getElementById('detailDescription').textContent = data.description;
    document.getElementById('detailCreator').textContent = data.creator;
    document.getElementById('detailCreatedAt').textContent = data.created_at;

    const invCol = document.getElementById('detailInventoryCol');
    const invBody = document.getElementById('detailInventoryBody');
    if (invCol && invBody) {
        invBody.replaceChildren();
        const invItems = Array.isArray(data.inventory_items) ? data.inventory_items : [];
        if (invItems.length > 0) {
            invCol.classList.remove('d-none');
            invItems.forEach(item => {
                const tr = document.createElement('tr');
                const tdProd = document.createElement('td');
                const strong = document.createElement('strong');
                strong.textContent = item.product_name || '-';
                const skuSmall = document.createElement('small');
                skuSmall.className = 'text-muted d-block';
                skuSmall.textContent = item.sku || '';
                tdProd.appendChild(strong);
                tdProd.appendChild(skuSmall);

                const tdQty = document.createElement('td');
                tdQty.className = 'text-end font-monospace fw-bold text-success';
                tdQty.textContent = `${item.quantity || 0} ${item.unit || ''}`;

                const tdReason = document.createElement('td');
                tdReason.className = 'text-muted';
                tdReason.textContent = item.reason || '-';

                tr.appendChild(tdProd);
                tr.appendChild(tdQty);
                tr.appendChild(tdReason);
                invBody.appendChild(tr);
            });
        } else {
            invCol.classList.add('d-none');
        }
    }

    const showLink = document.getElementById('detailShowLink');
    if (showLink && data.show_url) showLink.href = data.show_url;
    const editLink = document.getElementById('detailEditLink');
    if (editLink && data.edit_url) editLink.href = data.edit_url;

    const attachCol = document.getElementById('detailAttachmentCol');
    const attachLink = document.getElementById('detailAttachmentLink');
    if (data.has_attachment && data.attachment_url) {
        attachCol.style.display = 'block';
        attachLink.href = data.attachment_url;
    } else {
        attachCol.style.display = 'none';
    }

    new bootstrap.Modal(document.getElementById('expenseDetailsModal')).show();
}

document.addEventListener('DOMContentLoaded', function () {
    @if(old('status') === 'paid')
        selectExpenseStatus('paid');
    @endif

    @if($errors->any())
        const createModalEl = document.getElementById('createExpenseModal');
        if (createModalEl) {
            new bootstrap.Modal(createModalEl).show();
        }
    @endif
});
</script>
@endsection
