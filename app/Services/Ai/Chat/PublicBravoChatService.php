<?php

namespace App\Services\Ai\Chat;

use App\Models\Product;
use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Catalog\RootCategoryVisibility;
use App\Services\Commercial\CommercialParameters;
use App\Services\PublicQuote\PublicCatalogResolver;
use App\Services\PublicQuote\PublicPrice;
use App\Settings\SiteSettings;
use App\Support\AiStatus;
use App\Support\BravoPolicy;
use App\Support\ConversationFreshness;
use App\Support\PublicGuides;
use App\Support\SearchText;
use App\Support\TaxonomyV43;
use Illuminate\Support\Collection;
use Throwable;

/**
 * BRAVO para visitantes de la landing.
 *
 * No tiene empresa ni usuario: solo usa información pública. Si la IA no está
 * disponible o falla, responde de forma determinística con las mismas guías.
 */
final class PublicBravoChatService
{
    private const MAX_MESSAGE_LENGTH = 1000;

    public function __construct(
        private readonly ChatCompletion $client,
        private readonly BravoReplyService $replies,
        private readonly CommercialParameters $parameters,
        private readonly PublicCatalogResolver $catalog,
        private readonly SiteSettings $settings,
        private readonly PublicPrice $publicPrice,
        private readonly BravoPrompt $prompt,
        private readonly RootCategoryVisibility $rootVisibility,
    ) {}

    public function isAvailable(): bool
    {
        return AiStatus::enabled() && $this->client->isConfigured();
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    public function reply(array $history, string $message, string $channel = 'web', ?string $discovery = null): string
    {
        return $this->replyWithProducts($history, $message, $channel, $discovery)->content;
    }

    /**
     * Igual que reply(), pero devuelve también los productos encontrados para
     * que el chat web pueda mostrarlos como tarjetas navegables.
     *
     * @param  list<array{role: string, content: string}>  $history
     */
    public function replyWithProducts(array $history, string $message, string $channel = 'web', ?string $discovery = null): PublicChatReply
    {
        $message = trim($message);

        if ($message === '') {
            return new PublicChatReply('Cuéntame qué necesitas cotizar o qué guía quieres revisar.');
        }

        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            $message = mb_substr($message, 0, self::MAX_MESSAGE_LENGTH);
        }

        $isGreeting = ConversationFreshness::isGreeting($message);
        $searchHistory = $isGreeting ? [] : $history;
        $search = $this->catalogSearch($message, $searchHistory);
        $matches = $search['products'];
        $productIds = $matches->take(8)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $fallback = $this->deterministicReply($message, $matches);

        if (! $this->isAvailable()) {
            return new PublicChatReply($fallback, $productIds, $search['query']);
        }

        try {
            $context = $this->context($message, $channel, $isGreeting ? null : $discovery, $matches);
            $result = $this->replies->reply(
                [
                    ['role' => 'system', 'content' => $this->systemPrompt($context, $channel)],
                    ...$this->sanitizeHistory($searchHistory, $isGreeting),
                    ['role' => 'user', 'content' => $message],
                ],
                $this->prompt->options($channel),
                $channel,
                $context,
                static fn (string $reason): string => $fallback,
            );
            $content = trim($result['content']);

            return new PublicChatReply(
                $content !== '' ? $content : $fallback,
                $productIds,
                $search['query'],
            );
        } catch (Throwable $exception) {
            report($exception);

            return new PublicChatReply($fallback, $productIds, $search['query']);
        }
    }

    private function systemPrompt(string $context, string $channel = 'web'): string
    {
        return $this->prompt->build($channel, BravoPolicy::public(), $context);
    }

