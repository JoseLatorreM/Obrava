<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\SiiEmitter;
use App\Rules\ValidRut;
use App\Services\Sii\SiiCafRequestService;
use App\Services\Sii\SiiDteService;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;
use UnitEnum;

class ManageSiiSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Facturación SII';

    protected static ?string $navigationLabel = 'Emisor, Certificado y CAF';

    protected static ?string $title = 'Facturación Electrónica: Emisor, Certificado Digital y Folios CAF';

    protected string $view = 'filament.pages.manage-sii-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public string $cafDteType = '33';

    public string $cafQuantity = '50';

    public static function canAccess(): bool
    {
        return (bool) config('sii.enabled', false)
            && in_array(auth()->user()?->role, [UserRole::Admin, UserRole::Finanzas, UserRole::Supervisor], true);
    }

    public function mount(SiiDteService $sii): void
    {
        $emitter = $sii->activeEmitter();
        $this->cafQuantity = (string) config('sii.caf_request.default_folios', 50);

        $this->form->fill([
            'environment' => $emitter->environment,
            'rut_emisor' => $emitter->rut_emisor,
            'razon_social' => $emitter->razon_social,
            'giro' => $emitter->giro,
            'acteco' => $emitter->acteco,
            'direccion_origen' => $emitter->direccion_origen,
            'comuna_origen' => $emitter->comuna_origen,
            'ciudad_origen' => $emitter->ciudad_origen,
            'resolucion_fecha' => $emitter->resolucion_fecha?->format('Y-m-d'),
            'resolucion_numero' => $emitter->resolucion_numero,
            'auto_issue_on_payment' => $emitter->auto_issue_on_payment,
            'auto_send_to_sii' => $emitter->auto_send_to_sii,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Datos legales del contribuyente emisor (SII Chile)')
                    ->columns(3)
                    ->schema([
                        Select::make('environment')
                            ->label('Ambiente SII activo')
                            ->options([
                                'certificacion' => 'Certificación / Pruebas (maullin.sii.cl)',
                                'produccion' => 'Producción Oficial (palena.sii.cl)',
                            ])
                            ->required(),
                        TextInput::make('rut_emisor')
                            ->label('RUT Emisor (ej. 77123456-7)')
                            ->rules([new ValidRut])
                            ->required(),
                        TextInput::make('acteco')
                            ->label('Código ACTECO principal')
                            ->numeric()
                            ->required(),
                        TextInput::make('razon_social')
                            ->label('Razón Social SII')
                            ->maxLength(100)
                            ->required()
                            ->columnSpan(2),
                        TextInput::make('giro')
                            ->label('Giro tributario (máx. 80 caracteres)')
                            ->maxLength(80)
                            ->required(),
                        TextInput::make('direccion_origen')
                            ->label('Dirección casa matriz')
                            ->maxLength(70)
                            ->required(),
                        TextInput::make('comuna_origen')
                            ->label('Comuna')
                            ->maxLength(20)
                            ->required(),
                        TextInput::make('ciudad_origen')
                            ->label('Ciudad')
                            ->maxLength(20),
                        DatePicker::make('resolucion_fecha')
                            ->label('Fecha Resolución SII')
                            ->helperText('En certificación es la fecha de la postulación en sii.cl. En producción, la fecha de la resolución real.')
                            ->required(),
                        TextInput::make('resolucion_numero')
                            ->label('N° Resolución SII')
                            ->helperText('Certificación: 0. Producción: número real mayor a 0.')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),
                Section::make('Automatización tributaria y envío')
                    ->columns(2)
                    ->schema([
                        Toggle::make('auto_issue_on_payment')
                            ->label('Emitir DTE automáticamente al aprobar pago en Webpay Plus')
                            ->helperText('Requiere Certificado Digital vigente y folios CAF cargados.'),
                        Toggle::make('auto_send_to_sii')
                            ->label('Transmitir sobre EnvioDTE automáticamente al SII al emitir'),
                    ]),
                Section::make('Certificado Digital Tributario (.pfx / .p12 del Representante Legal)')
                    ->description('Se almacena cifrado en disco privado fuera de public/. Solo completa estos dos campos cuando quieras cargar o renovar la firma digital.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('pfx_temp_path')
                            ->label('Archivo Certificado (.pfx o .p12)')
                            ->disk('local')
                            ->directory('sii/temp_uploads')
                            // Laravel valida MIME reales, no extensiones. Algunos .pfx
                            // se detectan como application/octet-stream; el servicio
                            // igual valida el PKCS#12 y la contraseña con OpenSSL.
                            ->acceptedFileTypes([
                                'application/x-pkcs12',
                                'application/pkcs12',
                                'application/octet-stream',
                            ])
                            ->validationMessages([
                                'mimetypes' => 'El archivo debe ser un certificado .pfx o .p12 válido.',
                            ])
                            ->helperText('Si solo vas a cambiar el ambiente, deja este campo vacío: el certificado actual se conserva.')
                            ->maxSize(5120)
                            ->visibility('private'),
                        TextInput::make('pfx_password')
                            ->label('Contraseña del Certificado Digital')
                            ->password()
                            ->revealable(),
                    ]),
            ]);
    }

    public function save(SiiDteService $sii): void
    {
        $state = $this->form->getState();
        $emitter = $sii->activeEmitter();

        $emitter->update([
            'environment' => $state['environment'],
            'rut_emisor' => $sii->normalizeSiiRut((string) $state['rut_emisor']),
            'razon_social' => $state['razon_social'],
            'giro' => $state['giro'],
            'acteco' => (int) $state['acteco'],
            'direccion_origen' => $state['direccion_origen'],
            'comuna_origen' => $state['comuna_origen'],
            'ciudad_origen' => $state['ciudad_origen'] ?: $state['comuna_origen'],
            'resolucion_fecha' => $state['resolucion_fecha'],
            'resolucion_numero' => (int) $state['resolucion_numero'],
            'auto_issue_on_payment' => (bool) ($state['auto_issue_on_payment'] ?? false),
            'auto_send_to_sii' => (bool) ($state['auto_send_to_sii'] ?? false),
        ]);

        if (! empty($state['pfx_temp_path'])) {
            $tempPath = (string) $state['pfx_temp_path'];
            $password = (string) ($state['pfx_password'] ?? '');

            try {
                $binary = (string) Storage::disk('local')->get($tempPath);
                $sii->uploadCertificate($emitter, $binary, $password);
            } catch (\Throwable $e) {
                Storage::disk('local')->delete($tempPath);
                Notification::make()
                    ->title('Error al validar Certificado Digital')
                    ->body($e->getMessage())
                    ->danger()
                    ->send();

                return;
            }

            Storage::disk('local')->delete($tempPath);
        }

        Notification::make()
            ->title('Configuración tributaria SII guardada correctamente')
            ->success()
            ->send();
    }

    /**
     * @return array<int, array{type: int, label: string, remaining: int, can_request: bool, message: string}>
     */
    public function cafStatus(): array
    {
        return app(SiiCafRequestService::class)->status($this->emitter);
    }

    public function requestCaf(): void
    {
        $maximum = max(1, (int) config('sii.caf_request.max_folios', 200));

        $validator = Validator::make(
            ['dte_type' => $this->cafDteType, 'quantity' => $this->cafQuantity],
            [
                'dte_type' => ['required', 'integer', Rule::in(SiiCafRequestService::REQUESTABLE_TYPES)],
                'quantity' => ['required', 'integer', 'min:1', "max:{$maximum}"],
            ],
            [
                'dte_type.in' => 'Selecciona un tipo de documento válido.',
                'quantity.*' => "La cantidad de folios debe estar entre 1 y {$maximum}.",
            ],
        );

        if ($validator->fails()) {
            Notification::make()
                ->title('Revisa los datos de la solicitud')
                ->body((string) $validator->errors()->first())
                ->danger()
                ->send();

            return;
        }

        $data = $validator->validated();

        try {
            $caf = app(SiiCafRequestService::class)->request(
                (int) $data['dte_type'],
                (int) $data['quantity'],
                auth()->id(),
            );
        } catch (Throwable $exception) {
            Notification::make()
                ->title('No se pudo solicitar el CAF al SII')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $granted = ($caf->folio_hasta - $caf->folio_desde) + 1;
        $message = "Tipo {$caf->dte_type}: folios {$caf->folio_desde} al {$caf->folio_hasta}.";

        if ($granted < (int) $data['quantity']) {
            $message .= " El SII autorizó {$granted} de {$data['quantity']} folios solicitados.";
        }

        Notification::make()
            ->title('CAF solicitado y registrado')
            ->body($message)
            ->success()
            ->send();
    }

    public function getEmitterProperty(): SiiEmitter
    {
        return app(SiiDteService::class)->activeEmitter();
    }
}
