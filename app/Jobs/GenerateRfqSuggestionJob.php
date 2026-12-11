<?php

namespace App\Jobs;

use App\Enums\RfqStatus;
use App\Models\Rfq;
use App\Services\Rfq\RfqSuggestionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Genera un borrador de respuesta para un RFQ. No emite cotización ni toca
 * precios: deja el borrador pendiente para el ejecutivo comercial.
 */
class GenerateRfqSuggestionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        private readonly int $rfqId,
    ) {}

    public function handle(RfqSuggestionService $service): void
    {
        if (! (bool) config('obrava.rfq_assistant.enabled', true)) {
            return;
        }

        $rfq = Rfq::query()->find($this->rfqId);

        if (! $rfq) {
            return;
        }

        if (in_array($rfq->status, [RfqStatus::Cotizada, RfqStatus::Cerrada, RfqStatus::Cancelada], true)) {
            return;
        }

        $service->generate($rfq);
    }
}
