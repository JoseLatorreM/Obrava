<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConversation;
use App\Services\Commercial\CommercialParameters;
use App\Services\PublicQuote\PublicQuoteDraftStore;
use App\Services\PublicQuote\PublicQuoteService;
use App\Services\WhatsApp\Data\QuoteFlowResult;
use App\Settings\SiteSettings;
use App\Support\ConversationFreshness;
use App\Support\ProductRequestText;
use App\Support\PublicGuides;

/**
 * Cotización referencial por WhatsApp con precios públicos.
 *
 * Solo emite PDF cuando todas las líneas están respaldadas por el texto del
 * cliente y resueltas en catálogo con cantidad confirmada.
 */
final class QuoteFlow
{
    public function __construct(
        private readonly PublicQuoteService $quotes,
        private readonly PublicQuoteDraftStore $store,
        private readonly SiteSettings $settings,
        private readonly CommercialParameters $parameters,
    ) {}

    public function start(WhatsAppConversation $conversation, string $text, array $history = []): QuoteFlowResult
    {
        $source = $this->source($text, $history);

        if (! ProductRequestText::hasProductTokens($source)) {
            return new QuoteFlowResult($this->askListReply());
        }

        $draft = $this->quotes->build($source, strictCatalog: true);

        if ($draft === null) {
            return new QuoteFlowResult('No pude confirmar todos los productos o cantidades de tu mensaje. Mándame el listado simple, por ejemplo: 20 cascos dieléctricos y 10 pares de guantes anticorte.');
        }

        $this->store->share($draft);

        $taxRate = max(0, (int) $this->settings->tax_rate);
        $net = $draft->netSubtotal();
        $tax = $draft->tax($taxRate);
        $total = $draft->total($taxRate);
        $registration = PublicGuides::registrationCta();

        $lines = [];

        foreach (array_slice($draft->lines, 0, 12) as $line) {
            $quantity = $line->quantity !== null
                ? $line->quantity.' '.$line->unit
                : 'cantidad a confirmar';
            $price = $line->unitPrice !== null
                ? '$'.number_format($line->unitPrice, 0, ',', '.').' neto c/u'
                : 'precio a confirmar';

            $lines[] = "{$line->description} — {$quantity} — {$price}";
        }

        $summary = "Listo, te armé la cotización referencial:\n\n"
            .implode("\n", $lines)."\n\n"
            .'Neto: $'.number_format($net, 0, ',', '.').' · IVA: $'.number_format($tax, 0, ',', '.')
            .' · Total: $'.number_format($total, 0, ',', '.')."\n\n"
            .'PDF: '.route('cotizacion.publica.pdf', ['token' => $draft->token])."\n\n"
            .'Son precios públicos, sin descuentos, y no reservan stock. '
            .$this->parameters->publicRegistrationBenefit().' Registra la empresa acá: '
            .$registration['url'].'. Si no, no hay problema: seguimos con precios públicos.';

        return new QuoteFlowResult($summary, $draft);
    }

    private function askListReply(): string
    {
        return 'Mándame el listado completo en un solo mensaje, '
            ."con cantidades y productos. Ejemplo:\n20 cascos dieléctricos\n10 pares de guantes anticorte\n\n"
            .'Con eso armo la cotización referencial y te paso el PDF.';
    }

    /**
     * Si el mensaje actual no trae un producto, recupera solo el último
     * mensaje reciente que sí lo mencionaba. Nunca mezcla temas antiguos ni
     * direcciones de entrega.
     *
     * @param  list<array{role?: string, content?: string, at?: string}>  $history
     */
    private function source(string $text, array $history): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        if (WhatsAppIntent::looksLikeRequirementList($text)
            || (ProductRequestText::hasProductTokens($text) && preg_match('/\d/', $text) === 1)) {
            return $text;
        }

        $recent = [];

        foreach (array_reverse($history) as $message) {
            if ($this->isStaleMessage($message)) {
                continue;
            }

            $content = trim((string) ($message['content'] ?? ''));

            if ($content === '' || ! ProductRequestText::hasProductTokens($content)) {
                continue;
            }

            $role = (string) ($message['role'] ?? '');

            if ($role === 'assistant' && preg_match('/(?:\$|OBR-|\bSKU\b)/iu', $content) !== 1) {
                continue;
            }

            if ($role !== 'assistant' && ! WhatsAppIntent::looksLikeRequirementList($content)) {
                continue;
            }

            $recent[] = $content;

            if (count($recent) >= 2) {
                break;
            }
        }

        if ($recent === []) {
            return $text;
        }

        return trim(implode("\n", array_reverse($recent))."\n".$text);
    }

    /**
     * @param  array{at?: string}  $message
     */
    private function isStaleMessage(array $message): bool
    {
        $at = $message['at'] ?? null;

        if (! is_string($at) || trim($at) === '') {
            return false;
        }

        $timestamp = strtotime($at);

        return $timestamp !== false && $timestamp < ConversationFreshness::cutoff()->timestamp;
    }
}
