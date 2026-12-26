<?php

namespace App\Livewire;

use App\Services\Ai\Chat\BravoChatService;
use App\Services\Ai\Rfq\Contracts\RfqLineInterpreter;
use App\Support\ConversationFreshness;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Throwable;

class BravoChat extends Component
{
    /** @var list<array{role: string, content: string, at: ?string}> */
    public array $messages = [];

    public string $draft = '';

    public bool $sending = false;

    public ?string $error = null;

    public function mount(BravoChatService $chat): void
    {
        $this->loadMessages($chat);
    }

    public function send(BravoChatService $chat): void
    {
        $this->validate([
            'draft' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $user = auth()->user();
        $company = $user?->activeCompany();
        $membership = $user?->activeMembership();

        abort_unless($user && $company && $membership, 403);

        $rateKey = 'bravo-chat:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $this->error = 'Has enviado muchos mensajes seguidos. Espera un minuto e inténtalo de nuevo.';

            return;
        }

        RateLimiter::hit($rateKey, 60);
        $this->sending = true;
        $this->error = null;

        try {
            $conversation = $chat->conversationFor($user, $company);
            $chat->send($conversation, $user, $company, $this->draft);

            $this->draft = '';
            $this->loadMessages($chat);
            $this->dispatch('bravo-message-added');
        } catch (Throwable $e) {
            report($e);
            $this->loadMessages($chat);
            $this->error = 'BRAVO no pudo responder ahora. Revisa tu conexión o intenta nuevamente en unos segundos.';
        } finally {
            $this->sending = false;
        }
    }

    public function clear(BravoChatService $chat): void
    {
        $user = auth()->user();
        $company = $user?->activeCompany();

        if (! $user || ! $company) {
            return;
        }

        $conversation = $chat->conversationFor($user, $company);
        $chat->clear($conversation);

        $this->messages = [];
        $this->error = null;
        $this->dispatch('bravo-message-added');
    }

    public function sendToQuoter(BravoChatService $chat, RfqLineInterpreter $interpreter): void
    {
        $user = auth()->user();
        $company = $user?->activeCompany();
        $membership = $user?->activeMembership();

        abort_unless($user && $company && $membership, 403);

        if (! $membership->role->canCreateRfq()) {
            $this->error = 'Tu rol actual no permite crear requerimientos.';

            return;
        }

        $conversation = $chat->conversationFor($user, $company);

        $transcript = $chat->messagesFor($conversation)
            ->filter(fn ($message): bool => trim($message->content) !== ''
                && (! $message->created_at || $message->created_at->gte(ConversationFreshness::cutoff())))
            ->slice(-10)
            ->map(fn ($message): string => ($message->role === 'user' ? 'USUARIO: ' : 'BRAVO: ').$message->content)
            ->implode("\n\n");

        if (trim($transcript) === '') {
            $this->error = 'Todavía no hay una conversación para convertir en requerimiento.';

            return;
        }

        $rateKey = 'bravo-quote:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $this->error = 'Has preparado demasiadas cotizaciones seguidas. Espera un minuto.';

            return;
        }

        RateLimiter::hit($rateKey, 60);
        $this->error = null;

        try {
            $lines = $interpreter->interpret($transcript, $company->business_name);

            if ($lines === []) {
                $this->error = 'No pude identificar productos en la conversación. Indícame cantidades y productos y vuelve a intentarlo.';

                return;
            }

            $draft = collect($lines)
                ->map(fn (array $line): string => $this->formatQuoteLine($line))
                ->filter()
                ->implode("\n");

            session()->put("bravo_quote_text_{$company->id}", $draft);

            $this->redirect(route('portal.cotizador'));
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No pude preparar el requerimiento. Intenta nuevamente o usa el Cotizador manual.';
        }
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function formatQuoteLine(array $line): string
    {
        $description = trim((string) ($line['description'] ?? ''));

        if ($description === '') {
            return '';
        }

        $quantity = max(1, (int) ($line['quantity'] ?? 1));
        $unit = trim((string) ($line['unit'] ?? 'unidad')) ?: 'unidad';
        $sku = trim((string) ($line['sku'] ?? ''));
        $brand = trim((string) ($line['brand'] ?? ''));
        $model = trim((string) ($line['model'] ?? ''));
        $specs = trim((string) ($line['specs'] ?? ''));

        $parts = [(string) $quantity, $unit];

        if ($sku !== '') {
            $parts[] = $sku;
        }

        $parts[] = $description;

        if ($brand !== '') {
            $parts[] = $brand;
        }

        if ($model !== '' && ! str_contains(mb_strtolower($description), mb_strtolower($model))) {
            $parts[] = $model;
        }

        if ($specs !== '' && ! str_contains(mb_strtolower($description), mb_strtolower($specs))) {
            $parts[] = $specs;
        }

        return trim(implode(' ', $parts));
    }

    public function useSuggestion(string $text): void
    {
        $this->draft = mb_substr($text, 0, 2000);
    }

    public function render(): View
    {
        return view('livewire.bravo-chat');
    }

    private function loadMessages(BravoChatService $chat): void
    {
        $user = auth()->user();
        $company = $user?->activeCompany();

        if (! $user || ! $company) {
            $this->messages = [];

            return;
        }

        $conversation = $chat->conversationFor($user, $company);

        $this->messages = $chat->messagesFor($conversation)
            ->map(fn ($item): array => [
                'role' => $item->role,
                'content' => $item->content,
                'at' => $item->created_at?->format('H:i'),
            ])
            ->all();
    }
}
