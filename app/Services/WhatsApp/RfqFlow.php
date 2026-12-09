<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConversation;
use App\Services\Rfq\RfqIntakeService;
use App\Support\Phone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Requerimiento (RFQ) creado desde WhatsApp, siempre con confirmación humana.
 *
 * La IA no crea requerimientos: el flujo guarda el listado, pide los datos de
 * contacto que falten y recién entonces llama a RfqIntakeService.
 */
final class RfqFlow
{
    private const MAX_TEXT_LENGTH = 2000;

    public function __construct(
        private readonly RfqIntakeService $intake,
    ) {}

    public function isActive(WhatsAppConversation $conversation): bool
    {
        return $conversation->flow() === 'rfq';
    }

    public function start(WhatsAppConversation $conversation, string $text): string
    {
        $text = trim($text);

        if (! WhatsAppIntent::looksLikeRequirementList($text)) {
            return 'Mándame el listado completo en un solo mensaje, '
                ."con cantidades y productos. Ejemplo:\n20 cascos dieléctricos\n10 pares de guantes anticorte\n\n"
                .'Lo reviso contigo y te confirmo antes de registrarlo.';
        }

        $this->remember($conversation, $text, 'confirm');

        return 'Recibí esto:'."\n".$this->excerpt($text)."\n\n"
            .'¿Lo registro como requerimiento? Responde SÍ o NO.';
    }

    public function handle(WhatsAppConversation $conversation, string $text): string
    {
        $await = (string) ($conversation->contextData()['await'] ?? '');

        return match ($await) {
            'confirm' => $this->handleConfirmation($conversation, $text),
            'name' => $this->handleName($conversation, $text),
            'email' => $this->handleEmail($conversation, $text),
            default => $this->restart($conversation),
        };
    }

    private function handleConfirmation(WhatsAppConversation $conversation, string $text): string
    {
        if (WhatsAppIntent::isAffirmative($text)) {
            return $this->askMissingContactData($conversation);
        }

        if (WhatsAppIntent::isNegative($text) || WhatsAppIntent::isCancel($text)) {
            $conversation->resetFlow();

            return 'Listo, no registré nada. Si lo retomas, mándame el listado de nuevo.';
        }

        return 'Responde SÍ si lo registro o NO si lo dejamos.';
    }

    private function handleName(WhatsAppConversation $conversation, string $text): string
    {
        try {
            Validator::make(['value' => trim($text)], ['value' => ['required', 'string', 'min:3', 'max:255']])->validate();
        } catch (ValidationException $exception) {
            return $exception->validator->errors()->first('value').' ¿Me repites el nombre completo?';
        }

        $conversation->mergeContext(['contact_name' => trim($text)]);

        return $this->askEmail($conversation);
    }

    private function handleEmail(WhatsAppConversation $conversation, string $text): string
    {
        $email = mb_strtolower(trim($text));

        try {
            Validator::make(['value' => $email], ['value' => ['required', 'email', 'max:255']])->validate();
        } catch (ValidationException $exception) {
            return $exception->validator->errors()->first('value').' Indícame un correo válido para mandarte la cotización.';
        }

        $conversation->mergeContext(['contact_email' => $email]);

        return $this->create($conversation);
    }

    private function askMissingContactData(WhatsAppConversation $conversation): string
    {
        $context = $conversation->contextData();

        if (trim((string) ($context['contact_name'] ?? '')) === '') {
            $conversation->mergeContext(['await' => 'name']);

            return '¿A nombre de quién queda el requerimiento? Nombre y apellido.';
        }

        if (trim((string) ($context['contact_email'] ?? '')) === '') {
            return $this->askEmail($conversation);
        }

        return $this->create($conversation);
    }

    private function askEmail(WhatsAppConversation $conversation): string
    {
        $conversation->mergeContext(['await' => 'email']);

        return '¿A qué correo te mando la cotización?';
    }

    private function create(WhatsAppConversation $conversation): string
    {
        $context = $conversation->contextData();
        $text = trim((string) ($context['rfq_text'] ?? ''));

        if ($text === '') {
            $conversation->resetFlow();

            return 'No encuentro el listado. Mándamelo de nuevo, por favor.';
        }

        try {
            $rfq = $this->intake->submit([
                'title' => Str::limit($text, 80),
                'raw_text' => $text,
                'contact_name' => (string) ($context['contact_name'] ?? 'Contacto WhatsApp'),
                'contact_email' => $context['contact_email'] ?? null,
                'contact_phone' => Phone::forDisplay($conversation->phone),
                'delivery_region' => 'RM',
                'source_channel' => 'whatsapp',
                'idempotency_key' => 'whatsapp:'.$conversation->id.':'.substr(sha1($text), 0, 24),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return 'No pude registrarlo ahora. Responde SÍ para reintentar o mándalo desde '.route('rfq.public.create').'.';
        }

        $conversation->resetFlow();

        return "Quedó el requerimiento {$rfq->folio}.\n\n"
            .'Un ejecutivo revisa stock, precios y despacho, y te manda la cotización al correo. '
            .'La cotización formal no reserva inventario hasta que la apruebes.';
    }

    private function restart(WhatsAppConversation $conversation): string
    {
        $conversation->resetFlow();

        return 'Mándame el listado completo en un solo mensaje, con cantidades y productos.';
    }

    private function remember(WhatsAppConversation $conversation, string $text, string $await): void
    {
        $conversation->state = 'rfq';
        $conversation->mergeContext([
            'flow' => 'rfq',
            'await' => $await,
            'rfq_text' => mb_substr($text, 0, self::MAX_TEXT_LENGTH),
        ]);
    }

    private function excerpt(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [$text];
        $lines = array_slice(array_filter(array_map('trim', $lines)), 0, 8);

        return implode("\n", $lines);
    }
}
