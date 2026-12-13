@php
    $executive = config('obrava.bravo_quotes.executive');
    $quoteUrl = $quote->quoteUrl();
    $pdfUrl = $quote->pdfUrl();
@endphp
<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 620px; margin: 0 auto; background: #F8FAFC;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 22px 26px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0; font-size: 22px;">OBRAVA<span style="color: #F4C542;">.CL</span></h2>
        <p style="margin: 5px 0 0; font-size: 12px; color: #CBD5E1;">Soluciones industriales · Tu aliado de abastecimiento.</p>
    </div>

    <div style="padding: 26px; border: 1px solid #CBD5E1; border-top: 0; background: #FFFFFF;">
        <p style="margin: 0 0 10px; font-size: 11px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #64748B;">
            Seguimiento de cotización {{ $quote->folio }}
        </p>
        <h3 style="margin: 0 0 12px; font-size: 22px; color: #0B1F3B;">
            {{ $sequence === 1 ? '¿Necesitas ayuda con tu cotización?' : 'Seguimos disponibles para ayudarte.' }}
        </h3>
        <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.65; color: #334155;">
            Hola {{ $quote->contact_name }}. {{ $sequence === 1
                ? 'Han pasado unos días desde que enviamos tu cotización y queremos asegurarnos de que tengas todo lo necesario para revisarla.'
                : 'Queremos recordarte que tu cotización sigue disponible y que podemos ayudarte a revisar productos, cantidades o alternativas.' }}
        </p>
        <p style="margin: 0 0 18px;">
            <a href="{{ $quoteUrl }}"
               style="display: inline-block; background: #F4C542; color: #0B1F3B; text-decoration: none; font-weight: 800; padding: 13px 22px; border-radius: 4px; font-size: 14px;">
                Revisar cotización
            </a>
        </p>
        <p style="margin: 0 0 18px; font-size: 13px; line-height: 1.6; color: #334155;">
            Si prefieres el PDF:
            <a href="{{ $pdfUrl }}" style="color: #0B1F3B; font-weight: 700;">descargar cotización {{ $quote->folio }}</a>.
        </p>

        <div style="background: #FFF7D9; border: 1px solid #F4C542; padding: 14px 16px; font-size: 13px; line-height: 1.6; color: #0B1F3B;">
            <strong>Contacto directo</strong><br>
            {{ $executive['name'] }}, {{ $executive['title'] }} de OBRAVA.CL<br>
            <a href="mailto:{{ $executive['email'] }}" style="color: #0B1F3B; font-weight: 800;">{{ $executive['email'] }}</a>
        </div>

        <p style="margin: 18px 0 0; font-size: 11px; line-height: 1.6; color: #64748B;">
            Recibes este correo porque solicitaste una cotización en OBRAVA.CL. Puedes
            <a href="{{ $unsubscribeUrl }}" style="color: #64748B;">detener el seguimiento</a> en cualquier momento.
        </p>
    </div>

    <p style="margin: 14px 26px 0; font-size: 11px; line-height: 1.5; color: #64748B;">
        OBRAVA.CL · {{ $settings->sales_email }} · {{ $settings->contact_phone }}
    </p>
</div>
