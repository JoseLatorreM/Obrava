<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <title>Restablecer contraseña — OBRAVA.CL</title>
</head>
<body style="margin: 0; padding: 24px 12px; background-color: #F8FAFC; font-family: Inter, Arial, sans-serif; color: #0B1F3B;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; overflow: hidden;">
        <tr>
            <td style="background-color: #0B1F3B; padding: 22px 28px; border-bottom: 4px solid #F4C542;">
                <div style="font-size: 20px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.02em;">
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
                    Solicitud para restablecer tu contraseña
                </h1>
                <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #0B1F3B;">
                    Hola <strong>{{ $userName }}</strong>, recibimos una solicitud para restablecer la contraseña de tu cuenta en <strong>OBRAVA.CL</strong>.
                </p>

                <table role="presentation" cellspacing="0" cellpadding="0" style="margin: 24px 0;">
                    <tr>
                        <td style="border-radius: 8px; background-color: #F4C542;">
                            <a href="{{ $resetUrl }}"
                               style="display: inline-block; padding: 12px 24px; font-size: 14px; font-weight: 800; color: #0B1F3B; text-decoration: none; border-radius: 8px;">
                                Crear nueva contraseña →
                            </a>
                        </td>
                    </tr>
                </table>

                <p style="margin: 0 0 12px; font-size: 13px; line-height: 1.6; color: #64748B;">
                    Por seguridad, este enlace expirará en <strong>{{ $expireMinutes }} minutos</strong>. Si tú no realizaste esta solicitud, puedes ignorar este correo y tu contraseña actual seguirá protegida.
                </p>

                <hr style="border: 0; border-top: 1px solid #CBD5E1; margin: 22px 0;">

                <p style="margin: 0; font-size: 11px; line-height: 1.5; color: #64748B; word-break: break-all;">
                    Si el botón no funciona en tu cliente de correo, copia y pega este enlace en tu navegador:<br>
                    <a href="{{ $resetUrl }}" style="color: #0B1F3B;">{{ $resetUrl }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC; border-top: 1px solid #CBD5E1; padding: 16px 28px; font-size: 11px; color: #64748B;">
                Este es un mensaje automático de seguridad enviado desde una casilla sin monitoreo de respuestas.
            </td>
        </tr>
    </table>
</body>
</html>
