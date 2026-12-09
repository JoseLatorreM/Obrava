<?php

namespace App\Services\WhatsApp;

use App\Models\Company;
use App\Models\CompanyRegistrationDraft;
use App\Models\WhatsAppConversation;
use App\Rules\ValidRut;
use App\Services\AuditLogger;
use App\Support\Phone;
use App\Support\Rut;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Registro B2B guiado por WhatsApp.
 *
 * Recoge y valida los datos uno a uno, guarda un borrador y entrega un enlace
 * firmado. La empresa no se crea hasta que la persona define su contraseña y
 * acepta los términos en la web.
 */
final class RegistrationFlow
{
    private const TOTAL_STEPS = 10;

    /** @var array<string, array{label: string, rules: list<string>}> */
    private const STEPS = [
        'business_name' => ['label' => 'razón social', 'rules' => ['required', 'string', 'min:2', 'max:255']],
        'business_activity' => ['label' => 'giro comercial', 'rules' => ['required', 'string', 'min:3', 'max:255']],
        'contact_name' => ['label' => 'nombre de la persona de contacto', 'rules' => ['required', 'string', 'min:3', 'max:255']],
        'contact_position' => ['label' => 'cargo', 'rules' => ['required', 'string', 'min:2', 'max:120']],
        'contact_email' => ['label' => 'correo corporativo', 'rules' => ['required', 'email', 'max:255', 'unique:users,email']],
        'region' => ['label' => 'región', 'rules' => ['required', 'string', 'min:2', 'max:60']],
        'commune' => ['label' => 'comuna', 'rules' => ['required', 'string', 'min:2', 'max:120']],
        'billing_address' => ['label' => 'dirección de facturación', 'rules' => ['required', 'string', 'min:5', 'max:500']],
        'dispatch_address' => ['label' => 'dirección de despacho', 'rules' => ['nullable', 'string', 'max:500']],
    ];

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function isActive(WhatsAppConversation $conversation): bool
    {
        return $conversation->flow() === 'registration';
    }

    public function start(WhatsAppConversation $conversation, ?string $initialText = null): string
    {
        if (! $this->enabled()) {
            return 'El registro abierto de empresas está temporalmente cerrado. '
                .'Escríbenos a '.config('mail.from.address', 'contacto@obrava.cl').' y te habilitamos el acceso.';
        }

        $draft = $this->createDraft($conversation);

        $conversation->state = 'registration';
        $conversation->mergeContext([
            'flow' => 'registration',
            'draft_id' => $draft->id,
            'step' => 'rut',
        ]);

        $rut = $initialText !== null ? WhatsAppIntent::extractRut($initialText) : null;

        if ($rut !== null) {
            return $this->handleRut($conversation, $draft, $rut);
        }

        return "Vamos a registrar tu empresa en OBRAVA. Te haré 10 preguntas y al final recibirás un enlace para definir tu contraseña y aceptar los términos.\n\n"
            .'Al continuar, trataremos estos datos para crear tu cuenta según la política de privacidad: '.route('legal.politicas')."\n\n"
            .'Puedes escribir CANCELAR en cualquier momento.'
            ."\n\n".$this->prompt('rut');
    }

    public function handle(WhatsAppConversation $conversation, string $text): string
    {
        if (! $this->enabled()) {
            $conversation->resetFlow();

            return 'El registro abierto de empresas está temporalmente cerrado. Contáctanos para habilitar tu cuenta.';
        }

        $draft = $this->currentDraft($conversation);

        if ($draft === null) {
            $conversation->resetFlow();

            return 'El registro expiró o se perdió el avance. Escribe REGISTRAR para comenzar de nuevo.';
        }

        $step = (string) ($conversation->contextData()['step'] ?? 'rut');

        return $step === 'rut'
            ? $this->handleRut($conversation, $draft, $text)
            : $this->handleField($conversation, $draft, $step, $text);
    }

    public function cancel(WhatsAppConversation $conversation): string
    {
        $draft = $this->currentDraft($conversation);

        if ($draft !== null) {
            $draft->update(['status' => CompanyRegistrationDraft::STATUS_EXPIRED]);
        }

        $conversation->resetFlow();

        return 'Registro cancelado. No se creó ninguna cuenta. Si quieres retomarlo, escribe REGISTRAR.';
    }

    private function handleRut(WhatsAppConversation $conversation, CompanyRegistrationDraft $draft, string $text): string
    {
        $rut = WhatsAppIntent::extractRut($text) ?? trim($text);

        try {
            Validator::make(['rut' => $rut], ['rut' => ['required', new ValidRut]])->validate();
        } catch (ValidationException $exception) {
            return $exception->validator->errors()->first('rut')."\n\n".$this->prompt('rut');
        }

        $rutNorm = Rut::clean($rut);

        if (Company::where('rut_norm', $rutNorm)->exists()) {
            $draft->update(['status' => CompanyRegistrationDraft::STATUS_EXPIRED, 'rut_norm' => $rutNorm]);
            $conversation->resetFlow();

            return 'El RUT '.Rut::format($rut).' ya tiene una cuenta o solicitud en OBRAVA.CL. '
                .'Si perteneces a esa empresa, inicia sesión en '.route('login').' o pide una invitación al administrador.';
        }

        $draft->update([
            'rut_norm' => $rutNorm,
            'rut_display' => Rut::format($rut),
        ]);

        return $this->advance($conversation, 'business_name', 'Perfecto.');
    }

