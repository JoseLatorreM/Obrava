<?php

namespace App\Http\Controllers;

use App\Services\PublicQuote\PublicQuoteDraftStore;
use App\Settings\SiteSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class PublicQuoteController extends Controller
{
    public function show(string $token, PublicQuoteDraftStore $store): View|RedirectResponse
    {
        $draft = $store->get($token);

        if ($draft === null) {
            return redirect()->route('inicio')
                ->with('error', 'La cotización referencial expiró. Puedes generar una nueva conversando con BRAVO.');
        }

        return view('cotizacion.publica', [
            'draft' => $draft,
            'settings' => app(SiteSettings::class),
        ]);
    }

    public function pdf(string $token, PublicQuoteDraftStore $store): Response
    {
        $draft = $store->get($token);

        abort_if($draft === null, 404);

        $pdf = Pdf::setOptions(['isRemoteEnabled' => true])->loadView('cotizacion.publica-pdf', [
            'draft' => $draft,
            'settings' => app(SiteSettings::class),
        ]);

        return $pdf->download("OBRAVA-cotizacion-{$draft->folio()}.pdf");
    }

    public function toRfq(string $token, PublicQuoteDraftStore $store): RedirectResponse
    {
        $draft = $store->get($token);

        if ($draft === null) {
            return redirect()->route('rfq.public.create');
        }

        session()->put('rfq_prefill_text', mb_substr($draft->toRequirementText(), 0, 9800));

        return redirect()->route('rfq.public.create')
            ->with('status', 'Revisa el listado y completa tus datos para enviarlo al equipo comercial.');
    }
}