    /**
     * @param  Collection<int, Product>  $matches
     */
    private function context(string $message, string $channel, ?string $discovery, Collection $matches): string
    {
        $registration = PublicGuides::registrationCta();

        $lines = [
            'Guías públicas de OBRAVA:',
            PublicGuides::promptContext(),
            '',
            'Condiciones comerciales públicas:',
            $this->parameters->publicContext(includeStatus: false),
            '',
            'Registro de empresa:',
            '- Los precios del catálogo son netos de referencia y debes sumar IVA.',
            '- '.$this->parameters->publicRegistrationBenefit(),
            "- Acción disponible: {$registration['label']}.",
            '',
            'Enlaces públicos:',
            '- Catálogo: '.route('catalogo'),
            '- Solicitar cotización o subir planilla: '.route('rfq.public.create'),
            '- '.$registration['label'].': '.$registration['url'],
            '',
            'Contacto comercial:',
            '- Dirección: '.$this->settings->address,
            "- Correo: {$this->settings->sales_email}",
            "- Teléfono: {$this->settings->contact_phone}",
            "- Horario: {$this->settings->business_hours}",
        ];

        $catalogTotal = \App\Models\Product::query()->where('is_active', true)->count();
        $visibleSlugs = $this->rootVisibility->visibleRootSlugs();
        $visibleRoots = array_filter(
            TaxonomyV43::roots(),
            static fn (array $root): bool => in_array((string) ($root['slug'] ?? ''), $visibleSlugs, true),
        );
        $areas = implode(', ', array_map(static fn (array $root): string => (string) $root['name'], $visibleRoots));
        $taxonomySummary = count(TaxonomyV43::roots()).' áreas, '
            .count(TaxonomyV43::subcategories()).' subcategorías y '
            .count(TaxonomyV43::families()).' familias';
        $lines[] = '';
        $lines[] = "Catálogo activo: {$catalogTotal} productos en ".count($visibleRoots)." áreas visibles: {$areas}.";
        $lines[] = "Taxonomía oficial: {$taxonomySummary}.";
        $lines[] = 'Beneficios B2B: '.$this->parameters->publicRegistrationBenefit();
        $lines[] = 'La lista de abajo es una muestra de la búsqueda automática. Si un producto no aparece, no afirmes que no existe: pide nombre, SKU o marca, o deriva al catálogo o al formulario de requerimiento.';

        if ($matches->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Productos del catálogo relacionados (revisa la lista completa):';

            foreach ($matches as $product) {
                $lines[] = $this->catalogLine($product);
            }

            $lines[] = '- Si el cliente pidió varios productos, responde por cada uno que aparezca en esta lista. No digas que no hay un producto cuando sí está listado.';
            $lines[] = '- La interfaz muestra hasta 8 productos como tarjetas con foto, precio y disponibilidad: no repitas sus datos técnicos, menciónalos por nombre y deja que el cliente abra la ficha.';
        } else {
            $lines[] = '';
            $lines[] = 'Sin coincidencias directas en catálogo para este mensaje. Ofrece buscar por otra descripción, código o marca, o enviar el listado completo.';
        }

        if ($channel === 'whatsapp') {
            $lines[] = '';
            $lines[] = 'Canal WhatsApp:';
            $lines[] = '- El visitante escribe desde un teléfono; no hay botones ni sesión iniciada.';
            $lines[] = '- Si quiere cotizar, pídele el listado completo en un solo mensaje con cantidades; luego debe confirmar antes de registrar el requerimiento.';
            $lines[] = '- Si quiere registrar su empresa, indícale que escriba REGISTRAR.';
            $lines[] = '- No solicites contraseñas, claves, datos de tarjeta ni documentos por WhatsApp.';
            $lines[] = '- Enviar planillas o PDFs: '.route('rfq.public.create');
        }

        if ($discovery !== null) {
            $lines[] = '';
            $lines[] = 'DATOS YA CONVERSADOS (no los vuelvas a preguntar; si no calzan, confírmalos):';
            $lines[] = $discovery;
        }

        $hint = BravoPlaybook::hint($message, $channel);

        if ($hint !== null) {
            $lines[] = '';
            $lines[] = 'ENFOQUE PARA ESTE MENSAJE:';
            $lines[] = $hint;
        }

        $lines[] = '';
        $lines[] = 'Canal público: no tienes acceso a datos de empresas. Si el visitante necesita sus órdenes, cotizaciones o facturas, debe entrar a Mi empresa.';

        return implode("\n", $lines);
    }

