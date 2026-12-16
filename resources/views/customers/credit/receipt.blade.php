<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Cobro {{ $receiptNumber }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #f3f4f6; color: #111827; font-family: system-ui, -apple-system, sans-serif; }
        .receipt-sheet { max-width: 720px; margin: 20px auto; background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.08); padding: 28px; }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .receipt-sheet { margin: 0 !important; box-shadow: none !important; border-radius: 0 !important; max-width: 100% !important; padding: 12px !important; }
        }
    </style>
</head>
<body>
    <div class="container py-3 no-print">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="max-width:720px;margin:0 auto;">
            <a href="{{ route('credit.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Volver a Cartera
            </a>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="shareCreditReceipt()">
                    <i class="bi bi-share me-1"></i> Compartir
                </button>
                <button type="button" class="btn btn-dark btn-sm rounded-pill px-4" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Imprimir
                </button>
            </div>
        </div>
    </div>

    <div class="receipt-sheet">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold mb-1">SABORCALIFIT | BOCHALEMA</h4>
                <div class="small text-muted">Comprobante de Recaudo de Cartera</div>
            </div>
            <div class="text-end">
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold">{{ $receiptNumber }}</span>
                <div class="small text-muted mt-1">Fecha: {{ ($payments->first()->paid_at ?? $payments->first()->created_at)?->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <div class="row g-2 small mb-3 bg-light rounded-3 p-3">
            <div class="col-sm-6">
                <span class="text-muted d-block">Cliente</span>
                <strong>{{ $customer?->name ?? 'Cliente' }}</strong>
                @if($customer?->document)
                    <span class="text-muted d-block font-monospace">Doc: {{ $customer->document }}</span>
                @endif
            </div>
            <div class="col-sm-3">
                <span class="text-muted d-block">Método de Pago</span>
                @php
                    $m = $payments->first()->method;
                    $methodLabel = match($m) {
                        'cash' => 'Efectivo',
                        'transfer' => 'Transferencia',
                        'card' => 'Tarjeta',
                        default => 'Otro',
                    };
                @endphp
                <strong>{{ $methodLabel }}</strong>
                @if($payments->first()->reference)
                    <span class="text-muted d-block">Ref: {{ $payments->first()->reference }}</span>
                @endif
            </div>
            <div class="col-sm-3 text-sm-end">
                <span class="text-muted d-block">Total Recaudado</span>
                <strong class="fs-5 text-success">${{ number_format($totalPaid, 0, ',', '.') }}</strong>
            </div>
        </div>

        <h6 class="fw-bold text-uppercase small text-muted mb-2">Detalle de Facturas e Ítems</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
                <thead class="table-light small text-muted">
                    <tr>
                        <th>Factura</th>
                        <th>Ítems y Adiciones</th>
                        <th class="text-end">Abono Aplicado</th>
                        <th class="text-end">Saldo Restante</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $cp)
                        @php $sale = $cp->sale; @endphp
                        <tr>
                            <td class="font-monospace fw-bold align-top">
                                {{ $sale?->invoice_number ?? '-' }}
                                <div class="small text-muted fw-normal">{{ $sale?->created_at?->format('d/m/Y') }}</div>
                            </td>
                            <td class="small">
                                @if($sale && $sale->details->isNotEmpty())
                                    <ul class="list-unstyled mb-0">
                                        @foreach($sale->details as $d)
                                            <li class="mb-1">
                                                <strong>{{ rtrim(rtrim(number_format((float)$d->quantity, 2, '.', ''), '0'), '.') }}x {{ $d->product?->nombre ?? 'Producto' }}</strong>
                                                @if($d->options && $d->options->isNotEmpty())
                                                    <div class="text-muted ps-2">
                                                        Opciones: {{ $d->options->pluck('option_name')->implode(', ') }}
                                                    </div>
                                                @endif
                                                @if($d->additions && $d->additions->isNotEmpty())
                                                    <div class="text-success ps-2">
                                                        Adiciones: {{ $d->additions->map(fn($a) => ($a->addition?->nombre ?? 'Adición') . ' (+$' . number_format((float)$a->subtotal, 0, ',', '.') . ')')->implode(', ') }}
                                                    </div>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-muted">Factura a crédito</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-success align-top">
                                ${{ number_format((float)$cp->amount, 0, ',', '.') }}
                            </td>
                            <td class="text-end align-top">
                                @php $rem = (float) ($sale?->credit_pending_amount ?? 0); @endphp
                                @if($rem <= 0)
                                    <span class="badge bg-success-subtle text-success">Saldada ($0)</span>
                                @else
                                    <span class="text-danger fw-semibold">${{ number_format($rem, 0, ',', '.') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center border-top pt-3 small text-muted">
            <span>Cajero: {{ $payments->first()->user?->name ?? 'Sistema' }}</span>
            <span>Gracias por tu pago puntual.</span>
        </div>
    </div>

    <script>
        function shareCreditReceipt() {
            const summary = "Comprobante {{ $receiptNumber }} - SaborCaliFit\nCliente: {{ addslashes($customer?->name ?? 'Cliente') }}\nTotal pagado: ${{ number_format($totalPaid, 0, ',', '.') }}\nFacturas: {{ $payments->map(fn($p) => $p->sale?->invoice_number)->filter()->implode(', ') }}\nMétodo: {{ $methodLabel }}";
            if (navigator.share) {
                navigator.share({ title: 'Comprobante {{ $receiptNumber }}', text: summary, url: window.location.href }).catch(() => {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(summary + '\n' + window.location.href).then(() => alert('Resumen del comprobante copiado al portapapeles.'));
            }
        }
    </script>
</body>
</html>
