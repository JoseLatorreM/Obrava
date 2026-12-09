<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConversation;
use App\Services\PublicQuote\PublicQuoteDraftStore;
use App\Services\PublicQuote\PublicQuoteService;
use App\Settings\SiteSettings;
use App\Support\PublicGuides;

/**
 * Cotización referencial por WhatsApp con precios públicos.
 *
 * No exige registro ni datos personales: entrega el resumen, el PDF y un enlace
 * opcional para registrar la empresa y acceder a descuentos.
 */
final class QuoteFlow
{
    public function __construct(
        private readonly PublicQuoteService $quotes,
        private readonly PublicQuoteDraftStore $store,
        private readonly SiteSettings $settings,
    ) {}

    public function start(WhatsAppConversation $conversation, string $text): string
    {
        $draft = $this->quotes->build($text);

        if ($draft === null) {
            return 'Con gusto te ayudo. Envíame el listado completo en un solo mensaje, '
                ."con cantidades y productos. Ejemplo:\n20 cascos dieléctricos\n10 pares de guantes anticorte\n\n"
                .'Con eso preparo una cotización referencial con precios públicos y te comparto el PDF.';
        }

        $this->store->share($draft);

        $taxRate = max(0, (int) $this->settings->tax_rate);
        $net = $draft->netSubtotal();
        $tax = $draft->tax($taxRate);
        $total = $draft->total($taxRate);
        $registration = PublicGuides::registrationCta();
        $pending = $draft->hasUnpricedLines() ? ' (no incluye líneas a confirmar)' : '';

        $lines = [];

        foreach (array_slice($draft->lines, 0, 12) as $line) {
            $quantity = $line->quantity !== null
                ? $line->quantity.' '.$line->unit
                : 'cantidad a confirmar';
            $price = $line->unitPrice !== null
                ? '$'.number_format($line->unitPrice, 0, ',', '.').' neto c/u'
                : 'precio a confirmar';

            $lines[] = "• {$line->description} — {$quantity} — {$price}";
        }

        return "Con gusto, te preparé una cotización referencial con precios públicos:\n\n"
            .implode("\n", $lines)."\n\n"
            .'Neto: $'.number_format($net, 0, ',', '.').' · IVA: $'.number_format($tax, 0, ',', '.')
            .' · Total: $'.number_format($total, 0, ',', '.').$pending."\n\n"
            .'PDF: '.route('cotizacion.publica.pdf', ['token' => $draft->token])."\n\n"
            .'Estos son precios públicos, sin descuentos. Si registras tu empresa accedes a 3%–10% de descuento: '
            .$registration['url'].'. Si prefieres no registrarte, no hay problema: puedes seguir cotizando con precios públicos.';
    }
}
