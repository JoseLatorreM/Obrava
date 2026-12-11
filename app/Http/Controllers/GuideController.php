<?php

namespace App\Http\Controllers;

use App\Support\PublicGuides;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;

class GuideController extends Controller
{
    public function index(): View
    {
        return view('guias.index', [
            'guides' => PublicGuides::all(),
            'seo' => [
                'title' => 'Guías de compra y abastecimiento',
                'description' => 'Cómo comprar, cotizar, registrar tu empresa y entender el despacho en OBRAVA.CL. Guías prácticas para compras industriales B2B.',
                'canonical' => route('guias.index'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Guías', 'url' => route('guias.index')],
                ]),
            ],
        ]);
    }

    public function show(string $guide): View
    {
        $content = collect(PublicGuides::all())->firstWhere('id', $guide);

        abort_if($content === null, 404);

        $url = route('guias.show', $content['id']);
        $updatedAt = '2026-12-11';

        $jsonLd = [
            StructuredData::article($content['title'], $content['summary'], $url, $updatedAt),
            StructuredData::breadcrumbs([
                ['name' => 'Inicio', 'url' => route('inicio')],
                ['name' => 'Guías', 'url' => route('guias.index')],
                ['name' => $content['title'], 'url' => $url],
            ]),
        ];

        if (($content['faq'] ?? []) !== []) {
            $jsonLd[] = StructuredData::faq($content['faq']);
        }

        if (($content['steps'] ?? []) !== []) {
            $jsonLd[] = StructuredData::howTo($content, $url);
        }

        $related = collect(PublicGuides::all())
            ->filter(fn (array $item): bool => $item['id'] !== $content['id']
                && array_intersect($item['categories'] ?? [], $content['categories'] ?? []) !== [])
            ->take(3)
            ->values()
            ->all();

        return view('guias.show', [
            'guide' => $content,
            'related' => $related,
            'updatedAt' => $updatedAt,
            'seo' => [
                'title' => $content['title'],
                'description' => $content['summary'],
                'canonical' => $url,
                'type' => 'article',
                'json_ld' => $jsonLd,
            ],
        ]);
    }
}
