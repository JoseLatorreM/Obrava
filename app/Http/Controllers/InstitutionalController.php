<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageReceivedMail;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Services\Seo\SeoFileGenerator;
use App\Settings\SiteSettings;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

class InstitutionalController extends Controller
{
    public function conocenos(): View
    {
        $page = Page::where('slug', 'conocenos')->where('is_published', true)->first();

        return view('conocenos.conocenos', [
            'page' => $page,
            'seo' => [
                'title' => $page?->title ?? 'Conócenos',
                'description' => $page?->meta_description,
                'canonical' => route('conocenos'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Conócenos', 'url' => route('conocenos')],
                ]),
            ],
        ]);
    }

    public function contacto(): View
    {
        return view('contacto.contacto', [
            'settings' => app(SiteSettings::class),
            'seo' => [
                'title' => 'Contacto comercial',
                'description' => 'Habla con el equipo comercial de OBRAVA.CL. Cotizaciones, abastecimiento industrial y compras para empresas en Chile.',
                'canonical' => route('contacto'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Contacto', 'url' => route('contacto')],
                ]),
            ],
        ]);
    }

    public function storeContacto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $contact = ContactMessage::create($validated);

        $contactEmail = app(SiteSettings::class)->contact_email;
        if ($contactEmail) {
            Mail::to($contactEmail)->send(new ContactMessageReceivedMail($contact));
        }

        return redirect()->route('contacto')
            ->with('status', 'Recibimos tu mensaje. Nuestro equipo comercial te responderá a la brevedad.');
    }

    public function terminos(): View
    {
        $page = Page::where('slug', 'terminos-y-condiciones')->where('is_published', true)->first();

        return view('legal.terminos', [
            'page' => $page,
            'seo' => [
                'title' => $page?->title ?? 'Términos y condiciones',
                'description' => $page?->meta_description,
                'canonical' => route('legal.terminos'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Términos y condiciones', 'url' => route('legal.terminos')],
                ]),
            ],
        ]);
    }

    public function politicas(): View
    {
        $page = Page::where('slug', 'politicas')->where('is_published', true)->first();

        return view('legal.politicas', [
            'page' => $page,
            'seo' => [
                'title' => $page?->title ?? 'Políticas de privacidad y despacho',
                'description' => $page?->meta_description,
                'canonical' => route('legal.politicas'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Políticas', 'url' => route('legal.politicas')],
                ]),
            ],
        ]);
    }

    public function sitemap(SeoFileGenerator $generator): Response
    {
        return response($generator->sitemap(), 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(SeoFileGenerator $generator): Response
    {
        return response($generator->robots(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(SeoFileGenerator $generator): Response
    {
        return response($generator->llms(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
