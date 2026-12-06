<?php

namespace App\Http\Controllers;

use App\Rules\ValidRut;
use App\Services\Rfq\RfqIntakeService;
use App\Services\WebhookIngestionService;
use App\Support\Rut;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicRfqController extends Controller
{
    public function create(Request $request): View
    {
        $prefillText = session()->pull('rfq_prefill_text', '');

        return view('rfq.solicitar', [
            'prefillProduct' => $request->query('producto'),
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

    public function store(Request $request, RfqIntakeService $intake): RedirectResponse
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

        return redirect()->route('rfq.recibida', ['folio' => $rfq->folio])
            ->with('status', "Requerimiento {$rfq->folio} registrado correctamente.");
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
            'seo' => [
                'title' => 'OBRAVA Empresas — Abastecimiento y compras externalizadas',
                'description' => 'Externaliza tus compras industriales: catálogo multi-proveedor, cotización, pago, facturación electrónica y despacho coordinado para tu empresa.',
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
