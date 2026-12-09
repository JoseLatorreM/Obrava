<?php

namespace App\Services\WhatsApp;

use App\Models\Company;
use App\Models\WhatsAppConversation;
use App\Services\Ai\Chat\BravoDiscovery;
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
        $discovery = $this->rememberDiscovery($conversation, $body);
        $reply = $this->respond($conversation, $history, $body, $discovery);

        $this->reply($conversation, $reply, 'obrava-'.$conversation->id.'-'.$inbound->id);
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function respond(WhatsAppConversation $conversation, array $history, string $body, ?string $discovery = null): string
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
            return 'Dime el RUT de tu empresa (por ejemplo 76.123.456-0) y veo si ya tiene cuenta. '
                .'Por WhatsApp no puedo mostrar pedidos, cotizaciones ni facturas: eso se ve entrando a Mi empresa.';
        }

        if (WhatsAppIntent::wantsHuman($body)) {
            return $this->humanReply();
        }

        if (WhatsAppIntent::declinesQuote($body)) {
            return $this->aiReply($history, $body, $discovery);
        }

        if (preg_match('/\b(requerimiento|rfq|solicitud formal|orden de compra)\b/iu', $body) === 1) {
            return $this->rfq->start($conversation, $body);
        }

        if (WhatsAppIntent::wantsQuote($body) || WhatsAppIntent::looksLikeRequirementList($body)) {
            return $this->quote->start($conversation, $body, $history);
        }

        return $this->aiReply($history, $body, $discovery);
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function aiReply(array $history, string $body, ?string $discovery = null): string
    {
        try {
            $reply = trim($this->bravo->reply($history, $body, 'whatsapp', $discovery));

            return $reply !== '' ? $reply : $this->fallbackReply();
        } catch (Throwable $exception) {
            report($exception);

            return $this->fallbackReply();
        }
    }

    private function rememberDiscovery(WhatsAppConversation $conversation, string $body): ?string
    {
        $known = (array) ($conversation->contextData()['discovery'] ?? []);
        $fresh = BravoDiscovery::extract($body);

        if ($fresh !== []) {
            $known = BravoDiscovery::merge($known, $fresh);
            $conversation->mergeContext(['discovery' => $known]);
        }

        return BravoDiscovery::describe($known);
    }

    private function answerRut(string $rut): string
    {
        $company = Company::where('rut_norm', Rut::clean($rut))->first();

        if ($company === null) {
            return 'No veo una cuenta con el RUT '.Rut::format($rut).'. '
                .'Puedo registrar la empresa ahora: escribe REGISTRAR y te guío.';
        }

        return 'El RUT '.Rut::format($rut).' ya tiene cuenta o solicitud en OBRAVA. '
            .'Por acá no puedo mostrar datos de la cuenta. '
            .'Entra a '.route('login').' o pide que te invite el administrador de tu empresa.';
    }

    private function humanReply(): string
    {
        $email = $this->settings->contact_email ?: $this->settings->sales_email;

        return 'Te paso con el equipo comercial: '.$email.' · '.$this->settings->contact_phone
            .' · '.$this->settings->business_hours.'. '
            .'Si prefieres, registra la empresa en '.route('empresa.registro').'.';
    }

    private function mediaReply(): string
    {
        return 'Por acá solo leo texto. '
            .'Si necesitas mandar una planilla, Excel, CSV o PDF, usa este formulario: '
            .route('rfq.public.create').'.';
    }

    private function fallbackReply(): string
    {
        return 'Soy BRAVO. Te ayudo a cotizar con precios públicos, sin registrarte: '
            .'mándame el listado en un mensaje con cantidades y productos. '
            .'Si después quieres descuentos de 3%–10%, puedes registrar la empresa, pero no es obligatorio. '
            .'También te oriento en despacho, pagos y facturación.';
    }

    private function cancelRfq(WhatsAppConversation $conversation): string
    {
        $conversation->resetFlow();

        return 'Cancelé el requerimiento y no se registró nada. Si lo retomas, mándame el listado de nuevo.';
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
