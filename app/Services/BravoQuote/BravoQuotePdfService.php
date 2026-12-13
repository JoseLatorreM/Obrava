<?php

namespace App\Services\BravoQuote;

use App\Models\BravoQuote;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use App\Settings\SiteSettings;
use Barryvdh\DomPDF\PDF;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;

/**
 * Genera el PDF de una cotización BRAVO desde el snapshot persistido.
 * No consulta precios ni stock actuales: el documento enviado no cambia.
 */
final class BravoQuotePdfService
{
    /**
     * @param  array{name?: string, email?: ?string, phone?: ?string, company?: ?string}  $contact
     */
    public function make(PublicQuoteDraft $draft, array $contact = []): PDF
    {
        return PdfFacade::setOptions(['isRemoteEnabled' => true])->loadView('cotizacion.publica-pdf', [
            'draft' => $draft,
            'settings' => app(SiteSettings::class),
            'contact' => $contact,
        ]);
    }

    public function output(BravoQuote $quote): string
    {
        return $this->make($quote->draft(), $quote->contactArray())->output();
    }
}
