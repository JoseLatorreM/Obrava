<?php

namespace App\Filament\Resources\TaxonomyProposalResource\Pages;

use App\Filament\Resources\TaxonomyProposalResource;
use App\Jobs\ProposeTaxonomyJob;
use App\Services\Taxonomy\TaxonomyProposalService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTaxonomyProposals extends ListRecords
{
    protected static string $resource = TaxonomyProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('propose')
                ->label('Proponer categorías')
                ->icon('heroicon-o-sparkles')
                ->requiresConfirmation()
                ->modalDescription('Se generarán propuestas pendientes para los productos que aún no tienen categoría V4.3. No se publica nada sin aprobación.')
                ->action(function (): void {
                    ProposeTaxonomyJob::dispatch();

                    Notification::make()
                        ->title('Propuestas de categoría en cola')
                        ->body('El avance aparecerá en esta bandeja.')
                        ->success()
                        ->send();
                }),
            Action::make('applyApproved')
                ->label('Aplicar aprobadas')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Se aplicarán solo las propuestas aprobadas sobre productos que todavía estén en cuarentena.')
                ->action(function (): void {
                    $result = app(TaxonomyProposalService::class)->applyApproved(0, auth()->user());

                    $notification = Notification::make()
                        ->title("{$result['applied']} categorías aplicadas");

                    if ($result['failed'] > 0) {
                        $notification->body("{$result['failed']} propuestas no se pudieron aplicar. Revisa los logs.")->warning();
                    } else {
                        $notification->success();
                    }

                    $notification->send();
                }),
        ];
    }
}
