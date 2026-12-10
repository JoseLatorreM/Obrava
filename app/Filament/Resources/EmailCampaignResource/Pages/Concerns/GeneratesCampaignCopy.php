<?php

namespace App\Filament\Resources\EmailCampaignResource\Pages\Concerns;

use App\Services\Ai\Mail\CampaignCopywriter;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

trait GeneratesCampaignCopy
{
    protected function generateWithAiAction(): Action
    {
        return Action::make('generateWithAi')
            ->label('Generar con IA')
            ->icon('heroicon-o-sparkles')
            ->color('info')
            ->modalHeading('Generar borrador de campaña')
            ->modalDescription('La IA escribe asunto y cuerpo. Tú los revisas antes de enviar.')
            ->modalSubmitActionLabel('Generar')
            ->schema([
                Select::make('objetivo')
                    ->label('Objetivo')
                    ->options([
                        'promoción' => 'Promoción',
                        'novedad de catálogo' => 'Novedad de catálogo',
                        'reposición' => 'Reposición',
                        'recordatorio' => 'Recordatorio',
                    ])
                    ->default('novedad de catálogo')
                    ->required(),
                TextInput::make('publico')
                    ->label('Público')
                    ->placeholder('prevencionistas de construcción en la Región Metropolitana')
                    ->required()
                    ->maxLength(160),
                Select::make('tono')
                    ->label('Tono')
                    ->options([
                        'profesional' => 'Profesional',
                        'cercano' => 'Cercano',
                        'directo' => 'Directo',
                    ])
                    ->default('profesional')
                    ->required(),
                Select::make('cta')
                    ->label('Llamado a la acción')
                    ->options([
                        'ver el catálogo' => 'Ver el catálogo',
                        'cotizar' => 'Cotizar',
                        'hablar con un ejecutivo' => 'Hablar con un ejecutivo',
                    ])
                    ->default('cotizar')
                    ->required(),
                TextInput::make('productos')
                    ->label('Productos a destacar')
                    ->placeholder('cascos dieléctricos, guantes anticorte')
                    ->maxLength(200),
                Textarea::make('notas')
                    ->label('Indicaciones adicionales')
                    ->placeholder('mencionar despacho a regiones, no hablar de precios')
                    ->rows(3)
                    ->maxLength(500),
            ])
            ->action(function (array $data): void {
                $writer = app(CampaignCopywriter::class);

                if (! $writer->isAvailable()) {
                    Notification::make()
                        ->title('La IA no está disponible')
                        ->body('Revisa la configuración del asistente o el flag de IA.')
                        ->danger()
                        ->send();

                    return;
                }

                $draft = $writer->write([
                    'objetivo' => (string) $data['objetivo'],
                    'publico' => (string) $data['publico'],
                    'tono' => (string) $data['tono'],
                    'cta' => (string) $data['cta'],
                    'productos' => (string) ($data['productos'] ?? ''),
                    'notas' => (string) ($data['notas'] ?? ''),
                ]);

                if ($draft === null) {
                    Notification::make()
                        ->title('No se pudo generar el borrador')
                        ->body('Intenta de nuevo o escribe el texto a mano.')
                        ->danger()
                        ->send();

                    return;
                }

                $this->form->fill(array_merge($this->form->getState(), [
                    'subject' => $draft->subject,
                    'preheader' => $draft->preheader,
                    'body_html' => $draft->bodyHtml,
                    'body_text' => $draft->bodyText,
                ]));

                Notification::make()
                    ->title('Borrador generado')
                    ->body('Revisa el asunto y el cuerpo antes de guardar.')
                    ->success()
                    ->send();
            });
    }
}
