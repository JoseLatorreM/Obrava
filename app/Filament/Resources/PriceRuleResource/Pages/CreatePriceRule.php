<?php

namespace App\Filament\Resources\PriceRuleResource\Pages;

use App\Filament\Resources\PriceRuleResource;
use App\Services\AuditLogger;
use Filament\Resources\Pages\CreateRecord;

class CreatePriceRule extends CreateRecord
{
    protected static string $resource = PriceRuleResource::class;

    protected function afterCreate(): void
    {
        app(AuditLogger::class)->log(
            eventType: 'price_rule.created',
            auditable: $this->record,
            after: $this->record->toArray(),
            reason: $this->record->change_reason,
            actorId: auth()->id(),
        );
    }
}
