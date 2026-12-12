<?php

namespace App\Http\Controllers;

use App\Enums\CompanyMemberRole;
use App\Rules\ValidRut;
use App\Models\Rfq;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Commercial\CommercialParameters;
use App\Services\Rfq\PublicRequirementBasket;
use App\Services\Rfq\RfqIntakeService;
use App\Services\WebhookIngestionService;
use App\Settings\SiteSettings;
use App\Support\Rut;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicRfqController extends Controller
{
    public function create(Request $request, PublicRequirementBasket $basket): View
    {
        $prefillText = session()->pull('rfq_prefill_text', '');

        if (trim((string) $prefillText) === '' && ! $basket->isEmpty()) {
            $prefillText = $basket->rawText();
        }

        $quotedProduct = $request->query('producto');
        $quantity = max(1, min(9999, (int) $request->query('cantidad', 1)));
        $source = $request->query('source');
        $source = is_string($source) ? trim($source) : '';

        if ((is_string($quotedProduct) && $quotedProduct !== '') || $source !== '') {
            $label = is_string($quotedProduct) ? $quotedProduct : $source;

            app(AnalyticsRecorder::class)->record('click_quote', [
                'item_name' => is_string($quotedProduct) ? $quotedProduct : null,
                'source' => $source !== '' ? $source : 'ficha',
            ], $request, dedupeKey: 'click_quote:'.$label, dedupeSeconds: 300);
        }

        return view('rfq.solicitar', [
            'prefillProduct' => $request->query('producto'),
            'prefillQuantity' => $quantity,
            'prefillText' => is_string($prefillText) ? $prefillText : '',
            'seo' => [
                'title' => 'Solicitar cotización o requerimiento',
                'description' => 'Envía tu lista de compras o requerimiento fuera de catálogo. Cotización formal para empresas con facturación, pago y despacho en Chile.',
                'canonical' => route('rfq.public.create'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Solicitar cotización', 'url' => route('rfq.public.create')],
                ]),
            ],
        ]);
    }

    public function store(Request $request, RfqIntakeService $intake, PublicRequirementBasket $basket): RedirectResponse
    {
        $validated = $request->validate([
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'contact_rut' => ['required', 'string', 'max:15', new ValidRut],
            'title' => ['nullable', 'string', 'max:200'],
            'delivery_region' => ['required', 'string', 'max:40'],
            'delivery_commune' => ['nullable', 'string', 'max:120'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'required_date' => ['nullable', 'date'],
            'raw_text' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        if (trim((string) ($validated['raw_text'] ?? '')) === '' && ! $request->hasFile('attachment')) {
            return back()->withInput()->withErrors([
                'raw_text' => 'Describe tu requerimiento o adjunta un archivo XLSX, CSV o PDF.',
            ]);
        }

        $validated['contact_rut'] = Rut::format($validated['contact_rut']);
        $validated['source_channel'] = 'web_publico';

        $company = $request->user()?->activeCompany();

        try {
            $rfq = $intake->submit(
                payload: $validated,
                company: $company,
                actor: $request->user(),
                attachment: $request->file('attachment'),
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['attachment' => $e->getMessage()]);
        }

        $this->recordLead($request, $rfq);
        $basket->clear();

        return redirect()->route('rfq.recibida', ['folio' => $rfq->folio])
            ->with('status', "Requerimiento {$rfq->folio} registrado correctamente.");
    }

    private function recordLead(Request $request, Rfq $rfq): void
    {
        $recorder = app(AnalyticsRecorder::class);
        $hasFile = $request->hasFile('attachment');

        $recorder->record('generate_lead', [
            'method' => 'form',
            'has_file' => $hasFile,
            'items_count' => $rfq->lines()->count(),
        ], $request);

        if (! $hasFile) {
            return;
        }

        $file = $request->file('attachment');

        $recorder->record('upload_list', [
            'file_type' => strtolower($file?->getClientOriginalExtension() ?: 'desconocido'),
            'file_size_bucket' => $this->sizeBucket($file?->getSize()),
        ], $request);
    }

    private function sizeBucket(?int $bytes): string
    {
        if ($bytes === null) {
            return 'desconocido';
        }

        return match (true) {
            $bytes < 1024 * 1024 => '<1MB',
            $bytes < 5 * 1024 * 1024 => '1-5MB',
            default => '>5MB',
        };
    }

    public function recibida(Request $request): View
    {
        return view('rfq.recibida', [
            'folio' => (string) $request->query('folio', ''),
        ]);
    }

    public function empresas(): View
    {
        return view('empresas.empresas', [
            'settings' => app(SiteSettings::class),
            'policy' => app(CommercialParameters::class)->policy(),
            'roles' => CompanyMemberRole::cases(),
            'seo' => [
                'title' => 'Programa B2B para empresas',
                'description' => 'Precios privados, compras con orden de compra, crédito evaluado, facturación electrónica DTE, guía de despacho y roles por departamento. Registra tu empresa por RUT.',
                'canonical' => route('empresas.info'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'OBRAVA Empresas', 'url' => route('empresas.info')],
                ]),
            ],
        ]);
    }

    public function webhook(
        Request $request,
        string $provider,
        WebhookIngestionService $webhooks,
        RfqIntakeService $intake,
    ): JsonResponse {
        abort_unless(config('obrava.preview.webhooks_enabled', false), 404);
        $eventId = (string) $request->header('X-Obrava-Event-Id', '');
        $signature = (string) $request->header('X-Obrava-Signature', '');
        $timestamp = (int) $request->header('X-Obrava-Timestamp', '0');

        if ($eventId === '' || $signature === '' || $timestamp <= 0) {
            return response()->json(['error' => 'Encabezados de seguridad incompletos.'], 401);
        }

        try {
            $result = $webhooks->handle(
                provider: $provider,
                eventId: $eventId,
                rawPayload: (string) $request->getContent(),
                signature: $signature,
                timestamp: $timestamp,
                handler: function (array $payload) use ($provider, $eventId, $intake): void {
                    if (($payload['type'] ?? '') === 'rfq.inbound') {
                        $intake->submit([
                            'title' => $payload['subject'] ?? "Solicitud canal {$provider}",
                            'raw_text' => $payload['body'] ?? '',
                            'contact_name' => $payload['sender_name'] ?? 'Contacto externo',
                            'contact_email' => $payload['sender_email'] ?? null,
                            'contact_phone' => $payload['sender_phone'] ?? null,
                            'source_channel' => $provider,
                            'idempotency_key' => "{$provider}:{$eventId}",
                        ]);
                    }
                }
            );

            return response()->json(['status' => 'ok', 'duplicate' => $result['duplicate']]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 401);
        }
    }
}
