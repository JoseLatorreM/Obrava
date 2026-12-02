<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageReceivedMail;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Product;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class InstitutionalController extends Controller
{
    public function conocenos(): View
    {
        $page = Page::where('slug', 'conocenos')->where('is_published', true)->first();

        return view('conocenos.conocenos', [
            'page' => $page,
        ]);
    }

    public function contacto(): View
    {
        return view('contacto.contacto', [
            'settings' => app(SiteSettings::class),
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
        ]);
    }

    public function politicas(): View
    {
        $page = Page::where('slug', 'politicas')->where('is_published', true)->first();

        return view('legal.politicas', [
            'page' => $page,
        ]);
    }

    public function sitemap(): Response
    {
        $sitemap = Sitemap::create()
            ->add(Url::create(route('inicio')))
            ->add(Url::create(route('catalogo')))
            ->add(Url::create(route('conocenos')))
            ->add(Url::create(route('contacto')))
            ->add(Url::create(route('legal.terminos')))
            ->add(Url::create(route('legal.politicas')));

        Category::where('is_active', true)->each(function (Category $category) use ($sitemap): void {
            $sitemap->add(Url::create(route('categoria.show', $category->slug)));
        });

        Product::where('is_active', true)->each(function (Product $product) use ($sitemap): void {
            $sitemap->add(Url::create(route('producto.show', $product->slug)));
        });

        return response($sitemap->render(), 200, ['Content-Type' => 'application/xml']);
    }
}
