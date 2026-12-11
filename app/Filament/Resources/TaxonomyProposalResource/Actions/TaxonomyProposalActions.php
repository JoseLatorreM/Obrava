<?php

namespace App\Filament\Resources\TaxonomyProposalResource\Actions;

use App\Enums\TaxonomyProposalStatus;
use App\Models\TaxonomyProposal;
use App\Services\Taxonomy\TaxonomyProposalService;
use App\Support\TaxonomyV43;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\LazyCollection;
use Throwable;

final class TaxonomyProposalActions
{
    /**
     * @return list<Action>
     */
    public static function record(): array
    {
        return [
            Action::make('approve')
                ->label('Aprobar')
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (TaxonomyProposal $record): bool => $record->proposed_code !== null
                    && in_array($record->status, [TaxonomyProposalStatus::Pendiente, TaxonomyProposalStatus::Rechazada], true))
                ->requiresConfirmation()
                ->action(function (TaxonomyProposal $record): void {
                    try {
                        app(TaxonomyProposalService::class)->approve($record, auth()->user());
                        Notification::make()->title('Propuesta aprobada')->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('No se pudo aprobar')->body($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('reject')
                ->label('Rechazar')
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->visible(fn (TaxonomyProposal $record): bool => $record->status !== TaxonomyProposalStatus::Aplicada)
                ->schema([
                    Textarea::make('reason')->label('Motivo')->rows(2),
                ])
                ->action(function (TaxonomyProposal $record, array $data): void {
                    try {
                        app(TaxonomyProposalService::class)->reject($record, auth()->user(), $data['reason'] ?? null);
                        Notification::make()->title('Propuesta rechazada')->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('No se pudo rechazar')->body($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('correct')
                ->label('Corregir')
                ->icon('heroicon-o-pencil-square')
                ->schema([
                    Select::make('code')
                        ->label('Categoría V4.3')
                        ->options(fn (): array => self::taxonomyOptions())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (TaxonomyProposal $record, array $data): void {
                    try {
                        app(TaxonomyProposalService::class)->correct($record, (string) $data['code'], auth()->user());
                        Notification::make()->title('Propuesta corregida')->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('No se pudo corregir')->body($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('apply')
                ->label('Aplicar')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (TaxonomyProposal $record): bool => $record->status === TaxonomyProposalStatus::Aprobada)
                ->requiresConfirmation()
                ->action(function (TaxonomyProposal $record): void {
                    try {
                        app(TaxonomyProposalService::class)->apply($record, auth()->user());
                        Notification::make()->title('Categoría aplicada al producto')->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('No se pudo aplicar')->body($exception->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    /**
     * @return list<BulkAction>
     */
    public static function bulk(): array
    {
        return [
            BulkAction::make('approveSelected')
                ->label('Aprobar seleccionadas')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action(function (Collection|LazyCollection $records): void {
                    [$count, $failed] = self::runBulk($records, 'approve');
                    self::notify($count, $failed, 'aprobadas', 'aprobar');
                })
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('rejectSelected')
                ->label('Rechazar seleccionadas')
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (Collection|LazyCollection $records): void {
                    [$count, $failed] = self::runBulk($records, 'reject');
                    self::notify($count, $failed, 'rechazadas', 'rechazar');
                })
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('applySelected')
                ->label('Aplicar aprobadas')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->requiresConfirmation()
                ->action(function (Collection|LazyCollection $records): void {
                    [$count, $failed] = self::runBulk($records, 'apply');
                    self::notify($count, $failed, 'categorías aplicadas', 'aplicar');
                })
                ->deselectRecordsAfterCompletion(),
        ];
    }

    /**
     * @param  Collection<int, TaxonomyProposal>|LazyCollection<int, TaxonomyProposal>  $records
     * @return array{0: int, 1: int}
     */
    private static function runBulk(Collection|LazyCollection $records, string $operation): array
    {
        $count = 0;
        $failed = 0;
        $service = app(TaxonomyProposalService::class);

        foreach ($records as $record) {
            if ($operation === 'apply' && $record->status !== TaxonomyProposalStatus::Aprobada) {
                continue;
            }

            try {
                match ($operation) {
                    'apply' => $service->apply($record, auth()->user()),
                    'reject' => $service->reject($record, auth()->user()),
                    default => $service->approve($record, auth()->user()),
                };

                $count++;
            } catch (Throwable $exception) {
                $failed++;
                Log::warning("taxonomy.{$operation}_failed", [
                    'proposal_id' => $record->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [$count, $failed];
    }

    private static function notify(int $count, int $failed, string $done, string $action): void
    {
        $notification = Notification::make()->title("{$count} {$done}");

        if ($failed > 0) {
            $notification->body("{$failed} no se pudieron {$action}. Revisa los logs.")->warning();
        } else {
            $notification->success();
        }

        $notification->send();
    }

    /**
     * @return array<string, string>
     */
    private static function taxonomyOptions(): array
    {
        $options = [];

        foreach (TaxonomyV43::nodes() as $node) {
            if ((int) ($node['level'] ?? 0) < 2) {
                continue;
            }

            $options[(string) $node['code']] = (string) $node['path'];
        }

        asort($options);

        return $options;
    }
}
