<?php

namespace App\Filament\Resources\SiiCafResource\Pages;

use App\Filament\Resources\SiiCafResource;
use App\Services\Sii\SiiDteService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListSiiCafs extends ListRecords
{
    protected static string $resource = SiiCafResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadCaf')
                ->label('Subir archivo CAF (.xml) del SII')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->schema([
                    Select::make('environment')
                        ->label('Ambiente del CAF')
                        ->options([
                            'certificacion' => 'Certificación / Maullín',
                            'produccion' => 'Producción / Palena',
                        ])
                        ->default(fn (): string => app(SiiDteService::class)->activeEmitter()->environment)
                        ->required(),
                    FileUpload::make('caf_xml_file')
                        ->label('Archivo CAF descargado de sii.cl (.xml)')
                        ->disk('local')
                        ->directory('sii/temp_caf')
                        ->acceptedFileTypes(['application/xml', 'text/xml', '.xml'])
                        ->maxSize(5120)
                        ->visibility('private')
                        ->required(),
                ])
                ->action(function (array $data, SiiDteService $sii): void {
                    $path = (string) $data['caf_xml_file'];
                    try {
                        $xml = (string) Storage::disk('local')->get($path);
                        $caf = $sii->registerCafXml($xml, (string) $data['environment'], auth()->id());

                        Notification::make()
                            ->title("CAF DTE {$caf->dte_type} cargado ({$caf->folio_desde} al {$caf->folio_hasta})")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al procesar CAF XML')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($path);
                    }
                }),
        ];
    }
}
