<?php

namespace App\Http\Controllers;

use App\Models\BravoQuote;
use App\Services\BravoQuote\BravoQuotePdfService;
use App\Services\BravoQuote\BravoQuoteService;
use App\Services\PublicQuote\PublicQuoteDraftStore;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class PublicQuoteController extends Controller
{
    public function show(string $token, PublicQuoteDraftStore $store): View|RedirectResponse
    {
        $quote = BravoQuote::query()->where('token', $token)->first();
        $draft = $quote?->draft() ?? $store->get($token);

        if ($draft === null || $draft->isExpired()) {
            return redirect()->route('inicio')
                ->with('error', 'La cotización referencial expiró. Puedes generar una nueva en el cotizador BRAVO.');
        }

        if ($quote !== null && $quote->viewed_at === null) {
            $quote->update(['viewed_at' => now()]);
        }

        return view('cotizacion.publica', [
            'draft' => $draft,
            'quote' => $quote,
            'contact' => $quote?->contactArray() ?? [],
            'settings' => app(SiteSettings::class),
        ]);
    }

    public function pdf(string $token, PublicQuoteDraftStore $store): Response
    {
        $quote = BravoQuote::query()->where('token', $token)->first();
        $draft = $quote?->draft() ?? $store->get($token);

        abort_if($draft === null, 404);
        abort_if($draft->isExpired(), 410);

        $pdf = app(BravoQuotePdfService::class)->make($draft, $quote?->contactArray() ?? []);

        return $pdf->download("OBRAVA-cotizacion-{$draft->folio()}.pdf");
    }

    public function toRfq(string $token, PublicQuoteDraftStore $store): RedirectResponse
    {
        $quote = BravoQuote::query()->where('token', $token)->first();
        $draft = $quote?->draft() ?? $store->get($token);

        if ($draft === null || $draft->isExpired()) {
            return redirect()->route('rfq.public.create');
        }

        $quote?->markResponded();

        session()->put('rfq_prefill_text', mb_substr($draft->toRequirementText(), 0, 9800));

        return redirect()->route('rfq.public.create')
            ->with('status', 'Revisa el listado y completa tus datos para enviarlo al equipo comercial.');
    }

    public function optOut(string $token): View
    {
        $quote = BravoQuote::query()->where('token', $token)->first();

        abort_if($quote === null, 404);

        app(BravoQuoteService::class)->optOut($quote);

        return view('bravo.opt-out', [
            'quote' => $quote,
        ]);
    }

}