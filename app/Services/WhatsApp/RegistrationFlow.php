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
            return $this->closedMessage();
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

        return "Te ayudo a registrar la empresa. Son 10 datos, uno por mensaje, y al final te paso un enlace para poner la contraseña y aceptar los términos.\n\n"
            .'Tratamos estos datos según la política de privacidad: '.route('legal.politicas')."\n\n"
            .'Si quieres parar, escribe CANCELAR en cualquier momento.'
            ."\n\n".$this->prompt('rut');
    }

    public function handle(WhatsAppConversation $conversation, string $text): string
    {
        if (! $this->enabled()) {
            $conversation->resetFlow();

            return $this->closedMessage();
        }

        $draft = $this->currentDraft($conversation);

        if ($draft === null) {
            $conversation->resetFlow();

            return 'Se perdió el avance del registro. Escribe REGISTRAR y partimos de nuevo.';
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

        return 'Listo, cancelé el registro y no se creó ninguna cuenta. Si lo retomas, escribe REGISTRAR.';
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

            return 'El RUT '.Rut::format($rut).' ya tiene cuenta o solicitud en OBRAVA. '
                .'Si eres de esa empresa, entra a '.route('login').' o pide que te invite el administrador.';
        }

        $draft->update([
            'rut_norm' => $rutNorm,
            'rut_display' => Rut::format($rut),
        ]);

        return $this->advance($conversation, 'business_name', 'Listo.');
    }

    private function handleField(WhatsAppConversation $conversation, CompanyRegistrationDraft $draft, string $step, string $text): string
    {
        if (! isset(self::STEPS[$step])) {
            $conversation->resetFlow();

            return 'Se me perdió el registro. Escribe REGISTRAR y partimos de nuevo.';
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

                    return 'Me falta un dato para cerrar.'."\n\n".$this->prompt($field);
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

        return "Listo, tengo todo de {$draft->business_name}.\n\n"
            ."Confirma y define tu contraseña acá:\n{$url}\n\n"
            .'El enlace vence en '.$this->ttlHours().' horas. Al confirmar aceptas los términos y la política de privacidad de OBRAVA.CL.';
    }

    private function advance(WhatsAppConversation $conversation, string $step, string $prefix): string
    {
        $conversation->mergeContext(['step' => $step]);

        return $prefix."\n\n".$this->prompt($step);
    }

    private function prompt(string $step): string
    {
        return match ($step) {
            'rut' => '¿Cuál es el RUT de la empresa? Ejemplo: 76.123.456-0',
            'business_name' => '¿Cuál es la razón social?',
            'business_activity' => '¿A qué se dedica la empresa? Construcción, ingeniería, manufactura, lo que sea.',
            'contact_name' => '¿A nombre de quién queda la cuenta? Nombre y apellido.',
            'contact_position' => '¿Cuál es tu cargo? Por ejemplo jefe de compras o prevencionista.',
            'contact_email' => '¿A qué correo corporativo te escribimos?',
            'region' => '¿En qué región está la empresa?',
            'commune' => '¿Y la comuna?',
            'billing_address' => '¿Dirección de facturación?',
            'dispatch_address' => '¿La despachamos al mismo lugar? Si es así, escribe MISMA.',
            default => 'Sigamos con el registro.',
        };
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

    private function closedMessage(): string
    {
        return 'El registro está cerrado por ahora. Escríbenos a '
            .config('mail.from.address', 'contacto@obrava.cl').' y te habilitamos el acceso.';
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
