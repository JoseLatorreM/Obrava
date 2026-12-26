<?php

namespace App\Services\WhatsApp;

use App\Models\Company;
use App\Models\WhatsAppConversation;
use App\Services\Ai\Chat\BravoDiscovery;
use App\Services\Ai\Chat\PublicBravoChatService;
use App\Services\Ai\Vision\BravoImageInterpreter;
use App\Services\BravoQuote\BravoQuotePdfService;
use App\Services\Commercial\CommercialParameters;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Settings\SiteSettings;
use App\Support\ConversationFreshness;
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
        private readonly BravoImageInterpreter $images,
        private readonly SiteSettings $settings,
        private readonly CommercialParameters $parameters,
    ) {}

    public function handle(
        string $phone,
        string $chatId,
        string $body,
        string $type = 'text',
        ?string $messageId = null,
        ?string $contactName = null,
        ?string $mediaMimetype = null,
        ?int $mediaSizeBytes = null,
    ): void {
        if (! config('obrava.whatsapp.enabled', false)) {
            return;
        }

        $phone = Phone::digits($phone);

        if (! Phone::isValid($phone) || ! $this->withinRateLimit($phone)) {
            return;
        }

        $wasStale = $this->conversations->wasStale($phone);
        $conversation = $this->conversations->findOrCreate($phone, $chatId, $contactName);

        if ($wasStale) {
            $this->clearStaleConversation($conversation);
        }

        $body = trim($body);

        if ($mediaMimetype !== null && str_starts_with(mb_strtolower($mediaMimetype), 'image/')) {
            $inbound = $this->conversations->recordInbound(
                $conversation,
                $body !== '' ? $body : '[imagen]',
                $messageId,
                ['type' => $type, 'mimetype' => $mediaMimetype],
            );
            $discovery = $this->rememberDiscovery($conversation, $body);
            $reply = $this->answerImage($conversation, $body, $messageId, $mediaMimetype, $mediaSizeBytes, $discovery);
            $this->reply($conversation, $reply, 'obrava-'.$conversation->id.'-'.$inbound->id);

            return;
        }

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
        $isGreeting = ConversationFreshness::isGreeting($body);
        $effectiveHistory = $isGreeting ? [] : $history;
        $discovery = $isGreeting ? null : $this->rememberDiscovery($conversation, $body);
        $reply = $this->respond($conversation, $effectiveHistory, $body, $discovery);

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

        if (WhatsAppScopeGuard::isAutomatedReply($body)) {
            return '';
        }

        if (WhatsAppScopeGuard::isOutOfScope($body)) {
            return WhatsAppScopeGuard::outOfScopeReply();
        }

        if ($this->registration->isActive($conversation)) {
            if (WhatsAppIntent::looksLikeQuestion($body) && WhatsAppIntent::extractRut($body) === null) {
                $answer = $this->aiReply($history, $body, $discovery);

                return trim($answer."\n\n— Seguimos con el registro: necesito el RUT de la empresa. Si quieres dejarlo, escribe CANCELAR.");
            }

            return $this->registration->handle($conversation, $body);
        }

        if ($this->rfq->isActive($conversation)) {
            if (WhatsAppIntent::looksLikeQuestion($body)
                && ! WhatsAppIntent::isAffirmative($body)
                && ! WhatsAppIntent::isNegative($body)) {
                $answer = $this->aiReply($history, $body, $discovery);

                return trim($answer."\n\n— ¿Registro el requerimiento? Responde SÍ o NO.");
            }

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

        if (WhatsAppIntent::wantsQuote($body)
            || WhatsAppIntent::wantsQuotePdf($body)
            || WhatsAppIntent::looksLikeRequirementList($body)) {
            $result = $this->quote->start($conversation, $body, $history);

            if ($result->draft !== null) {
                $this->sendQuotePdf($conversation, $result->draft);
            }

            return $result->text;
        }

        return $this->aiReply($history, $body, $discovery);
    }

    private function sendQuotePdf(WhatsAppConversation $conversation, PublicQuoteDraft $draft): void
    {
        try {
            $pdf = app(BravoQuotePdfService::class)->make($draft)->output();
            $maxBytes = max(0, (int) config('obrava.whatsapp.media.max_bytes', 10 * 1024 * 1024));

            if ($pdf === '' || ($maxBytes > 0 && strlen($pdf) > $maxBytes)) {
                return;
            }

            $filename = "OBRAVA-cotizacion-{$draft->folio()}.pdf";

            $this->gateway->sendDocument(
                phone: $conversation->phone,
                content: $pdf,
                filename: $filename,
                mimetype: 'application/pdf',
                caption: "Cotización referencial {$draft->folio()} (PDF).",
                idempotencyKey: 'obrava-quote-pdf-'.$conversation->id.'-'.$draft->token,
                chatId: $conversation->chat_id,
            );

            $this->conversations->recordOutbound($conversation, "[PDF] {$filename}");
        } catch (Throwable $exception) {
            // El resumen de texto incluye el enlace al PDF como respaldo.
            report($exception);
        }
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
        return 'Por acá solo leo texto y fotos de productos. '
            .'Si necesitas mandar una planilla, Excel, CSV o PDF, usa este formulario: '
            .route('rfq.public.create').'.';
    }

    private function answerImage(
        WhatsAppConversation $conversation,
        string $caption,
        ?string $messageId,
        string $mimetype,
        ?int $sizeBytes,
        ?string $discovery,
    ): string {
        $enabled = (bool) config('obrava.whatsapp.media.enabled', true);

        if (! $enabled || ! $this->images->isAvailable()) {
            return $this->mediaReply();
        }

        if (! BravoImageInterpreter::supports($mimetype)) {
            return 'Ese formato no lo puedo leer. Mándame la foto en JPG o PNG.';
        }

        $maxBytes = max(0, (int) config('obrava.whatsapp.media.max_bytes', 10 * 1024 * 1024));

        if ($sizeBytes !== null && $maxBytes > 0 && $sizeBytes > $maxBytes) {
            return 'La foto pesa mucho para procesarla. Mándame una versión más liviana o escríbeme el producto.';
        }

        if ($messageId === null || $messageId === '') {
            return $this->mediaReply();
        }

        if (! $this->withinImageLimit($conversation->phone)) {
            return 'Me mandaste varias fotos seguidas y no alcanzo a revisarlas todas. '
                .'Mándame una más adelante o escríbeme el producto.';
        }

        $base64 = $this->gateway->downloadMedia((string) $conversation->chat_id, $messageId);

        if ($base64 === null) {
            return 'No pude abrir la foto. ¿Me la mandas de nuevo o me escribes el producto?';
        }

        $analysis = $this->images->analyze($base64, $mimetype, $caption);

        if ($analysis === null) {
            return $this->mediaReply();
        }

        if (! $analysis['es_producto']) {
            return 'No alcanzo a ver un insumo de faena en la foto. ¿Qué necesitas cotizar?';
        }

        if ($analysis['confianza'] < BravoImageInterpreter::MIN_CONFIDENCE) {
            return 'No alcanzo a identificar el producto: la foto está borrosa o la etiqueta no se lee. '
                .'¿Me mandas una más cerca, o me escribes la marca y el modelo?';
        }

        $history = $this->conversations->history($conversation);

        return $this->aiReply($history, $this->imageMessage($analysis, $caption), $discovery);
    }

    /**
     * @param  array{es_producto: bool, descripcion: string, texto_leido: ?string, confianza: int}  $analysis
     */
    private function imageMessage(array $analysis, string $caption): string
    {
        $message = '[El cliente envió una foto] '.$analysis['descripcion'];

        if ($analysis['texto_leido'] !== null) {
            $message .= ' Texto visible en la etiqueta: "'.$analysis['texto_leido'].'".';
        }

        $message .= ' Confianza de la identificación: '.$analysis['confianza'].'%.';

        $caption = trim($caption);

        if ($caption !== '') {
            $message .= ' Además escribió: "'.mb_substr($caption, 0, 300).'".';
        }

        return $message;
    }

    private function withinImageLimit(string $phone): bool
    {
        $limit = max(1, (int) config('obrava.whatsapp.media.max_per_hour', 6));
        $key = 'whatsapp-images:'.$phone.':'.now()->format('YmdH');

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return false;
        }

        RateLimiter::hit($key, 3600);

        return true;
    }

    private function fallbackReply(): string
    {
        return 'Soy BRAVO. Te ayudo a cotizar con precios públicos, sin registrarte: '
            .'mándame el listado en un mensaje con cantidades y productos. '
            .$this->parameters->publicRegistrationBenefit().' '
            .'También te oriento en despacho, pagos y facturación.';
    }

    private function clearStaleConversation(WhatsAppConversation $conversation): void
    {
        $conversation->state = 'idle';
        $conversation->context = null;
        $conversation->save();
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
