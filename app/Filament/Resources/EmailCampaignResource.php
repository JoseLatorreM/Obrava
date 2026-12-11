<?php

namespace App\Filament\Resources;

use App\Enums\CampaignStatus;
use App\Enums\ContactStatus;
use App\Filament\Resources\EmailCampaignResource\Pages;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Services\Mail\NewsletterCadence;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class EmailCampaignResource extends Resource
{
    protected static ?string $model = EmailCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $modelLabel = 'Campaña';

    protected static ?string $pluralModelLabel = 'Campañas';

    protected static ?int $navigationSort = 2;

    public static function canEdit(Model $record): bool
    {
        return in_array($record->status, [CampaignStatus::Borrador, CampaignStatus::Programada], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nombre interno')
                ->required()
                ->maxLength(160),
            Select::make('email_list_id')
                ->label('Lista de destinatarios')
                ->relationship('emailList', 'name')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('subject')
                ->label('Asunto')
                ->required()
                ->maxLength(200)
                ->columnSpanFull(),
            TextInput::make('preheader')
                ->label('Preheader')
                ->maxLength(200)
                ->helperText('Texto que se ve junto al asunto en la bandeja.')
                ->columnSpanFull(),
            Textarea::make('body_html')
                ->label('Cuerpo HTML')
                ->rows(14)
                ->required()
                ->columnSpanFull()
                ->default(fn (): string => \App\Support\CampaignTemplate::bodyHtml())
                ->helperText('Viene con una plantilla base. Edítala o reemplázala completa.'),
            Textarea::make('body_text')
                ->label('Versión texto plano')
                ->rows(6)
                ->columnSpanFull()
                ->default(fn (): string => \App\Support\CampaignTemplate::bodyText())
                ->helperText('Opcional. Si queda vacía, se genera a partir del HTML.'),
            TextInput::make('from_name')
                ->label('Nombre del remitente')
                ->default('OBRAVA')
                ->maxLength(120),
            TextInput::make('from_email')
                ->label('Correo del remitente')
                ->default('ventas@obrava.cl')
                ->email()
                ->maxLength(254),
            TextInput::make('reply_to')
                ->label('Responder a')
                ->email()
                ->maxLength(254)
                ->placeholder('ventas@obrava.cl'),
            DateTimePicker::make('scheduled_at')
                ->label('Programar para')
                ->helperText('Si se deja vacío, sale en el próximo ciclo de 5 minutos.')
                ->seconds(false),
            FileUpload::make('attachment_path')
                ->label('Adjunto de la campaña (opcional)')
                ->disk('local')
                ->directory('campaigns')
                ->storeFileNamesIn('attachment_name')
                ->acceptedFileTypes([
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])
                ->maxSize(5120)
                ->visibility('private')
                ->helperText('Una sola imagen o documento, máximo 5 MB. Se envía en cada correo de la campaña.')
                ->columnSpanFull(),
            Hidden::make('attachment_name'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Campaña')->searchable(),
                TextColumn::make('emailList.name')->label('Lista')->placeholder('-'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (CampaignStatus $state): string => $state->label())
                    ->color(fn (CampaignStatus $state): string => $state->color()),
                TextColumn::make('sent_count')->label('Enviados')->alignRight(),
                TextColumn::make('total_recipients')->label('Destinatarios')->alignRight(),
                TextColumn::make('scheduled_at')->label('Programada')->dateTime('d/m/Y H:i')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('start')
                    ->label('Enviar')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Se despachará respetando el cupo diario de 90 correos.')
                    ->visible(fn (EmailCampaign $record): bool => in_array(
                        $record->status,
                        [CampaignStatus::Borrador, CampaignStatus::Pausada, CampaignStatus::Programada],
                        true,
                    ))
                    ->action(fn (EmailCampaign $record) => self::startSending($record)),
                Action::make('pause')
                    ->label('Pausar')
                    ->icon('heroicon-o-pause')
                    ->color('warning')
                    ->visible(fn (EmailCampaign $record): bool => $record->status === CampaignStatus::Enviando)
                    ->action(function (EmailCampaign $record): void {
                        $record->update(['status' => CampaignStatus::Pausada->value]);

                        Notification::make()->title('Campaña pausada')->warning()->send();
                    }),
            ]);
    }

    /**
     * Completa nombre, tipo y tamaño del adjunto a partir del archivo guardado.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withAttachmentMeta(array $data): array
    {
        $path = $data['attachment_path'] ?? null;

        if (is_array($path)) {
            $path = reset($path) ?: null;
        }

        if (! is_string($path) || $path === '') {
            $data['attachment_path'] = null;
            $data['attachment_name'] = null;
            $data['attachment_mime'] = null;
            $data['attachment_size'] = null;

            return $data;
        }

        $disk = Storage::disk('local');

        $data['attachment_path'] = $path;
        $data['attachment_name'] = is_string($data['attachment_name'] ?? null) && $data['attachment_name'] !== ''
            ? $data['attachment_name']
            : basename($path);
        $data['attachment_mime'] = $disk->mimeType($path) ?: 'application/octet-stream';
        $data['attachment_size'] = $disk->size($path) ?: null;

        return $data;
    }

    public static function startSending(EmailCampaign $campaign): void
    {
        $blocked = app(NewsletterCadence::class)->blockReason($campaign);

        if ($blocked !== null) {
            Notification::make()
                ->title('Envío mensual ya realizado')
                ->body($blocked)
                ->danger()
                ->send();

            return;
        }

        $recipients = $campaign->email_list_id === null
            ? 0
            : EmailContact::query()
                ->where('email_list_id', $campaign->email_list_id)
                ->where('status', ContactStatus::Suscrito->value)
                ->count();

        $scheduled = $campaign->scheduled_at !== null && $campaign->scheduled_at->isFuture();

        $campaign->update([
            'status' => $scheduled
                ? CampaignStatus::Programada->value
                : CampaignStatus::Enviando->value,
            'total_recipients' => $recipients,
        ]);

        Notification::make()
            ->title($scheduled ? 'Campaña programada' : 'Campaña en envío')
            ->body($scheduled
                ? 'Sale el '.$campaign->scheduled_at?->format('d/m/Y H:i')
                : $recipients.' destinatarios elegibles')
            ->success()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmailCampaigns::route('/'),
            'create' => Pages\CreateEmailCampaign::route('/create'),
            'edit' => Pages\EditEmailCampaign::route('/{record}/edit'),
        ];
    }
}
