<?php

namespace App\Filament\Resources\EmailListResource\Pages;

use App\Filament\Resources\EmailListResource;
use App\Models\EmailList;
use App\Services\Mail\ContactImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListEmailLists extends ListRecords
{
    protected static string $resource = EmailListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')
                ->label('Importar CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->schema([
                    Select::make('email_list_id')
                        ->label('Lista de destino')
                        ->options(fn (): array => EmailList::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('source')
                        ->label('Origen del consentimiento')
                        ->placeholder('lista de clientes 2025')
                        ->helperText('Queda registrado en cada contacto importado.')
                        ->required()
                        ->maxLength(160),
                    FileUpload::make('file')
                        ->label('Archivo CSV')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', '.csv'])
                        ->maxSize(10240)
                        ->visibility('private')
                        ->required(),
                ])
                ->action(function (array $data, ContactImporter $importer): void {
                    $storagePath = (string) $data['file'];
                    $path = Storage::disk('local')->path($storagePath);
                    $list = EmailList::findOrFail((int) $data['email_list_id']);

                    try {
                        $result = $importer->import($list, $path, (string) $data['source']);

                        Notification::make()
                            ->title('Importación terminada')
                            ->body($result->summary())
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('No se pudo importar')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($storagePath);
                    }
                }),
            CreateAction::make(),
        ];
    }
}