    private function catalogLine(Product $product): string
    {
        $availability = $this->catalog->hasStock($product)
            ? 'disponibilidad referencial'
            : 'sujeto a confirmación';

        $sku = $product->obrava_sku ?: ($product->sku ?: 'sin SKU');
        $gross = $this->publicPrice->gross($product);
        $price = $gross !== null
            ? '$'.number_format($gross, 0, ',', '.').' IVA incluido'
            : 'precio a confirmar';

        return "- {$product->name} (SKU {$sku}) · unidad: {$product->unit} · {$availability} · precio público: {$price}";
    }

    /**
     * @param  list<array{role: string, content: string, ts?: int|null}>  $history
     * @return list<array{role: string, content: string}>
     */
    private function sanitizeHistory(array $history, bool $ignoreAll = false): array
    {
        if ($ignoreAll) {
            return [];
        }

        $limit = max(2, (int) config('obrava.ai.public_chat.history', 12));
        $cutoff = ConversationFreshness::cutoff()->timestamp;

        return collect($history)
            ->filter(function (mixed $item) use ($cutoff): bool {
                if (! is_array($item)
                    || ! in_array($item['role'] ?? null, ['user', 'assistant'], true)
                    || trim((string) ($item['content'] ?? '')) === '') {
                    return false;
                }

                $ts = $item['ts'] ?? null;

                return ! is_numeric($ts) || (int) $ts >= $cutoff;
            })
            ->slice(-$limit)
            ->map(fn (array $item): array => [
                'role' => (string) $item['role'],
                'content' => mb_substr(trim((string) $item['content']), 0, 1500),
            ])
            ->values()
            ->all();
    }

    /**
     * Busca en el mensaje actual y, si no hay tema, recupera el último mensaje
     * del usuario que sí tenía palabras de catálogo (seguimientos como
     * "me puedes dar más opciones").
     *
     * @param  list<array{role: string, content: string}>  $history
     * @return array{query: string, products: Collection<int, Product>}
     */
    private function catalogSearch(string $message, array $history = []): array
    {
        if (SearchText::tokenGroups($message) !== []) {
            return [
                'query' => $message,
                'products' => $this->searchCatalog($message),
            ];
        }

        foreach (array_reverse($history) as $item) {
            if (($item['role'] ?? null) !== 'user') {
                continue;
            }

            $text = trim((string) ($item['content'] ?? ''));

            if ($text === '' || SearchText::tokenGroups($text) === []) {
                continue;
            }

            $matches = $this->searchCatalog($text);

            if ($matches->isNotEmpty()) {
                return ['query' => $text, 'products' => $matches];
            }
        }

        return ['query' => '', 'products' => collect()];
    }

    /**
     * Busca cada producto de una lista por separado y fusiona los resultados.
     *
     * @return Collection<int, Product>
     */
    private function searchCatalog(string $text): Collection
    {
        $products = collect();

        foreach (BravoRequestSegments::from($text) as $segment) {
            $products = $products->merge($this->catalog->search($segment, 10, 10));
        }

        if ($products->isEmpty()) {
            $products = $this->catalog->search($text, 30, 10);
        }

        return $this->distinctModels($products, 20);
    }

