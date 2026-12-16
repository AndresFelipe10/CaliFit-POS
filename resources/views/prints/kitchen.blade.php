<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comanda Cocina {{ $order->order_number }} - Tanda {{ $batch }}</title>
    <style>
    @page {
        size: 80mm auto;
        margin: 0mm !important;
    }
    * {
        box-sizing: border-box;
    }
    html, body {
        width: 80mm;
        max-width: 80mm;
        margin: 0 !important;
        padding: 0 !important;
        background: #FFFFFF;
        color: #000000 !important;
        font-family: 'Courier New', Courier, monospace;
        font-size: 14px;
        line-height: 1.35;
        font-weight: 700;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    body.thermal-ticket {
        width: 80mm;
        max-width: 80mm;
        margin: 0 auto;
        background: #FFFFFF;
        position: relative;
    }
    .ticket-content {
        width: 100%;
        max-width: 74mm;
        margin: 0 auto;
        padding: 3mm 2mm;
        box-sizing: border-box;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }
    .ticket-header, .ticket-footer {
        text-align: center;
    }
    .ticket-logo {
        max-width: 62mm;
        height: auto;
        max-height: 42mm;
        display: block;
        margin: 0 auto 8px auto;
        filter: contrast(200%);
    }
    .ticket-title {
        font-size: 18px;
        font-weight: 900;
        letter-spacing: 0.5px;
    }
    .ticket-subtitle {
        font-size: 13px;
        line-height: 1.3;
    }
    .ticket-divider {
        border-top: 1.5px dashed #000000;
        margin: 5px 0;
        width: 100%;
    }
    .ticket-divider-double {
        border-top: 2.5px solid #000000;
        margin: 6px 0;
        width: 100%;
    }
    .ticket-bold {
        font-weight: 900;
    }
    .text-center {
        text-align: center;
    }
    .text-uppercase {
        text-transform: uppercase;
    }
    .fw-bold {
        font-weight: 900;
    }
    .border-bottom {
        border-bottom: 2px dashed #000000;
    }
    .pb-2 {
        padding-bottom: 5px;
    }
    .mb-2 {
        margin-bottom: 5px;
    }
    .mb-1 {
        margin-bottom: 3px;
    }
    .table-items {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .table-items th {
        border-bottom: 2px solid #000000;
        padding: 4px 0;
        font-size: 14px;
        font-weight: 900;
    }
    .table-items td {
        padding: 4px 0;
        vertical-align: top;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    .dish-qty {
        font-size: 18.5px;
        font-weight: 900;
        white-space: nowrap;
        vertical-align: top;
        padding-top: 3px;
    }
    .dish-name {
        font-size: 18.5px;
        font-weight: 900;
        line-height: 1.25;
        word-wrap: break-word;
        padding: 3px 0;
    }
    .addition-row {
        font-size: 15.5px;
        padding-left: 8px;
        font-weight: 900;
        line-height: 1.35;
    }
    .section-tag {
        font-size: 12.5px;
        font-weight: 900;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        border-bottom: 1.5px solid #000000;
        display: inline-block;
        margin: 3px 0 2px 6px;
    }
    .dish-block {
        border-bottom: 1.5px dashed #000000;
        padding: 5px 0 7px 0;
        margin-bottom: 4px;
    }
    .notes-box {
        font-size: 15.5px;
        font-weight: 900;
        margin: 5px 0 2px 4px;
        padding: 4px 6px;
        border: 2px solid #000000;
        background: #FFFFFF;
        line-height: 1.3;
        word-break: break-word;
    }
    .general-notes-box {
        border: 2.5px solid #000000;
        padding: 6px;
        margin: 6px 0;
        font-size: 15.5px;
        font-weight: 900;
        line-height: 1.35;
        word-break: break-word;
    }
    .no-print-toolbar {
        background: #111827;
        color: #FFFFFF !important;
        padding: 6px 8px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        font-family: system-ui, -apple-system, sans-serif;
        font-size: 12px;
    }
    .no-print-toolbar button {
        background: #10B981;
        color: #FFFFFF !important;
        border: none;
        border-radius: 6px;
        padding: 5px 10px;
        font-weight: 800;
        cursor: pointer;
        font-size: 12px;
    }
    .box-highlight {
        border: 2px solid #000000;
        padding: 6px;
        margin: 6px 0;
        text-align: center;
    }
    body, .ticket, table, th, td, p, span, div, strong, small {
        color: #000000 !important;
        font-family: 'Courier New', Courier, monospace;
    }
    .border, .border-bottom, .border-top, hr {
        border-color: #000000 !important;
        opacity: 1 !important;
    }
    @media print {
        *, *::before, *::after {
            color: #000000 !important;
            text-shadow: none !important;
            box-shadow: none !important;
        }
        .no-print-toolbar {
            display: none !important;
        }
        body {
            width: 80mm !important;
            max-width: 80mm !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            background: #FFFFFF !important;
        }
        .ticket-content {
            width: 100% !important;
            max-width: 74mm !important;
            margin: 0 auto !important;
            padding: 2mm 1.5mm !important;
        }
    }
    </style>
    @if(!($isPreview ?? request()->boolean('preview')))
    <script>
    window.addEventListener('DOMContentLoaded', () => {
        window.print();
    });
    </script>
    @endif
</head>
<body class="thermal-ticket">
    @if(($isPreview ?? request()->boolean('preview')))
        <div class="no-print-toolbar">
            <span>Vista Térmica 80mm</span>
            <button type="button" onclick="window.print()">Imprimir 80mm</button>
        </div>
    @endif
    <div class="ticket-content">
        {{-- Cabecera con Logo --}}
        <div class="ticket-header text-center pb-2 mb-2 border-bottom">
            <img src="{{ asset('images/brand/logo-califit.svg') }}" 
                 alt="SaborCaliFit" 
                 class="ticket-logo mb-1">
            <div class="ticket-title text-uppercase">*** COMANDA COCINA / BARRA ***</div>
            <div class="ticket-subtitle">SABORCALIFIT | BOCHALEMA (80MM)</div>
            @if(request()->boolean('reprint') || !empty($isReprint))
                <div style="background: #000000; color: #ffffff !important; font-weight: 900; font-size: 13px; padding: 3px 6px; margin: 4px 0; text-align: center; letter-spacing: 0.5px;">
                    ** COMANDA REIMPRESA **
                </div>
            @endif
        </div>

        {{-- Recuadro de Ubicación y Tanda en Tamaño Extra-Legible (19px) --}}
        <div class="box-highlight">
            <div class="ticket-bold" style="font-size: 19px; line-height: 1.25;">
                @if($order->table)
                    UBICACIÓN: {{ strtoupper($order->table->name) }}
                @elseif($order->order_type === 'delivery')
                    CANAL: DOMICILIO
                @elseif($order->order_type === 'takeout')
                    CANAL: PARA LLEVAR
                @else
                    CANAL: SALÓN
                @endif
            </div>
            <div class="ticket-bold" style="font-size: 17px; margin-top: 3px;">
                {{ $batch === 'all' ? 'TANDAS: TODAS ACTIVAS' : "TANDA #{$batch}" }}
            </div>
        </div>

        {{-- Metadatos en Tamaño 14.5px --}}
        <div style="font-size: 14.5px; font-weight: 700;">
            <div><strong>ORDEN:</strong> {{ $order->order_number }}</div>
            <div><strong>HORA:</strong> {{ now()->format('d/m/Y H:i:s') }}</div>
            <div><strong>MESERO:</strong> {{ $order->waiter_name ?: ($order->user->name ?? 'Personal de Servicio') }}</div>
            @if($order->customer_name)
                <div><strong>CLIENTE:</strong> {{ $order->customer_name }}</div>
            @endif
        </div>

        <div class="ticket-divider-double"></div>

        {{-- LISTA DE PLATOS, CON QUÉ VA, ADICIONES Y NOTAS ULTRA-VISIBLES (80mm) --}}
        <div style="border-bottom: 2px solid #000000; padding: 3px 0; font-size: 13.5px; font-weight: 900; display: flex; justify-content: space-between;">
            <span>CANT &bull; PREPARACIÓN</span>
            <span>CON QUÉ VA / NOTAS</span>
        </div>

        @forelse($items as $item)
            @php
                $noteClean = $item->clean_note;
            @endphp
            <div class="dish-block">
                <div style="display: flex; align-items: flex-start; gap: 6px;">
                    <span class="dish-qty">[{{ (float)$item->quantity }}x]</span>
                    <span class="dish-name" style="flex: 1;">
                        {{ $item->product->nombre }}
                        @if($batch === 'all' && !empty($item->batch_number))
                            <span style="font-size: 12px; font-weight: 900;">[T#{{ $item->batch_number }}]</span>
                        @endif
                    </span>
                </div>

                @if($item->options && $item->options->count() > 0)
                    <div class="section-tag">CON QUÉ VA:</div>
                    @foreach($item->options as $opt)
                        <div class="addition-row">&rsaquo; <strong>{{ $opt->group_name ?: 'Opción' }}:</strong> {{ $opt->option_name }}</div>
                    @endforeach
                @endif

                @if($item->additions && $item->additions->count() > 0)
                    <div class="section-tag">ADICIONES:</div>
                    @foreach($item->additions as $add)
                        <div class="addition-row">&bull; + {{ $add->addition->nombre ?? $add->nombre }} (x{{ (float)$add->quantity }})</div>
                    @endforeach
                @endif

                @if($noteClean !== '')
                    <div class="notes-box">
                        <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.4px;">*** NOTA DEL PLATO ***</div>
                        <div>{{ $noteClean }}</div>
                    </div>
                @endif
            </div>
        @empty
            <div class="text-center py-2" style="padding: 10px 0; font-size: 14px;">Sin platos pendientes en esta comanda.</div>
        @endforelse

        @php
            $orderInstructions = trim((string) ($order->clean_notes ?: ($order->notes ?? '')));
        @endphp
        @if(!empty($orderInstructions))
            <div class="general-notes-box">
                <div style="font-size: 13px; text-transform: uppercase; border-bottom: 1.5px solid #000000; margin-bottom: 3px; padding-bottom: 2px;">
                    OBSERVACIONES GENERALES:
                </div>
                <div>{{ $orderInstructions }}</div>
            </div>
        @endif

        <div class="ticket-divider-double"></div>

        <div class="ticket-footer" style="font-size: 13px; font-weight: 900;">
            *** PREPARAR CON ALTO ESTÁNDAR FIT ***
        </div>
    </div>
</body>
</html>
