<?php

namespace App\Services\Ai\Chat;

use App\Enums\OrderStatus;
use App\Enums\ProductAvailability;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\User;
use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Services\Commercial\CommercialParameters;
use App\Support\AiStatus;
use App\Support\BravoPolicy;
use App\Support\BravoVoice;
use App\Support\ConversationFreshness;
use App\Support\TaxonomyV43;
use App\Support\SearchText;
use Illuminate\Support\Collection;

final class BravoChatService
{
    private const MAX_MESSAGE_LENGTH = 2000;

    public function __construct(
        private readonly ChatCompletion $client,
        private readonly BravoReplyService $replies,
        private readonly CommercialParameters $parameters,
        private readonly BravoPrompt $prompt,
        private readonly CatalogSearchService $catalogSearch,
    ) {}

    public function conversationFor(User $user, Company $company): AiConversation
    {
        return AiConversation::firstOrCreate(
            ['user_id' => $user->id, 'company_id' => $company->id],
            ['title' => 'Conversación con BRAVO'],
        );
    }

    /**
     * @return Collection<int, AiMessage>
     */
    public function messagesFor(AiConversation $conversation): Collection
    {
        $limit = max(4, (int) config('obrava.ai.chat_history', 16));

        return $conversation->messages()
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function send(AiConversation $conversation, User $user, Company $company, string $message): AiMessage
    {
        $message = trim($message);

        if ($message === '') {
            throw new \InvalidArgumentException('El mensaje no puede estar vacío.');
        }

        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            throw new \InvalidArgumentException('El mensaje supera el máximo de 2.000 caracteres.');
        }

        if (! AiStatus::enabled()) {
            throw AiUnavailableException::notConfigured();
        }

        if (! $this->client->isConfigured()) {
            throw AiUnavailableException::notConfigured();
        }

        $wasStale = ConversationFreshness::isStale($conversation->last_message_at);
        $isGreeting = ConversationFreshness::isGreeting($message);

        if ($wasStale) {
            $metadata = (array) $conversation->metadata;
            unset($metadata['discovery']);
            $conversation->update(['metadata' => $metadata === [] ? null : $metadata]);
            $conversation->refresh();
        }

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);

        $history = $isGreeting
            ? [['role' => 'user', 'content' => $message]]
            : $this->historyForModel($conversation)
                ->map(fn (AiMessage $item): array => [
                    'role' => $item->role,
                    'content' => $item->content,
                ])
                ->values()
                ->all();

        $discovery = $isGreeting ? null : $this->rememberDiscovery($conversation, $message);
        $context = $this->context($conversation, $user, $company, $message, $discovery, $isGreeting);
        $fallbackReply = BravoFallbackReplies::forChannel(BravoVoice::PORTAL);
        $result = $this->replies->reply(
            [
                ['role' => 'system', 'content' => $this->systemPrompt($context)],
                ...$history,
            ],
            $this->prompt->options(BravoVoice::PORTAL),
            BravoVoice::PORTAL,
            $context,
            static fn (string $reason): string => $fallbackReply,
        );
        $content = trim($result['content']);
        $content = $content !== '' ? $content : $fallbackReply;
        $completion = $result['completion'];

