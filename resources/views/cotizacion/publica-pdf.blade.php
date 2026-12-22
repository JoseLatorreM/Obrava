<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización referencial {{ $draft->folio() }} — OBRAVA.CL</title>
    <style>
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
        .box p { margin: 0; font-size: 10px; color: #0B1F3B; }
        .items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items th { background: #0B1F3B; color: #FFFFFF; text-align: left; padding: 7px 8px; font-size: 9px; }
        .items td { border-bottom: 1px solid #CBD5E1; padding: 7px 8px; font-size: 9px; vertical-align: top; }
        .right { text-align: right; }
        .muted { color: #64748B; }
        .totals { width: 270px; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; font-size: 10px; }
        .totals .grand td { background: #0B1F3B; color: #FFFFFF; font-weight: bold; font-size: 11px; }
        .notice { margin-top: 14px; font-size: 9px; color: #64748B; line-height: 1.45; }
        .cta { margin-top: 14px; background: #FFF7D9; border: 1px solid #F4C542; padding: 12px 14px; }
        .cta strong { color: #0B1F3B; font-size: 11px; }
        .cta p { margin: 3px 0 0; font-size: 9px; color: #0B1F3B; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #CBD5E1; padding: 9px 28px; font-size: 9px; color: #64748B; }
    </style>
</head>
<body>
    @php
        $registration = \App\Support\PublicGuides::registrationCta();
        $contact = $contact ?? [];
        $contactName = trim((string) ($contact['name'] ?? ''));
        $contactEmail = trim((string) ($contact['email'] ?? ''));
        $contactPhone = trim((string) ($contact['phone'] ?? ''));
        $contactCompany = trim((string) ($contact['company'] ?? ''));
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand">OBRAVA<span>.CL</span></div>
                    <div class="desc">Abastecimiento industrial B2B</div>
                    <div class="slogan">Tu operación no se detiene. Nosotros tampoco.</div>
                </td>
                <td class="doc-title">
                    <h1>COTIZACIÓN REFERENCIAL {{ $draft->folio() }}</h1>
                    <p>Generada por BRAVO el {{ $draft->createdAt->format('d/m/Y H:i') }}</p>
                    <p>Enlace disponible hasta: {{ $draft->expiresAt->format('d/m/Y H:i') }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="body">
        <div class="box">
            <h3>Solicitante</h3>
            @if ($contactName !== '')
                <p><strong>{{ $contactName }}</strong>@if ($contactCompany !== '') · {{ $contactCompany }}@endif</p>
                @if ($contactEmail !== '' || $contactPhone !== '')
                    <p class="muted">{{ $contactEmail }}@if ($contactEmail !== '' && $contactPhone !== '') · @endif{{ $contactPhone }}</p>
                @endif
            @else
                <p><strong>Visitante web</strong> · sin empresa registrada</p>
            @endif
            <p class="muted">Cotización referencial generada por BRAVO desde OBRAVA.CL.</p>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Unidad</th>
                    <th class="right">Cantidad</th>
                    <th class="right">Neto unit.</th>
                    <th class="right">Subtotal neto</th>
                    <th>Disponibilidad</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($draft->lines as $line)
                    <tr>
                        <td>{{ $line->sku ?: '—' }}</td>
                        <td>
                            @if ($line->imageUrl)
                                <img src="{{ $line->imageUrl }}" alt="" style="width:36px;height:36px;float:left;margin-right:8px;">
                            @endif
                            {{ $line->description }}
                            @if (! $line->inCatalog)
                                <br><span class="muted">Producto fuera de catálogo: a confirmar por ventas.</span>
                            @endif
                        </td>
                        <td>{{ $line->unit }}</td>
                        <td class="right">{{ $line->quantityLabel() }}</td>
                        <td class="right">
                            {{ $line->unitPrice !== null ? '$'.number_format($line->unitPrice, 0, ',', '.') : 'A confirmar' }}
                        </td>
                        <td class="right">
                            {{ $line->lineTotal() !== null ? '$'.number_format($line->lineTotal(), 0, ',', '.') : 'A confirmar' }}
                        </td>
                        <td>{{ $line->availabilityLabel() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal neto</td>
                <td class="right">${{ number_format($draft->netSubtotal(), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>IVA ({{ $settings->tax_rate }}%)</td>
                <td class="right">${{ number_format($draft->tax((int) $settings->tax_rate), 0, ',', '.') }}</td>
            </tr>
            <tr class="grand">
                <td>{{ $draft->hasUnpricedLines() ? 'TOTAL PARCIAL' : 'TOTAL REFERENCIAL' }} (CLP)</td>
                <td class="right">${{ number_format($draft->total((int) $settings->tax_rate), 0, ',', '.') }}</td>
            </tr>
        </table>

        @if ($draft->hasUnpricedLines())
            <p class="notice">Hay productos sin precio: el total se completa cuando ventas los valide.</p>
        @endif

        <div class="cta">
            <strong>Descuentos B2B: accede con tu cuenta de empresa.</strong>
            <p>
                Esta cotización muestra precios netos de referencia. Al registrar y verificar tu empresa accedes a descuentos,
                condiciones por volumen, cotizaciones formales y facturas.
                {{ $registration['label'] }}: {{ $registration['url'] }}
            </p>
        </div>

        <p class="notice">
            <strong>Importante:</strong> esta cotización referencial fue generada por el asistente BRAVO.
            Los precios son públicos (+ IVA) y no incluyen descuentos por empresa. No constituye una cotización formal ni un
            Documento Tributario Electrónico, no reserva inventario y no compromete plazos de entrega. Descuentos, disponibilidad y despacho
            se revalidan al registrar la empresa y confirmar la compra.
            {{ $settings->delivery_notice }}
        </p>
    </div>

    <div class="footer">
        <strong>OBRAVA.CL · Abastecimiento industrial B2B</strong> · Tu operación no se detiene. Nosotros tampoco. · {{ $settings->sales_email }} · {{ $settings->contact_phone }}
    </div>
</body>
</html>
