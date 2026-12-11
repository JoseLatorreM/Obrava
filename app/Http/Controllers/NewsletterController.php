<?php

namespace App\Http\Controllers;

use App\Models\EmailContact;
use App\Services\Newsletter\NewsletterSubscriptionService;
use App\Support\NewsletterSegments;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function show(): View
    {
        return view('newsletter.index', [
            'segments' => NewsletterSegments::all(),
            'seo' => [
                'title' => 'Newsletter mensual de abastecimiento industrial',
                'description' => 'Un correo al mes con novedades, criterios de compra y productos para obras y empresas. Elige tu área y confirma tu correo.',
                'canonical' => route('newsletter.index'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Newsletter', 'url' => route('newsletter.index')],
                ]),
            ],
        ]);
    }

    public function store(Request $request, NewsletterSubscriptionService $subscriptions): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'name' => ['nullable', 'string', 'max:160'],
            'segment' => ['nullable', 'string', 'max:60'],
        ]);

        $segment = (string) ($validated['segment'] ?? NewsletterSegments::GENERAL);

        $subscriptions->subscribe(
            email: $validated['email'],
            segment: $segment,
            name: $validated['name'] ?? null,
            source: 'formulario newsletter',
        );

        return back()->with(
            'newsletter_status',
            'Si el correo es válido, te enviamos un enlace para confirmar la suscripción. Revisa también la carpeta de spam.'
        );
    }

    public function confirm(EmailContact $contact, NewsletterSubscriptionService $subscriptions): View
    {
        $justConfirmed = $subscriptions->confirm($contact);

        return view('newsletter.confirmed', [
            'email' => $contact->email,
            'justConfirmed' => $justConfirmed,
            'segment' => NewsletterSegments::label((string) (($contact->meta['segment'] ?? null) ?: NewsletterSegments::GENERAL)),
            'seo' => [
                'title' => 'Suscripción confirmada',
                'description' => 'Tu correo quedó confirmado para la newsletter mensual de OBRAVA.CL.',
                'canonical' => route('newsletter.index'),
                'robots' => 'noindex,follow',
            ],
        ]);
    }
}
