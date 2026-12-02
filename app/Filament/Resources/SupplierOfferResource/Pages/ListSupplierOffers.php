<?php

namespace App\Filament\Resources\SupplierOfferResource\Pages;

use App\Filament\Resources\SupplierOfferResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSupplierOffers extends ListRecords
{
    protected static string $resource = SupplierOfferResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
