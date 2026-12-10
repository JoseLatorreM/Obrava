<?php

namespace App\Filament\Pages;

use App\Enums\ThreadStatus;
use App\Models\EmailThread;
use App\Services\Mail\InboxSync;
use App\Services\Mail\ReplySender;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class Inbox extends Page
{
    use WithFileUploads;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Bandeja';

    protected static ?string $title = 'Bandeja de respuestas';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.inbox';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public string $search = '';

    public function mount(): void
    {
        $this->selectedThreadId = $this->threads()->first()?->id;
    }

    /**
     * @return Collection<int, EmailThread>
     */
    public function threads(): Collection
    {
        $search = trim($this->search);

        return EmailThread::query()
            ->with(['contact', 'campaign', 'messages'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';

                $query->where(function ($inner) use ($like): void {
                    $inner->where('subject', 'like', $like)
                        ->orWhereHas('contact', fn ($contact) => $contact->where('email', 'like', $like))
                        ->orWhereHas('messages', fn ($message) => $message->where('from_email', 'like', $like));
                });
            })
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
            'files' => ['array', 'max:3'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx'],
        ]);

        $stored = [];

        foreach ($this->files as $file) {
            $path = $file->store('replies', 'local');

            if (! is_string($path)) {
                continue;
            }

            $stored[] = [
                'path' => $path,
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];
        }

        try {
            app(ReplySender::class)->send($thread, $this->replyBody, $stored);
        } catch (Throwable $exception) {
            Notification::make()
                ->title('No se pudo enviar la respuesta')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->replyBody = '';
        $this->files = [];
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

    public function toggleThread(): void
    {
        $thread = $this->selectedThread();

        if ($thread === null) {
            return;
        }

        $thread->update([
            'status' => $thread->status === ThreadStatus::Abierto
                ? ThreadStatus::Cerrado->value
                : ThreadStatus::Abierto->value,
        ]);

        $this->dispatch('$refresh');
    }
}
