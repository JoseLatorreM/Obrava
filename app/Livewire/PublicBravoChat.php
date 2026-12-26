<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\Ai\Chat\PublicBravoChatService;
use App\Services\PublicQuote\PublicProductCardBuilder;
use App\Services\PublicQuote\PublicQuoteService;
use App\Support\AiStatus;
use App\Support\ConversationFreshness;
use App\Support\PublicGuides;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PublicBravoChat extends Component
{
    private const SESSION_KEY = 'public_bravo_chat_messages';

    private const MAX_STORED_MESSAGES = 20;

    /** @var list<array{role: string, content: string, product_ids?: list<int>, query?: string, at: ?string, ts?: ?int}> */
    #[Locked]
    public array $messages = [];

    public string $draft = '';

    public ?string $error = null;

    public string $mode = 'widget';

    public function mount(Request $request, string $mode = 'widget'): void
    {
        $this->mode = $mode === 'page' ? 'page' : 'widget';
        $this->ensureEnabled();

        $query = $request->query('q');

        if (is_string($query) && trim($query) !== '') {
            $this->draft = mb_substr(trim($query), 0, 1000);
        }

        $stored = session()->get(self::SESSION_KEY, []);
        $stored = is_array($stored)
            ? array_filter($stored, fn (mixed $item): bool => is_array($item)
                && in_array($item['role'] ?? null, ['user', 'assistant'], true)
                && isset($item['content']))
            : [];

        $this->messages = array_slice(array_values($stored), -self::MAX_STORED_MESSAGES);
    }

    #[On('bravo-prefill')]
    public function prefill(string $message): void
    {
        $this->ensureEnabled();
        $this->draft = mb_substr(trim($message), 0, 1000);
        $this->dispatch('open-bravo-chat');
    }

    public function send(PublicBravoChatService $chat): void
    {
        $this->ensureEnabled();

        $this->validate([
            'draft' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $this->error = null;
        $limit = max(5, (int) config('obrava.ai.public_chat.max_messages_per_minute', 20));
        $rateKey = $this->rateKey('message');

        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            $this->error = 'Has enviado muchos mensajes seguidos. Espera un minuto e inténtalo de nuevo.';

            return;
        }

        RateLimiter::hit($rateKey, 60);

        $message = trim($this->draft);
        $history = $this->historyForModel();

        $this->messages[] = [
            'role' => 'user',
            'content' => $message,
            'at' => now()->format('H:i'),
            'ts' => now()->timestamp,
        ];
        $this->draft = '';

        try {
            $reply = $chat->replyWithProducts($history, $message);

            $this->messages[] = [
                'role' => 'assistant',
                'content' => $reply->content,
                'product_ids' => $reply->productIds,
                'query' => $reply->query,
                'at' => now()->format('H:i'),
                'ts' => now()->timestamp,
            ];
        } catch (Throwable $exception) {
            report($exception);
            // El mensaje vuelve al compositor para que el usuario pueda reintentar
            // sin perder lo que escribió ni duplicar la burbuja en el hilo.
            array_pop($this->messages);
            $this->draft = $message;
            $this->error = 'BRAVO no pudo responder ahora. Revisa tu conexión e inténtalo de nuevo.';
        } finally {
            $this->persist();
            $this->dispatch('public-bravo-message');
        }
    }

    public function openGuide(string $id): void
    {
        $this->ensureEnabled();

        $guide = PublicGuides::find($id);

        if ($guide === null) {
            return;
        }

        $content = $guide['summary']."\n\n".implode("\n", array_map(
            fn (string $step): string => '• '.$step,
            $guide['steps'],
        ));

        $this->messages[] = [
            'role' => 'assistant',
            'content' => $guide['title']."\n".$content,
            'at' => now()->format('H:i'),
            'ts' => now()->timestamp,
        ];
        $this->error = null;
        $this->resetValidation();

        $this->persist();
        $this->dispatch('public-bravo-message');
    }

    public function generateQuote(PublicQuoteService $quotes): void
    {
        $this->ensureEnabled();

        $this->error = null;
        $transcript = $this->userTranscript();

        if ($transcript === '') {
            $this->error = 'Primero dime qué productos y cantidades necesitas. Ejemplo: 20 cascos dieléctricos y 10 pares de guantes anticorte.';

            return;
        }

        $limit = max(2, (int) config('obrava.ai.public_chat.max_quotes_per_minute', 6));
        $rateKey = $this->rateKey('quote');

        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            $this->error = 'Has generado demasiadas cotizaciones seguidas. Espera un minuto.';

            return;
        }

        RateLimiter::hit($rateKey, 60);

        try {
            $draft = $quotes->build($transcript);

            if ($draft === null) {
                $this->error = 'No pude identificar productos en la conversación. Indícame cantidades y productos y vuelve a intentarlo.';

                return;
            }

            $this->messages[] = [
                'role' => 'assistant',
                'content' => "Listo. Preparé la cotización referencial {$draft->folio()} con precios netos de referencia. "
                    .'Al registrar tu empresa accedes a condiciones B2B; los niveles superiores se evalúan según historial y aprobación comercial.',
                'at' => now()->format('H:i'),
                'ts' => now()->timestamp,
            ];

            $this->persist();
            $this->redirectRoute('cotizacion.publica.show', ['token' => $draft->token]);
        } catch (Throwable $exception) {
            report($exception);
            $this->error = 'No pude generar la cotización. Intenta nuevamente o envía tu listado desde el formulario.';
        }
    }

    public function clear(): void
    {
        $this->messages = [];
        $this->draft = '';
        $this->error = null;
        $this->resetValidation();

        session()->forget(self::SESSION_KEY);
        $this->dispatch('public-bravo-cleared');
    }

    public function render(): View
    {
        return view('livewire.public-bravo-chat', [
            'guides' => PublicGuides::all(),
            'registration' => PublicGuides::registrationCta(),
            'aiActive' => AiStatus::enabled(),
            'canQuote' => $this->userTranscript() !== '',
            'productCards' => $this->productCards(),
        ]);
    }

    /**
     * Tarjetas de los productos mencionados, indexadas por id. Se cargan una
     * sola vez por render para no consultar por cada mensaje del historial.
     *
     * @return array<int, array<string, mixed>>
     */
    private function productCards(): array
    {
        $ids = collect($this->messages)
            ->flatMap(fn (array $message): array => (array) ($message['product_ids'] ?? []))
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $products = Product::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->with([
                'images',
                'brand',
                'category.parent.parent',
                'publicAttributes',
                'offers' => fn ($query) => $query
                    ->where('is_active', true)
                    ->where('net_cost', '>', 0)
                    ->orderBy('moq')
                    ->orderBy('net_cost'),
            ])
            ->get();

        $builder = app(PublicProductCardBuilder::class);
        $cards = [];

        foreach ($products as $product) {
            $cards[(int) $product->id] = $builder->build($product);
        }

        return $cards;
    }

    private function historyForModel(): array
    {
        return collect($this->messages)
            ->filter(fn (array $item): bool => in_array($item['role'] ?? null, ['user', 'assistant'], true))
            ->map(fn (array $item): array => [
                'role' => (string) $item['role'],
                'content' => (string) $item['content'],
                'ts' => isset($item['ts']) && is_numeric($item['ts']) ? (int) $item['ts'] : null,
            ])
            ->values()
            ->all();
    }

    private function userTranscript(): string
    {
        $cutoff = ConversationFreshness::cutoff()->timestamp;

        return collect($this->messages)
            ->where('role', 'user')
            ->filter(fn (array $item): bool => ! isset($item['ts']) || ! is_numeric($item['ts']) || (int) $item['ts'] >= $cutoff)
            ->slice(-10)
            ->map(fn (array $item): string => trim((string) ($item['content'] ?? '')))
            ->filter()
            ->implode("\n");
    }

    private function persist(): void
    {
        session()->put(
            self::SESSION_KEY,
            array_slice($this->messages, -self::MAX_STORED_MESSAGES),
        );
    }

    private function rateKey(string $action): string
    {
        return 'public-bravo-'.$action.':'.sha1(session()->getId().'|'.request()->ip());
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('obrava.ai.public_chat.enabled', true), 404);
    }
}
