<?php

namespace App\Filament\Resources\EmailCampaignResource\Pages;

use App\Filament\Resources\EmailCampaignResource;
use App\Filament\Resources\EmailCampaignResource\Pages\Concerns\GeneratesCampaignCopy;
use Filament\Resources\Pages\CreateRecord;

class CreateEmailCampaign extends CreateRecord
{
    use GeneratesCampaignCopy;

    protected static string $resource = EmailCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->generateWithAiAction()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = EmailCampaignResource::withAttachmentMeta($data);
        $data['created_by'] = auth()->id();

        return $data;
    }
}
