<?php

namespace App\Console\Commands;

use App\Models\BravoQuote;
use App\Services\BravoQuote\BravoQuoteService;
use Illuminate\Console\Command;
use Throwable;

class SendBravoQuoteFollowUpsCommand extends Command
{
    protected $signature = 'obrava:send-quote-followups';

    protected $description = 'Envía el seguimiento de cotizaciones BRAVO y cierra las que completaron su secuencia';

    public function handle(BravoQuoteService $quotes): int
    {
        $sent = 0;
        $closed = 0;
        $failed = 0;

        BravoQuote::query()
            ->dueForFollowUp()
            ->orderBy('id')
            ->each(function (BravoQuote $quote) use ($quotes, &$sent, &$closed, &$failed): void {
                try {
                    if ($quote->follow_up_count >= 2) {
                        $quotes->close($quote, 'Seguimiento de 14 días completado sin respuesta.');
                        $closed++;

                        return;
                    }

                    $quotes->sendFollowUp($quote);
                    $sent++;
                } catch (Throwable $exception) {
                    $failed++;
                    report($exception);
                    $this->warn("No se pudo seguir {$quote->folio}: {$exception->getMessage()}");
                }
            });

        $this->info("Seguimientos enviados: {$sent}. Cerrados: {$closed}. Fallidos: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
