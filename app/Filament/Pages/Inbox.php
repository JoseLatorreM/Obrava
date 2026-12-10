<?php

namespace App\Filament\Pages;

use App\Enums\ThreadStatus;
use App\Models\EmailThread;
use App\Services\Mail\InboxSync;
use App\Services\Mail\ReplySender;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Throwable;
use UnitEnum;

class Inbox extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Bandeja';

    protected static ?string $title = 'Bandeja de respuestas';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.inbox';

    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    public function mount(): void
    {
        $this->selectedThreadId = $this->threads()->first()?->id;
    }

    /**
     * @return Collection<int, EmailThread>
     */
    public function threads(): Collection
    {
        return EmailThread::query()
            ->with(['contact', 'campaign'])
            ->orderByDesc('last_message_at')
            ->limit(60)
            ->get();
    }

    public function selectedThread(): ?EmailThread
    {
        if ($this->selectedThreadId === null) {
            return null;
        }

        return EmailThread::query()
            ->with(['contact', 'campaign', 'messages'])
            ->find($this->selectedThreadId);
    }

    public function selectThread(int $threadId): void
    {
        $this->selectedThreadId = $threadId;
        $this->replyBody = '';

        EmailThread::query()
            ->whereKey($threadId)
            ->where('unread_count', '>', 0)
            ->update(['unread_count' => 0]);
    }

    public function sendReply(): void
    {
        $thread = $this->selectedThread();

        if ($thread === null) {
            return;
        }

        $this->validate([
            'replyBody' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        try {
            app(ReplySender::class)->send($thread, $this->replyBody);
        } catch (Throwable $exception) {
            Notification::make()
                ->title('No se pudo enviar la respuesta')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->replyBody = '';
        $this->dispatch('$refresh');

        Notification::make()->title('Respuesta enviada')->success()->send();
    }

    public function syncNow(): void
    {
        try {
            $created = app(InboxSync::class)->sync();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('No se pudo leer el buzón')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->dispatch('$refresh');

        Notification::make()->title("Mensajes nuevos: {$created}")->success()->send();
    }

    public function closeThread(): void
    {
        $thread = $this->selectedThread();

        if ($thread === null) {
            return;
        }

        $thread->update(['status' => ThreadStatus::Cerrado->value]);
        $this->dispatch('$refresh');
    }
}
