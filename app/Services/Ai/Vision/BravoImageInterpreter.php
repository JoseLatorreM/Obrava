<?php

namespace App\Services\Ai\Vision;

use App\Services\Ai\Contracts\ChatCompletion;
use App\Support\AiJson;
use App\Support\AiStatus;

/**
 * Identifica un producto a partir de una foto.
 *
 * La IA solo describe y lee etiquetas: nunca fija precios, stock ni marcas que
 * no estén visibles. El texto que devuelve se usa después para buscar en el
 * catálogo real, que es la única fuente de precios.
 */
final class BravoImageInterpreter
{
    public const MIN_CONFIDENCE = 40;

    private const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private const SYSTEM = <<<'PROMPT'
    Eres un técnico de bodega de insumos industriales. Miras la foto y describes lo que ves, sin inventar.
    Responde SOLO un objeto JSON con estas claves:
    {"es_producto": true, "descripcion": "...", "tipo": "...", "atributos": ["..."], "marca": null, "modelo": null, "texto_leido": null, "confianza": 0}
    Reglas:
    - es_producto es false si la foto no muestra un producto de ferretería, EPP, trabajo en altura o aseo industrial.
    - descripcion: una frase concreta, con color, material y forma. Máximo 25 palabras.
    - tipo: el nombre comercial del producto ("casco de seguridad", "guante anticorte").
    - atributos: 3 a 6 características visibles.
    - marca y modelo solo si se leen en la foto; si no, null.
    - texto_leido: cualquier texto visible de etiqueta, SKU o norma; si no hay, null.
    - confianza: 0 a 100 según cuán seguro estás de la identificación.
    PROMPT;

    public function __construct(
        private readonly ChatCompletion $client,
    ) {}

    public static function supports(string $mimetype): bool
    {
        return in_array(mb_strtolower(trim($mimetype)), self::ALLOWED_TYPES, true);
    }

    public function isAvailable(): bool
    {
        return AiStatus::enabled() && $this->client->isConfigured();
    }

    /**
     * @return array{es_producto: bool, descripcion: string, texto_leido: ?string, confianza: int}|null
     */
    public function analyze(string $base64, string $mimetype, ?string $caption = null): ?array
    {
        if (! $this->isAvailable() || trim($base64) === '') {
            return null;
        }

        if (intdiv(strlen($base64), 4) * 3 > self::MAX_BYTES) {
            return null;
        }

        $instruction = 'Identifica el producto de esta foto.';
        $caption = trim((string) $caption);

        if ($caption !== '') {
            $instruction .= ' El cliente escribió: "'.mb_substr($caption, 0, 300).'".';
        }

        $completion = $this->client->complete([
            ['role' => 'system', 'content' => self::SYSTEM],
            ['role' => 'user', 'content' => [
                ['type' => 'text', 'text' => $instruction],
                ['type' => 'image_url', 'image_url' => [
                    'url' => 'data:'.$mimetype.';base64,'.$base64,
                    'detail' => 'low',
                ]],
            ]],
        ], ['json' => true, 'temperature' => 0.2, 'max_tokens' => 400]);

        $data = AiJson::decodeObject($completion->content);

        if ($data === null) {
            return null;
        }

        $description = trim((string) ($data['descripcion'] ?? ''));

        if ($description === '') {
            return null;
        }

        $atributos = is_array($data['atributos'] ?? null)
            ? array_filter(array_map('strval', $data['atributos']), fn (string $item): bool => trim($item) !== '')
            : [];

        if ($atributos !== []) {
            $description .= ' ('.implode(', ', array_slice($atributos, 0, 5)).')';
        }

        $brand = trim((string) ($data['marca'] ?? ''));
        $model = trim((string) ($data['modelo'] ?? ''));

        if ($brand !== '' || $model !== '') {
            $description .= ' Marca/modelo visible: '.trim($brand.' '.$model).'.';
        }

        $label = trim((string) ($data['texto_leido'] ?? ''));

        return [
            'es_producto' => (bool) ($data['es_producto'] ?? true),
            'descripcion' => mb_substr($description, 0, 400),
            'texto_leido' => $label !== '' ? mb_substr($label, 0, 200) : null,
            'confianza' => max(0, min(100, (int) ($data['confianza'] ?? 0))),
        ];
    }
}