    private function handleField(WhatsAppConversation $conversation, CompanyRegistrationDraft $draft, string $step, string $text): string
    {
        if (! isset(self::STEPS[$step])) {
            $conversation->resetFlow();

            return 'No pude continuar el registro. Escribe REGISTRAR para comenzar de nuevo.';
        }

        $value = trim($text);

        if ($step === 'contact_email') {
            $value = mb_strtolower($value);
        }

        if ($step === 'dispatch_address' && preg_match('/^(misma|mismo|igual|[ií]dem|no|ninguna|omitir|saltar)\b/iu', $value) === 1) {
            $value = (string) $draft->billing_address;
        }

        try {
            Validator::make(['value' => $value], ['value' => self::STEPS[$step]['rules']], [
                'value.unique' => 'Ese correo ya tiene una cuenta en OBRAVA.CL. Usa otro correo corporativo o inicia sesión.',
            ])->validate();
        } catch (ValidationException $exception) {
            return $exception->validator->errors()->first('value')."\n\n".$this->prompt($step);
        }

        $draft->update([$step => $value]);

        $next = $this->nextStep($step);

        if ($next === null) {
            return $this->complete($conversation, $draft);
        }

        return $this->advance($conversation, $next, 'Anotado.');
    }

    private function complete(WhatsAppConversation $conversation, CompanyRegistrationDraft $draft): string
    {
        if (trim((string) $draft->rut_norm) === '') {
            $conversation->mergeContext(['step' => 'rut']);

            return $this->prompt('rut');
        }

        if (! $draft->isComplete()) {
            foreach (array_keys(self::STEPS) as $field) {
                if (trim((string) $draft->{$field}) === '') {
                    $conversation->mergeContext(['step' => $field]);

                    return 'Falta un dato para terminar.'."\n\n".$this->prompt($field);
                }
            }
        }

        $draft->update([
            'status' => CompanyRegistrationDraft::STATUS_READY,
            'expires_at' => now()->addHours($this->ttlHours()),
        ]);

        $conversation->resetFlow();

        $this->audit->log(
            eventType: 'whatsapp.registration_drafted',
            auditable: $draft,
            after: ['rut_norm' => $draft->rut_norm, 'phone' => $draft->phone],
        );

        $url = route('empresa.registro.whatsapp', ['token' => $draft->token]);

        return "Listo, tengo todos los datos de {$draft->business_name}.\n\n"
            ."Confirma el registro y define tu contraseña aquí:\n{$url}\n\n"
            .'El enlace vence en '.$this->ttlHours().' horas. Al confirmar aceptas los términos y la política de privacidad de OBRAVA.CL.';
    }

    private function advance(WhatsAppConversation $conversation, string $step, string $prefix): string
    {
        $conversation->mergeContext(['step' => $step]);

        return $prefix."\n\n".$this->prompt($step);
    }

    private function prompt(string $step): string
    {
        $number = $this->stepNumber($step);

        $question = match ($step) {
            'rut' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Cuál es el RUT de la empresa? Ejemplo: 76.123.456-0',
            'business_name' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Cuál es la razón social?',
            'business_activity' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Cuál es el giro comercial? Ejemplo: construcción, ingeniería, manufactura.',
            'contact_name' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Nombre completo de la persona de contacto?',
            'contact_position' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Cuál es su cargo? Ejemplo: jefe de compras.',
            'contact_email' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Correo corporativo para la cuenta?',
            'region' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Región? Ejemplo: Región Metropolitana.',
            'commune' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Comuna?',
            'billing_address' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Dirección de facturación?',
            'dispatch_address' => "Paso {$number}/".self::TOTAL_STEPS.' — ¿Dirección de despacho? Si es la misma, escribe MISMA.',
            default => 'Continuemos con el registro.',
        };

        return $question;
    }

    private function stepNumber(string $step): int
    {
        $order = ['rut', ...array_keys(self::STEPS)];
        $index = array_search($step, $order, true);

        return $index === false ? 1 : $index + 1;
    }

    private function nextStep(string $step): ?string
    {
        $order = array_keys(self::STEPS);
        $index = array_search($step, $order, true);

        if ($index === false) {
            return $order[0] ?? null;
        }

        return $order[$index + 1] ?? null;
    }

    private function createDraft(WhatsAppConversation $conversation): CompanyRegistrationDraft
    {
        CompanyRegistrationDraft::where('phone', $conversation->phone)
            ->open()
            ->update(['status' => CompanyRegistrationDraft::STATUS_EXPIRED]);

        return CompanyRegistrationDraft::create([
            'token' => Str::random(64),
            'phone' => $conversation->phone,
            'chat_id' => $conversation->chat_id,
            'status' => CompanyRegistrationDraft::STATUS_PENDING,
            'contact_phone' => Phone::forDisplay($conversation->phone),
            'expires_at' => now()->addHours($this->ttlHours()),
        ]);
    }

    private function currentDraft(WhatsAppConversation $conversation): ?CompanyRegistrationDraft
    {
        $draftId = $conversation->contextData()['draft_id'] ?? null;

        if (! is_int($draftId) && ! is_string($draftId)) {
            return null;
        }

        $draft = CompanyRegistrationDraft::find((int) $draftId);

        if ($draft === null || $draft->phone !== $conversation->phone || ! $draft->isUsable()) {
            return null;
        }

        return $draft;
    }

    private function enabled(): bool
    {
        return (bool) config('obrava.whatsapp.enabled', false)
            && (bool) config('obrava.whatsapp.registration_enabled', true)
            && (bool) config('obrava.preview.company_registration_enabled', false);
    }

    private function ttlHours(): int
    {
        return max(1, (int) config('obrava.whatsapp.registration_ttl_hours', 48));
    }
}
