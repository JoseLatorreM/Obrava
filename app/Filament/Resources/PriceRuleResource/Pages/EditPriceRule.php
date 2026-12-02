<?php

namespace App\Filament\Resources\PriceRuleResource\Pages;

use App\Filament\Resources\PriceRuleResource;
use App\Services\AuditLogger;
use Filament\Resources\Pages\EditRecord;

class EditPriceRule extends EditRecord
{
    protected static string $resource = PriceRuleResource::class;

    protected function afterSave(): void
    {
        app(AuditLogger::class)->log(
            eventType: 'price_rule.updated',
            auditable: $this->record,
            after: $this->record->toArray(),
            reason: $this->record->change_reason,
            actorId: auth()->id(),
        );
    }
}
