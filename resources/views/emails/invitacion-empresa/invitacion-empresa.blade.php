<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <title>Invitación a Portal Empresa — OBRAVA.CL</title>
</head>
<body style="margin: 0; padding: 24px 12px; background-color: #F8FAFC; font-family: Inter, Arial, sans-serif; color: #0B1F3B;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; overflow: hidden;">
        <tr>
            <td style="background-color: #0B1F3B; padding: 22px 28px; border-bottom: 4px solid #F4C542;">
                <div style="font-size: 20px; font-weight: 800; color: #FFFFFF;">
                    OBRAVA<span style="color: #F4C542;">.CL</span>
                </div>
                <div style="margin-top: 4px; font-size: 12px; color: #CBD5E1;">
                    Soluciones industriales · Tu aliado de abastecimiento.
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px;">
                <h1 style="margin: 0 0 12px; font-size: 18px; font-weight: 800; color: #0B1F3B;">
                    Te invitaron al Portal Empresa de {{ $company->business_name }}
                </h1>
                <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #0B1F3B;">
                    Has sido invitado a colaborar en la cuenta empresarial de <strong>{{ $company->business_name }}</strong> (RUT {{ $company->rut_display }}) con el rol de <strong>{{ $membership->role->label() }}</strong>.
                </p>

                <table role="presentation" cellspacing="0" cellpadding="0" style="margin: 24px 0;">
                    <tr>
                        <td style="border-radius: 8px; background-color: #F4C542;">
                            <a href="{{ $acceptUrl }}"
                               style="display: inline-block; padding: 12px 24px; font-size: 14px; font-weight: 800; color: #0B1F3B; text-decoration: none; border-radius: 8px;">
                                Activar mi acceso empresarial →
                            </a>
                        </td>
                    </tr>
                </table>

                <p style="margin: 0; font-size: 12px; color: #64748B;">
                    Por seguridad, esta invitación tiene una vigencia de 7 días.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