        $assistant = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $content,
            'metadata' => [
                'provider' => config('obrava.ai.provider', 'minimax'),
                'model' => $completion?->model ?? (string) config('obrava.ai.minimax.model'),
                'latency_ms' => $completion?->latencyMs,
                'usage' => $completion?->usage ?? [],
                'guard' => [
                    'retried' => $result['retried'],
                    'fallback_reason' => $result['fallback_reason'],
                ],
            ],
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'title' => $conversation->title ?: mb_substr($message, 0, 120),
        ]);

        return $assistant;
    }

    public function clear(AiConversation $conversation): void
    {
        $conversation->messages()->delete();

        $metadata = (array) $conversation->metadata;
        unset($metadata['discovery']);

        $conversation->update([
            'last_message_at' => null,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    private function systemPrompt(string $context): string
    {
        return $this->prompt->build(BravoVoice::PORTAL, BravoPolicy::conversational(), $context);
    }

    /**
     * @return Collection<int, AiMessage>
     */
    private function historyForModel(AiConversation $conversation): Collection
    {
        $limit = max(4, (int) config('obrava.ai.chat_history', 16));

        return $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->where('created_at', '>=', ConversationFreshness::cutoff())
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    private function rememberDiscovery(AiConversation $conversation, string $message): ?string
    {
        $metadata = (array) $conversation->metadata;
        $known = (array) ($metadata['discovery'] ?? []);
        $fresh = BravoDiscovery::extract($message);

        if ($fresh !== []) {
            $known = BravoDiscovery::merge($known, $fresh);
            $metadata['discovery'] = $known;
            $conversation->metadata = $metadata;
            $conversation->save();
        }

        return BravoDiscovery::describe($known);
    }

    private function context(
        AiConversation $conversation,
        User $user,
        Company $company,
        string $message,
        ?string $discovery = null,
        bool $isGreeting = false,
    ): string {
        $membership = $user->activeMembership();
        $canViewPrices = $user->canViewPrivatePrices();

        $lines = [
            'Empresa: '.$company->business_name,
            'RUT: '.$company->rut_display,
            'Región: '.$company->region,
            'Estado de la empresa: '.$company->status->label(),
            'Usuario: '.$user->name,
            'Rol en la empresa: '.($membership?->role->label() ?? 'Sin rol'),
            'Puede ver precios B2B: '.($canViewPrices ? 'sí' : 'no'),
            'RFQ de la empresa: '.Rfq::where('company_id', $company->id)->count(),
            'Cotizaciones de la empresa: '.Quote::where('company_id', $company->id)->count(),
            'Órdenes de la empresa: '.Order::where('company_id', $company->id)->count(),
            'Catálogo activo: '.Product::query()->where('is_active', true)->count().' productos en estas áreas: '
                .implode(', ', array_map(static fn (array $root): string => (string) $root['name'], TaxonomyV43::roots())).'.',
            'Taxonomía oficial: '.count(TaxonomyV43::roots()).' áreas, '.count(TaxonomyV43::subcategories()).' subcategorías y '.count(TaxonomyV43::families()).' familias.',
            'La lista de productos es una muestra de la búsqueda; si no aparece uno, no afirmes que no existe: pide nombre, SKU o marca, o deriva al Cotizador.',
            'Parámetros comerciales publicados:',
            $this->parameters->publicContext(),
        ];

        $lastOrders = Order::where('company_id', $company->id)
            ->latest()
            ->limit(3)
            ->get(['number', 'status', 'payment_status', 'total']);

        if ($lastOrders->isNotEmpty()) {
            $lines[] = 'Últimas órdenes:';
            foreach ($lastOrders as $order) {
                $detail = "- {$order->number} · {$order->status->label()} · pago: {$order->payment_status}";
                if ($canViewPrices) {
                    $detail .= ' · total: $'.number_format((int) $order->total, 0, ',', '.');
                }
                $lines[] = $detail;
            }
        }

        $pendingOrders = Order::where('company_id', $company->id)
            ->whereIn('status', [OrderStatus::PendienteValidacion, OrderStatus::PendientePago, OrderStatus::Confirmado])
            ->latest()
            ->limit(5)
            ->get(['number', 'status', 'payment_status', 'total']);

        if ($pendingOrders->isNotEmpty()) {
            $lines[] = 'Órdenes pendientes:';
            foreach ($pendingOrders as $order) {
                $detail = "- {$order->number} · {$order->status->label()} · pago: {$order->payment_status}";
                if ($canViewPrices) {
                    $detail .= ' · total: $'.number_format((int) $order->total, 0, ',', '.');
                }
                $lines[] = $detail;
            }
        } else {
            $lines[] = 'Órdenes pendientes: ninguna.';
        }

        if ($discovery !== null) {
            $lines[] = 'Datos ya conversados (no repreguntar; si no calzan, confirmar): '.$discovery;
        }

        $matches = $this->catalogMatches($message, $canViewPrices);

        if ($matches === [] && ! $isGreeting && SearchText::tokenGroups($message) === []) {
            // Seguimientos como "me puedes dar más opciones" no traen tema:
            // se recupera el último mensaje reciente del usuario que sí lo tenía.
            $previousMessages = $conversation->messages()
                ->where('role', 'user')
                ->where('created_at', '>=', ConversationFreshness::cutoff())
                ->orderByDesc('id')
                ->skip(1)
                ->limit(3)
                ->pluck('content');

            foreach ($previousMessages as $previousMessage) {
                $matches = $this->catalogMatches((string) $previousMessage, $canViewPrices);

                if ($matches !== []) {
                    break;
                }
            }
        }

        if ($matches !== []) {
            $lines[] = 'Productos del catálogo que podrían interesar:';
            foreach ($matches as $match) {
                $lines[] = $match;
            }
        } else {
            $lines[] = 'Sin coincidencias directas en catálogo para este mensaje.';
        }

        $hint = BravoPlaybook::hint($message, BravoVoice::PORTAL);

        if ($hint !== null) {
            $lines[] = 'ENFOQUE PARA ESTE MENSAJE:';
            $lines[] = $hint;
        }

        $lines[] = 'Conversación: ID '.$conversation->id.'. No hay acceso a otras empresas.';

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function catalogMatches(string $message, bool $canViewPrices): array
    {
        $products = collect();

        foreach (BravoRequestSegments::from($message) as $segment) {
            $products = $products->merge($this->catalogSearch->search($segment, new SearchOptions(
                limit: 8,
                minScore: 10,
            )));
        }

        if ($products->isEmpty()) {
            $products = $this->catalogSearch->search($message, new SearchOptions(
                limit: 12,
                minScore: 10,
            ));
        }

        $products = $products->unique('id')->take(12);

        return $products->map(function (Product $product) use ($canViewPrices): string {
            $line = "- {$product->name} (SKU {$product->obrava_sku}) · unidad: {$product->unit}";

            if ($canViewPrices && $product->price > 0) {
                $line .= ' · precio neto: $'.number_format((int) $product->price, 0, ',', '.');
            } else {
                $line .= ' · precio privado';
            }

            $availability = $product->availability ?? ProductAvailability::OnRequest;
            $line .= ' · disponibilidad: '.$availability->label();

            return $line;
        })->all();
    }
}
