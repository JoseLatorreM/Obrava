<?php

namespace App\Console\Commands;

use App\Models\EmailMessage;
use App\Models\EmailThread;
use App\Services\Mail\InboxSync;
use Illuminate\Console\Command;

class FixInboxEncodingCommand extends Command
{
    protected $signature = 'obrava:fix-inbox-encoding';

    protected $description = 'Decodifica asuntos y remitentes MIME ya guardados en la bandeja';

    public function handle(InboxSync $inbox): int
    {
        $messages = 0;

        EmailMessage::query()
            ->where(function ($query): void {
                $query->where('subject', 'like', '%?=%')
                    ->orWhere('from_name', 'like', '%?=%');
            })
            ->chunkById(200, function ($rows) use ($inbox, &$messages): void {
                foreach ($rows as $row) {
                    $row->update([
                        'subject' => $inbox->decode((string) $row->subject),
                        'from_name' => $inbox->decode((string) $row->from_name) ?: null,
                    ]);

                    $messages++;
                }
            });

        $threads = 0;

        EmailThread::query()->chunkById(200, function ($rows) use ($inbox, &$threads): void {
            foreach ($rows as $thread) {
                $first = $thread->messages()->orderBy('id')->first();

                if ($first === null) {
                    continue;
                }

                $subject = $inbox->decode((string) $first->subject);
                $subject = preg_replace('/^\s*((re|fw|fwd|rv)\s*:\s*)+/i', '', $subject) ?? '';
                $subject = trim($subject) ?: '(sin asunto)';

                $thread->update(['subject' => mb_substr($subject, 0, 255)]);
                $threads++;
            }
        });

        $this->info("Mensajes corregidos: {$messages} · hilos actualizados: {$threads}");

        return self::SUCCESS;
    }
}
