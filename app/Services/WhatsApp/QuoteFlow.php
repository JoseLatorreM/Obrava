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

    public function start(WhatsAppConversation $conversation, string $text, array $history = []): string
    {
        $draft = $this->quotes->build($this->source($text, $history));

        if ($draft === null) {
            return 'Mándame el listado completo en un solo mensaje, '
                ."con cantidades y productos. Ejemplo:\n20 cascos dieléctricos\n10 pares de guantes anticorte\n\n"
                .'Con eso armo la cotización referencial y te paso el PDF.';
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

        return "Listo, te armé la cotización referencial:\n\n"
            .implode("\n", $lines)."\n\n"
            .'Neto: $'.number_format($net, 0, ',', '.').' · IVA: $'.number_format($tax, 0, ',', '.')
            .' · Total: $'.number_format($total, 0, ',', '.').$pending."\n\n"
            .'PDF: '.route('cotizacion.publica.pdf', ['token' => $draft->token])."\n\n"
            .'Son precios públicos, sin descuentos, y no reservan stock. Si quieres descuentos de 3%–10%, registra la empresa acá: '
            .$registration['url'].'. Si no, no hay problema: seguimos con precios públicos.';
    }

    /**
     * Si el mensaje actual solo dice "cotiza", recupera los últimos mensajes
     * del usuario para no perder los productos que venía consultando.
     *
     * @param  list<array{role: string, content: string}>  $history
     */
    private function source(string $text, array $history): string
    {
        if (WhatsAppIntent::looksLikeRequirementList($text) || mb_strlen($text) > 40) {
            return $text;
        }

        $messages = [];

        foreach (array_reverse($history) as $message) {
            if (($message['role'] ?? '') !== 'user') {
                continue;
            }

            $content = trim((string) ($message['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            $messages[] = $content;

            if (count($messages) >= 3) {
                break;
            }
        }

        if ($messages === []) {
            return $text;
        }

        return trim(implode("\n", array_reverse($messages))."\n".$text);
    }
}
