<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $quote->number }} — OBRAVA.CL</title>
    <style>
        /* Manual V4.2 §09: Cotizaciones — Fondo claro, logo compacto, partidas, impuestos, despacho, vigencia y total. */
        body { font-family: DejaVu Sans, sans-serif; color: #0B1F3B; background: #FFFFFF; font-size: 11px; margin: 0; padding: 0; }
        .header { background: #F8FAFC; border-bottom: 3px solid #F4C542; padding: 20px 28px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 22px; font-weight: bold; color: #0B1F3B; }
        .brand span { color: #F4C542; }
        .desc { font-size: 10px; color: #0B1F3B; font-weight: bold; margin-top: 2px; }
        .slogan { font-size: 9px; color: #64748B; margin-top: 2px; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 16px; color: #0B1F3B; }
        .doc-title p { margin: 2px 0 0; font-size: 10px; color: #64748B; }
        .body { padding: 22px 28px; }
        .box { background: #F8FAFC; border: 1px solid #CBD5E1; padding: 11px 14px; margin-bottom: 16px; }
        .box h3 { margin: 0 0 6px; font-size: 10px; text-transform: uppercase; color: #0B1F3B; }
        .meta-table { width: 100%; border-collapse: collapse; font-size: 10px; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items th { background: #0B1F3B; color: #FFFFFF; text-align: left; padding: 7px 9px; font-size: 10px; }
        .items td { border-bottom: 1px solid #CBD5E1; padding: 7px 9px; font-size: 10px; }
        .right { text-align: right; }
        .totals { width: 270px; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; font-size: 11px; }
        .totals .grand td { background: #0B1F3B; color: #FFFFFF; font-weight: bold; font-size: 12px; }
        .notice { margin-top: 14px; font-size: 9px; color: #64748B; line-height: 1.4; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #CBD5E1; padding: 9px 28px; font-size: 9px; color: #64748B; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand">OBRAVA<span>.CL</span></div>
                    <div class="desc">Abastecimiento industrial B2B</div>
                    <div class="slogan">Tu operación no se detiene. Nosotros tampoco.</div>
                </td>
                <td class="doc-title">
                    <h1>COTIZACIÓN {{ $quote->folio ?: $quote->number }} · VERSIÓN {{ $quote->version }}</h1>
                    <p>Fecha emisión: {{ ($quote->issued_at ?? $quote->created_at)->format('d/m/Y') }}</p>
                    @if ($quote->valid_until)
                        <p>Vigencia: {{ $quote->valid_until->format('d/m/Y') }}</p>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="body">
        <div class="box">
            <h3>Datos de la empresa / solicitante</h3>
            <table class="meta-table">
                <tr>
                    <td><strong>Razón social / Cliente:</strong> {{ $quote->business_name ?: $quote->customer_name }}</td>
                    <td><strong>RUT:</strong> {{ $quote->customer_rut ?: '-' }}</td>
                </tr>
                <tr>
                    <td><strong>Contacto:</strong> {{ $quote->customer_name }} ({{ $quote->customer_email }})</td>
                    <td><strong>Teléfono:</strong> {{ $quote->customer_phone ?: '-' }}</td>
                </tr>
                <tr>
                    <td><strong>Entrega:</strong> {{ $quote->delivery_method->label() }} ({{ $quote->delivery_region ?: 'RM' }}{{ $quote->delivery_commune ? ' · '.$quote->delivery_commune : '' }})</td>
                    <td><strong>Condición de pago:</strong> {{ $quote->payment_terms ?: 'Contado' }}</td>
                </tr>
                <tr>
                    <td colspan="2">
                        <strong>Despacho:</strong> {{ $quote->shipping_status?->label() ?? 'Pendiente' }}
                        @if ($quote->shipping_zone_name)
                            · Zona {{ $quote->shipping_zone_name }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Unid.</th>
                    <th class="right">Cant.</th>
                    <th class="right">Neto unit.</th>
                    <th class="right">Subtotal neto</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quote->items as $item)
                    @php
                        $unitNet = $item->unit_net_price > 0 ? $item->unit_net_price : (int) round($item->unit_price / (1 + ($settings->tax_rate / 100)));
                        $lineNet = $item->line_net_total > 0 ? $item->line_net_total : ($unitNet * $item->quantity);
                    @endphp
                    <tr>
                        <td>{{ $item->displaySku() ?: '-' }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->unit ?: 'unidad' }}</td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">${{ number_format($unitNet, 0, ',', '.') }}</td>
                        <td class="right">${{ number_format($lineNet, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal productos neto</td>
                <td class="right">${{ number_format(max(0, $quote->subtotal - $quote->shipping_cost), 0, ',', '.') }}</td>
            </tr>
            @if ($quote->shipping_benefit_net > 0)
                <tr>
                    <td>Beneficio de despacho aprobado</td>
                    <td class="right">-${{ number_format($quote->shipping_benefit_net, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td>Logística / despacho neto</td>
                <td class="right">
                    @if ($quote->shipping_status === \App\Enums\ShippingStatus::PendienteDespacho)
                        Por confirmar
                    @else
                        ${{ number_format($quote->shipping_cost, 0, ',', '.') }}
                    @endif
                </td>
            </tr>
            <tr>
                <td>IVA ({{ $settings->tax_rate }}%)</td>
                <td class="right">${{ number_format($quote->tax, 0, ',', '.') }}</td>
            </tr>
            <tr class="grand">
                <td>TOTAL (CLP)</td>
                <td class="right">${{ number_format($quote->total, 0, ',', '.') }}</td>
            </tr>
        </table>

        @if ($quote->notes)
            <div class="box" style="margin-top: 14px;">
                <h3>Observaciones</h3>
                <p style="margin: 0;">{{ $quote->notes }}</p>
            </div>
        @endif

        <p class="notice">
            <strong>Importante:</strong> Este documento corresponde a una cotización comercial versionada y no constituye un Documento Tributario Electrónico (DTE) ni reserva automática de inventario. Disponibilidad, precios y plazos se revalidan al momento de aceptar la oferta. {{ $settings->delivery_notice }}
        </p>
    </div>

    <div class="footer">
        <strong>OBRAVA.CL · Abastecimiento industrial B2B</strong> · Tu operación no se detiene. Nosotros tampoco. · {{ $settings->sales_email }} · {{ $settings->contact_phone }}
    </div>
</body>
</html>