    /**
     * Evita que el chat muestre cuatro colores del mismo modelo: agrupa por
     * nombre base (sin color ni paréntesis) y devuelve hasta 4 modelos.
     *
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    private function distinctModels(Collection $products, int $limit = 4): Collection
    {
        $seen = [];
        $selected = collect();

        foreach ($products as $product) {
            $key = $this->modelKey((string) $product->name);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $selected->push($product);

            if ($selected->count() >= $limit) {
                break;
            }
        }

        return $selected;
    }

    private function modelKey(string $name): string
    {
        // Corta desde el primer paréntesis antes de normalizar: algunos títulos
        // vienen truncados y dejan una nota de disponibilidad sin cerrar.
        $normalized = preg_replace('/\(.*$/u', ' ', $name) ?? $name;
        $normalized = SearchText::normalize($normalized);
        $normalized = preg_replace(
            '/\b(amarillo|azul|blanco|negro|rojo|verde|gris|marron|naranjo|naranja|fluor|fluorescente|cafe|beige|morado|rosado|celeste|turquesa|dorado|plata|transparente|humo|camuflaje)\b/u',
            ' ',
            $normalized,
        ) ?? $normalized;

        // Tallas y medidas no convierten una variante en otro modelo.
        $normalized = preg_replace('/\b(talla|talle|size|numero|n[°º]?)\s*[a-z0-9.]+/u', ' ', $normalized) ?? $normalized;

        return trim((string) preg_replace('/\s+/', ' ', $normalized));
    }

    /**
     * @param  Collection<int, Product>  $matches
     */
    private function deterministicReply(string $message, Collection $matches): string
    {
        $text = mb_strtolower($message);

        $matches = $matches->take(3);

        if ($matches->isNotEmpty()) {
            $products = $matches
                ->map(fn (Product $product): string => $this->deterministicProductLine($product))
                ->implode("\n");

            return "Precios públicos con IVA, sin descuentos:\n{$products}\n\n"
                .$this->parameters->publicRegistrationBenefit()
                .' Si quieres, dime las cantidades y armamos la cotización referencial.';
        }

        $terms = collect(SearchText::tokenGroups($message))
            ->pluck('token')
            ->filter()
            ->take(4)
            ->implode(', ');

        if ($terms !== '') {
            return "No encontré coincidencias para «{$terms}» en esta búsqueda. "
                .'Puedo buscarlo por nombre, SKU o marca, o recibir tu listado completo en el formulario de cotización.';
        }

        if (preg_match('/\b(precio|precios|cuanto|cuánto|cuesta|valor|tarifa)\b/u', $text) === 1) {
            return 'Los precios del catálogo son netos de referencia: súmales IVA. '
                .$this->parameters->publicRegistrationBenefit()."\n\n"
                .'Dime qué producto buscas y lo vemos.';
        }

        $guide = $this->guessGuide($text);

        if ($guide !== null) {
            $steps = implode("\n", array_map(
                fn (string $step): string => '- '.$step,
                $guide['steps'],
            ));

            return "{$guide['title']}\n{$guide['summary']}\n\n{$steps}\n\n"
                .'Si quieres cotizar, escríbeme los productos y cantidades.';
        }

        if (preg_match('/\b(cotizar|cotizacion|cotización|necesito|comprar)\b/u', $text) === 1) {
            return 'Te armo la cotización referencial. '
                .'Dime productos y cantidades, por ejemplo: 20 cascos dieléctricos y 10 pares de guantes anticorte. '
                .'Después usas el botón Generar cotización.';
        }

        return 'Soy BRAVO. Te oriento en tres cosas: cómo comprar y cotizar, registro de empresa y descuentos, o despacho y facturación. '
            .'Si quieres una cotización, dime productos y cantidades.';
    }

    private function deterministicProductLine(Product $product): string
    {
        $sku = $product->obrava_sku ?: ($product->sku ?: 'sin SKU');
        $gross = $this->publicPrice->gross($product);
        $price = $gross !== null
            ? '$'.number_format($gross, 0, ',', '.').' IVA incluido'
            : 'precio a confirmar';

        return "- {$product->name} (SKU {$sku}) · {$price} · unidad: {$product->unit}";
    }

    /**
     * @return array{id: string, short: string, title: string, summary: string, steps: list<string>, cta_label: string, cta_route: string, keywords: list<string>}|null
     */
    private function guessGuide(string $text): ?array
    {
        $best = null;
        $bestScore = 0;

        foreach (PublicGuides::all() as $guide) {
            $score = 0;

            foreach ($guide['keywords'] as $keyword) {
                if (str_contains($text, $keyword)) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $best = $guide;
                $bestScore = $score;
            }
        }

        return $best;
    }
}
