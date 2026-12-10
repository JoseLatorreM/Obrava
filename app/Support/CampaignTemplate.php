<?php

namespace App\Support;

/**
 * Plantilla base del cuerpo de una campaña.
 *
 * HTML de correo: tablas y estilos inline, sin <style>, para que Gmail y
 * Outlook lo respeten. No incluye el pie legal ni la baja: los agrega
 * CampaignMail al enviar.
 */
final class CampaignTemplate
{
    public static function bodyHtml(): string
    {
        return <<<'HTML'
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F8FAFC;padding:24px 0;font-family:Arial,Helvetica,sans-serif;">
            <tr>
                <td align="center" style="padding:0 12px;">
                    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">
                        <tr>
                            <td style="background:#0B1F3B;padding:20px 28px;">
                                <span style="color:#FFFFFF;font-size:18px;font-weight:bold;letter-spacing:2px;">OBRAVA</span>
                                <span style="color:#F4C542;font-size:11px;font-weight:bold;letter-spacing:1px;">&nbsp;&nbsp;ABASTECIMIENTO INDUSTRIAL B2B</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:28px;">
                                <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#0B1F3B;">Repón tus insumos sin detener la faena</h1>

                                <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#334155;">Hola,</p>

                                <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#334155;">
                                    Un pedido que llega tarde detiene cuadrillas y atrasa la obra. En OBRAVA
                                    consolidamos EPP, ferretería y aseo industrial en un solo proveedor, con
                                    stock validado y despacho a todo Chile.
                                </p>

                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
                                    <tr>
                                        <td style="background:#F8FAFC;border-left:4px solid #F4C542;padding:14px 16px;">
                                            <p style="margin:0 0 6px;font-size:14px;font-weight:bold;color:#0B1F3B;">Casco dieléctrico Clase E</p>
                                            <p style="margin:0;font-size:13px;line-height:1.5;color:#475569;">
                                                Protección para trabajo en tensión hasta 20 kV, con arnés de ajuste
                                                rápido y certificación vigente.
                                            </p>
                                        </td>
                                    </tr>
                                </table>

                                <ul style="margin:0 0 22px;padding-left:18px;font-size:14px;line-height:1.7;color:#334155;">
                                    <li>Un solo proveedor para EPP, ferretería y aseo.</li>
                                    <li>Condiciones y precios por volumen para empresas.</li>
                                    <li>Factura y guía de despacho disponibles en el portal.</li>
                                </ul>

                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
                                    <tr>
                                        <td style="background:#F4C542;border-radius:8px;">
                                            <a href="https://obrava.cl/solicitar-cotizacion" style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:bold;color:#0B1F3B;text-decoration:none;">
                                                Cotizar ahora
                                            </a>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin:0;font-size:14px;line-height:1.6;color:#334155;">
                                    Quedo atento a tu lista de materiales.<br>
                                    <strong>Equipo comercial OBRAVA</strong><br>
                                    <a href="mailto:ventas@obrava.cl" style="color:#0B1F3B;">ventas@obrava.cl</a>
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        HTML;
    }

    public static function bodyText(): string
    {
        return <<<'TEXT'
        Repón tus insumos sin detener la faena

        Hola,

        Un pedido que llega tarde detiene cuadrillas y atrasa la obra. En OBRAVA consolidamos EPP, ferretería y aseo industrial en un solo proveedor, con stock validado y despacho a todo Chile.

        Destacado: casco dieléctrico Clase E, protección para trabajo en tensión hasta 20 kV, con arnés de ajuste rápido y certificación vigente.

        - Un solo proveedor para EPP, ferretería y aseo.
        - Condiciones y precios por volumen para empresas.
        - Factura y guía de despacho disponibles en el portal.

        Cotiza acá: https://obrava.cl/solicitar-cotizacion

        Quedo atento a tu lista de materiales.
        Equipo comercial OBRAVA
        ventas@obrava.cl
        TEXT;
    }
}
