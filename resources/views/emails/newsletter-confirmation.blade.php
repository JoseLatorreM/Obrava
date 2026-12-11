<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 600px; margin: 0 auto;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 20px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0;">OBRAVA<span style="color: #F4C542;">.CL</span> — Confirma tu correo</h2>
        <p style="margin: 4px 0 0; font-size: 12px; color: #CBD5E1;">Abastecimiento industrial B2B · Santiago, Chile</p>
    </div>
    <div style="padding: 24px; border: 1px solid #CBD5E1; background: #FFFFFF;">
        <p style="margin: 0 0 14px; font-size: 15px; line-height: 1.6;">
            Recibimos una solicitud para suscribir <strong>{{ $email }}</strong> a la newsletter de
            <strong>{{ $segmentLabel }}</strong>.
        </p>
        <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #475569;">
            Enviaremos <strong>un correo al mes</strong> con novedades, criterios de compra y productos
            relevantes para tu trabajo. Nunca compartimos tu correo con terceros.
        </p>
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin: 22px 0;">
            <tr>
                <td style="background: #F4C542; border-radius: 8px;">
                    <a href="{{ $confirmUrl }}"
                       style="display: inline-block; padding: 12px 24px; font-size: 14px; font-weight: bold; color: #0B1F3B; text-decoration: none;">
                        Confirmar suscripción
                    </a>
                </td>
            </tr>
        </table>
        <p style="margin: 0 0 10px; font-size: 12px; line-height: 1.6; color: #64748B;">
            El enlace vence en 7 días. Si no solicitaste esta suscripción, ignora este correo y no
            volveremos a escribirte.
        </p>
        <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #64748B; word-break: break-all;">
            Si el botón no funciona, copia este enlace:<br>{{ $confirmUrl }}
        </p>
    </div>
</div>
