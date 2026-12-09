<?php

namespace App\Services\WhatsApp;

use App\Models\Company;
use App\Models\WhatsAppConversation;
use App\Services\Ai\Chat\PublicBravoChatService;
use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Settings\SiteSettings;
use App\Support\Phone;
use App\Support\Rut;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Orquesta un mensaje entrante de WhatsApp: historial, flujos determinísticos,
 * consulta de RUT, respuestas de BRAVO y envío por OpenWA.
 */
final class WhatsAppInboundService
{
    private const MAX_INBOUND_CHARS = 1500;

    public function __construct(
        private readonly WhatsAppGateway $gateway,
        private readonly WhatsAppConversationService $conversations,
        private readonly RegistrationFlow $registration,
        private readonly RfqFlow $rfq,
        private readonly QuoteFlow $quote,
        private readonly PublicBravoChatService $bravo,
        private readonly SiteSettings $settings,
    ) {}

    public function handle(
        string $phone,
        string $chatId,
        string $body,
        string $type = 'text',
        ?string $messageId = null,
        ?string $contactName = null,
    ): void {
        if (! config('obrava.whatsapp.enabled', false)) {
            return;
        }

        $phone = Phone::digits($phone);

        if (! Phone::isValid($phone) || ! $this->withinRateLimit($phone)) {
            return;
        }

        $conversation = $this->conversations->findOrCreate($phone, $chatId, $contactName);
        $body = trim($body);

        if (! in_array($type, ['text', 'chat'], true) && $body === '') {
            $this->conversations->recordInbound($conversation, '[archivo '.$type.']', $messageId, ['type' => $type]);
            $this->reply($conversation, $this->mediaReply(), null);

            return;
        }

        if ($body === '') {
            return;
        }

        if (mb_strlen($body) > self::MAX_INBOUND_CHARS) {
            $body = mb_substr($body, 0, self::MAX_INBOUND_CHARS);
        }

        $history = $this->conversations->history($conversation);
        $inbound = $this->conversations->recordInbound($conversation, $body, $messageId, ['type' => $type]);
        $reply = $this->respond($conversation, $history, $body);

        $this->reply($conversation, $reply, 'obrava-'.$conversation->id.'-'.$inbound->id);
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function respond(WhatsAppConversation $conversation, array $history, string $body): string
    {
        if ($conversation->flow() !== null && WhatsAppIntent::isCancel($body)) {
            return $conversation->flow() === 'registration'
                ? $this->registration->cancel($conversation)
                : $this->cancelRfq($conversation);
        }

        if ($this->registration->isActive($conversation)) {
            return $this->registration->handle($conversation, $body);
        }

        if ($this->rfq->isActive($conversation)) {
            return $this->rfq->handle($conversation, $body);
        }

        if (WhatsAppIntent::wantsRegistration($body)) {
            return $this->registration->start($conversation, $body);
        }

        $rut = WhatsAppIntent::extractRut($body);

        if ($rut !== null && (mb_strlen($body) <= 30 || preg_match('/\brut\b/iu', $body) === 1)) {
            return $this->answerRut($rut);
        }

        if (WhatsAppIntent::wantsCompanyCheck($body)) {
            return 'Indícame el RUT de tu empresa (por ejemplo 76.123.456-0) y reviso si ya tiene cuenta en OBRAVA. '
                .'No puedo entregar pedidos, cotizaciones ni facturas por WhatsApp: esos datos se ven con sesión en Mi empresa.';
        }

        if (WhatsAppIntent::wantsHuman($body)) {
            return $this->humanReply();
        }

        if (WhatsAppIntent::declinesQuote($body)) {
            return $this->aiReply($history, $body);
        }

        if (preg_match('/\b(requerimiento|rfq|solicitud formal|orden de compra)\b/iu', $body) === 1) {
            return $this->rfq->start($conversation, $body);
        }

        if (WhatsAppIntent::wantsQuote($body) || WhatsAppIntent::looksLikeRequirementList($body)) {
            return $this->quote->start($conversation, $body, $history);
        }

        return $this->aiReply($history, $body);
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function aiReply(array $history, string $body): string
    {
        try {
            $reply = trim($this->bravo->reply($history, $body, 'whatsapp'));

            return $reply !== '' ? $reply : $this->fallbackReply();
        } catch (Throwable $exception) {
            report($exception);

            return $this->fallbackReply();
        }
    }

    private function answerRut(string $rut): string
    {
        $company = Company::where('rut_norm', Rut::clean($rut))->first();

        if ($company === null) {
            return 'No veo una cuenta con el RUT '.Rut::format($rut).'. '
                .'Puedo registrar la empresa ahora: escribe REGISTRAR y te guío paso a paso.';
        }

        return 'El RUT '.Rut::format($rut).' ya tiene una cuenta o solicitud en OBRAVA.CL. '
            .'Por este canal no puedo entregar datos de la cuenta. '
            .'Inicia sesión en '.route('login').' o pide una invitación al administrador de tu empresa.';
    }

    private function humanReply(): string
    {
        $email = $this->settings->contact_email ?: $this->settings->sales_email;

        return 'Te derivo con el equipo comercial: '.$email.' · '.$this->settings->contact_phone
            .' · '.$this->settings->business_hours.'. '
            .'También puedes registrar tu empresa en '.route('empresa.registro').'.';
    }

    private function mediaReply(): string
    {
        return 'Por ahora solo puedo leer mensajes de texto. '
            .'Si necesitas enviar una planilla, Excel, CSV o PDF, usa este formulario: '
            .route('rfq.public.create').'.';
    }

    private function fallbackReply(): string
    {
        return 'Hola, soy BRAVO, el asistente de OBRAVA. Con gusto te ayudo a cotizar con precios públicos, '
            .'sin necesidad de registrarte. Envíame el listado en un solo mensaje con cantidades y productos. '
            .'Si más adelante quieres acceder a descuentos de 3% a 10%, puedes registrar tu empresa, pero no es obligatorio. '
            .'También puedo orientarte en despacho, pagos y facturación.';
    }

    private function cancelRfq(WhatsAppConversation $conversation): string
    {
        $conversation->resetFlow();

        return 'Requerimiento cancelado. No se registró nada. Si quieres retomarlo, envíame el listado nuevamente.';
    }

    private function reply(WhatsAppConversation $conversation, string $text, ?string $idempotencyKey): void
    {
        $text = trim($text);

        if ($text === '') {
            return;
        }

        $text = mb_substr($text, 0, max(200, (int) config('obrava.whatsapp.max_reply_chars', 3500)));

        try {
            $this->gateway->sendText($conversation->phone, $text, $idempotencyKey, $conversation->chat_id);
            $this->conversations->recordOutbound($conversation, $text);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function withinRateLimit(string $phone): bool
    {
        $minuteKey = 'whatsapp-minute:'.$phone;
        $minuteLimit = max(5, (int) config('obrava.whatsapp.max_messages_per_minute', 20));

        if (RateLimiter::tooManyAttempts($minuteKey, $minuteLimit)) {
            return false;
        }

        RateLimiter::hit($minuteKey, 60);

        $dailyKey = 'whatsapp-daily:'.$phone.':'.now()->toDateString();
        $dailyLimit = max(20, (int) config('obrava.whatsapp.max_messages_per_day', 300));
        $count = (int) Cache::get($dailyKey, 0);

        if ($count >= $dailyLimit) {
            return false;
        }

        Cache::put($dailyKey, $count + 1, now()->endOfDay());

        return true;
    }
}
