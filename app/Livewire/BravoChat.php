<?php

namespace App\Livewire;

use App\Services\Ai\Chat\BravoChatService;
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
