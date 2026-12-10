<?php

namespace App\Services\Ai\Mail;

use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Ai\Mail\Data\CampaignDraft;
use App\Support\AiJson;
use App\Support\AiStatus;
use Throwable;

/**
 * Redacta correos de campaña a partir de un brief.
 *
 * La IA escribe asunto, preheader y cuerpo; nunca fija precios, stock, plazos
 * ni descuentos. El HTML se limpia antes de devolverlo.
 */
final class CampaignCopywriter
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><ul><ol><li><a><h2><h3>';

    public function __construct(
        private readonly ChatCompletion $client,
    ) {}

    public function isAvailable(): bool
    {
        return AiStatus::enabled() && $this->client->isConfigured();
    }

    /**
     * @param  array{objetivo: string, publico: string, tono: string, cta: string, productos: string, notas: string}  $brief
     */
    public function write(array $brief, string $fromName = 'OBRAVA'): ?CampaignDraft
    {
        if (! $this->isAvailable()) {
            return null;
        }

        try {
            $completion = $this->client->complete([
                ['role' => 'system', 'content' => $this->systemPrompt($brief, $fromName)],
                ['role' => 'user', 'content' => $this->userPrompt($brief)],
            ], ['json' => true, 'temperature' => 0.7, 'max_tokens' => 1200]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        $data = AiJson::decodeObject($completion->content);

        if ($data === null) {
            return null;
        }

        $subject = trim((string) ($data['subject'] ?? ''));
        $html = $this->sanitize((string) ($data['body_html'] ?? ''));
        $text = trim((string) ($data['body_text'] ?? ''));

        if ($subject === '' || $html === '') {
            return null;
        }

        return new CampaignDraft(
            subject: mb_substr($subject, 0, 200),
            preheader: mb_substr(trim((string) ($data['preheader'] ?? '')), 0, 200),
            bodyHtml: $html,
            bodyText: $text !== '' ? $text : $this->toText($html),
        );
    }

    /**
     * @param  array<string, string>  $brief
     */
    private function systemPrompt(array $brief, string $fromName): string
    {
        $tone = $brief['tono'] ?: 'profesional';

        return <<<PROMPT
        Eres redactor de correos B2B de OBRAVA.CL, distribuidor de insumos industriales en Chile.
        Escribes para empresas: prevencionistas, jefes de bodega, compradores y gerentes de operaciones.
        Tono: {$tone}. Español de Chile, directo, sin adornos ni superlativos.

        Devuelve SOLO un objeto JSON con estas claves exactas:
        {"subject": "...", "preheader": "...", "body_html": "...", "body_text": "..."}

        Reglas obligatorias:
        - Asunto de máximo 60 caracteres. Preheader de máximo 90.
        - Cuerpo de máximo 180 palabras, con saludo, 2 o 3 párrafos cortos y un cierre.
        - NUNCA inventes precios, stock, plazos, certificaciones, marcas ni descuentos.
        - No uses urgencia falsa ("últimas unidades", "solo hoy", "no te lo pierdas").
        - No incluyas el pie legal, la dirección ni el enlace de baja: los agrega el sistema.
        - HTML simple: p, strong, em, ul, li, a, h2. Sin imágenes, sin estilos inline y sin tablas.
        - Un solo llamado a la acción.
        PROMPT;
    }

    /**
     * @param  array<string, string>  $brief
     */
    private function userPrompt(array $brief): string
    {
        $lines = [
            'Objetivo de la campaña: '.($brief['objetivo'] ?? 'novedad'),
            'Público: '.($brief['publico'] ?? 'empresas'),
            'Llamado a la acción: '.($brief['cta'] ?? 'cotizar'),
        ];

        if (trim((string) ($brief['productos'] ?? '')) !== '') {
            $lines[] = 'Productos o servicios a destacar: '.$brief['productos'];
        }

        if (trim((string) ($brief['notas'] ?? '')) !== '') {
            $lines[] = 'Indicaciones adicionales: '.$brief['notas'];
        }

        $lines[] = 'Remitente visible: OBRAVA.';

        return implode("\n", $lines);
    }

    private function sanitize(string $html): string
    {
        $clean = strip_tags($html, self::ALLOWED_TAGS);
        $clean = (string) preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/href\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', 'href="#"', $clean);

        return trim($clean);
    }

    private function toText(string $html): string
    {
        $text = preg_replace('/<\/(p|li|h2|h3)>/i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($text));
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
