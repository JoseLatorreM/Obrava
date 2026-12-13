@php
    $executive = config('obrava.bravo_quotes.executive');
    $pdfUrl = $quote->pdfUrl();
    $quoteUrl = $quote->quoteUrl();
@endphp
<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 620px; margin: 0 auto; background: #F8FAFC;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 22px 26px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0; font-size: 22px;">OBRAVA<span style="color: #F4C542;">.CL</span></h2>
        <p style="margin: 5px 0 0; font-size: 12px; color: #CBD5E1;">Soluciones industriales · Tu aliado de abastecimiento.</p>
    </div>

    <div style="padding: 26px; border: 1px solid #CBD5E1; border-top: 0; background: #FFFFFF;">
        <p style="margin: 0 0 10px; font-size: 11px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #64748B;">
            Cotización referencial {{ $quote->folio }}
        </p>
        <h3 style="margin: 0 0 12px; font-size: 22px; color: #0B1F3B;">Hola {{ $quote->contact_name }}, tu cotización está lista.</h3>
        <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
            Preparamos la cotización referencial con {{ count($quote->draft()->lines) }} línea(s) de productos.
            Adjuntamos el PDF y dejamos el detalle disponible en línea.
        </p>

        <table style="width: 100%; border-collapse: collapse; margin: 0 0 18px; font-size: 13px;">
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #E2E8F0; color: #64748B;">Total referencial (IVA incl.)</td>
                <td style="padding: 8px 0; border-bottom: 1px solid #E2E8F0; text-align: right; font-weight: 800; color: #0B1F3B;">${{ number_format($quote->total, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #64748B;">Vigencia del enlace</td>
                <td style="padding: 8px 0; text-align: right; font-weight: 700; color: #0B1F3B;">{{ $quote->expires_at?->format('d/m/Y') }}</td>
            </tr>
        </table>

        <p style="margin: 0 0 18px;">
            <a href="{{ $quoteUrl }}"
               style="display: inline-block; background: #F4C542; color: #0B1F3B; text-decoration: none; font-weight: 800; padding: 13px 22px; border-radius: 4px; font-size: 14px;">
                Ver cotización en línea
            </a>
        </p>
        <p style="margin: 0 0 18px; font-size: 13px; line-height: 1.6; color: #334155;">
            También puedes descargar el PDF directamente:
            <a href="{{ $pdfUrl }}" style="color: #0B1F3B; font-weight: 700;">OBRAVA-cotizacion-{{ $quote->folio }}.pdf</a>
        </p>

        <div style="background: #FFF7D9; border: 1px solid #F4C542; padding: 14px 16px; font-size: 13px; line-height: 1.6; color: #0B1F3B;">
            <strong>¿Necesitas ayuda?</strong>
            Responde este correo o escribe a {{ $executive['name'] }}, {{ $executive['title'] }}, a
            <a href="mailto:{{ $executive['email'] }}" style="color: #0B1F3B; font-weight: 800;">{{ $executive['email'] }}</a>.
        </div>

        <p style="margin: 18px 0 0; font-size: 11px; line-height: 1.6; color: #64748B;">
            Los precios son netos de referencia más IVA y no incluyen descuentos por empresa. No constituyen una cotización formal
            ni un Documento Tributario Electrónico, no reservan inventario y no comprometen plazos de entrega. La disponibilidad
            y el despacho se revalidan al confirmar la compra. {{ $settings->delivery_notice }}
        </p>
    </div>

    <p style="margin: 14px 26px 0; font-size: 11px; line-height: 1.5; color: #64748B;">
        OBRAVA.CL · {{ $settings->sales_email }} · {{ $settings->contact_phone }}
    </p>
</div>
