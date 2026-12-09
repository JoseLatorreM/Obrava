<?php

namespace App\Support;

/**
 * Base de conocimiento pública de BRAVO en la landing.
 *
 * Es la única fuente de verdad de las guías: la usan el prompt del asistente,
 * los accesos rápidos del chat y la página de cotización referencial.
 */
final class PublicGuides
{
    /**
     * @return list<array{
     *     id: string,
     *     short: string,
     *     title: string,
     *     summary: string,
     *     steps: list<string>,
     *     cta_label: string,
     *     cta_route: string,
     *     keywords: list<string>
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'comprar',
                'short' => 'Comprar',
                'title' => 'Cómo comprar y cotizar',
                'summary' => 'Busca en el catálogo, revisa precios netos y pide una cotización referencial.',
                'steps' => [
                    'Busca en el catálogo por categoría o con el buscador.',
                    'Los precios son netos de referencia: al final suma IVA.',
                    'Si no encuentras el producto, manda el listado en texto, Excel, CSV o PDF.',
                    'Al registrar la empresa accedes a descuentos y condiciones especiales.',
                    'La cotización formal vale 7 días y no reserva inventario.',
                ],
                'cta_label' => 'Cotizar ahora',
                'cta_route' => 'rfq.public.create',
                'keywords' => ['comprar', 'compra', 'cotizar', 'cotizacion', 'producto', 'catalogo', 'stock'],
            ],
            [
                'id' => 'registro',
                'short' => 'Registro B2B',
                'title' => 'Registro empresa y descuentos B2B',
                'summary' => 'Crea la cuenta de la empresa por RUT y accede a descuentos.',
                'steps' => [
                    'Registra la empresa con RUT y datos de contacto.',
                    'Verificamos la empresa y activamos la membresía.',
                    'Suma usuarios por departamento con permisos de compra.',
                    'Con la cuenta activa accedes a descuentos, precios preferentes y facturas.',
                ],
                'cta_label' => 'Crear cuenta empresa',
                'cta_route' => 'empresa.registro',
                'keywords' => ['registro', 'registrar', 'cuenta', 'empresa', 'rut', 'precio', 'precios', 'b2b', 'membresia'],
            ],
            [
                'id' => 'despacho',
                'short' => 'Despacho',
                'title' => 'Despacho, pagos y facturación',
                'summary' => 'El despacho se cotiza por zona; pagas por transferencia y descargas tus DTE.',
                'steps' => [
                    'El despacho se cobra según la zona de entrega; no hay gratuidad automática.',
                    'Las condiciones especiales las aprueba el equipo comercial.',
                    'Pagas por transferencia con comprobante; Webpay se habilita cuando la operación lo permita.',
                    'La factura, la guía de despacho y las notas de crédito se descargan del portal.',
                ],
                'cta_label' => 'Hablar con ventas',
                'cta_route' => 'contacto',
                'keywords' => ['despacho', 'entrega', 'envio', 'pago', 'transferencia', 'webpay', 'factura', 'dte', 'guia'],
            ],
        ];
    }

    /**
     * @return array{id: string, short: string, title: string, summary: string, steps: list<string>, cta_label: string, cta_route: string, keywords: list<string>}|null
     */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $guide) {
            if ($guide['id'] === $id) {
                return $guide;
            }
        }

        return null;
    }

    public static function promptContext(): string
    {
        $lines = [];

        foreach (self::all() as $guide) {
            $lines[] = "{$guide['title']}: {$guide['summary']}";

            foreach ($guide['steps'] as $step) {
                $lines[] = "- {$step}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * El registro puede estar cerrado en preview: en ese caso se deriva a contacto.
     *
     * @return array{label: string, url: string}
     */
    public static function registrationCta(): array
    {
        if (config('obrava.preview.company_registration_enabled', false)) {
            return [
                'label' => 'Crear cuenta empresa',
                'url' => route('empresa.registro'),
            ];
        }

        return [
            'label' => 'Solicitar acceso empresa',
            'url' => route('contacto'),
        ];
    }
}
