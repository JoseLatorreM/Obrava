<?php

namespace App\Http\Controllers;

use App\Models\CatalogLeadDownload;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\CatalogPdfBuilder;
use App\Support\LeadCatalogs;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Catálogos PDF como lead magnet.
 *
 * El formulario valida los datos, registra la descarga, mide `generate_lead`
 * y entrega el PDF al instante. Los PDF no incluyen precios.
 */
class CatalogLeadController extends Controller
{
    public function index(): View
    {
        $catalogs = [];

        foreach (LeadCatalogs::all() as $key => $catalog) {
            $catalogs[$key] = array_merge($catalog, [
                'key' => $key,
                'count' => LeadCatalogs::productCount($catalog),
                'root_labels' => LeadCatalogs::rootLabels($catalog),
            ]);
        }

        return view('catalogos.index', [
            'catalogs' => $catalogs,
            'seo' => [
                'title' => 'Catálogos PDF de abastecimiento industrial',
                'description' => 'Descarga catálogos de referencia de EPP, ferretería, fijaciones, herramientas, materiales, consumibles y maquinaria. Sin precios, listos para cotizar.',
                'canonical' => route('catalogos.index'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Catálogos', 'url' => route('catalogos.index')],
                ]),
            ],
        ]);
    }

    public function show(string $catalog): View
    {
        $definition = LeadCatalogs::find($catalog);

        abort_if($definition === null, 404);

        return view('catalogos.show', [
            'key' => $catalog,
            'catalog' => $definition,
            'count' => LeadCatalogs::productCount($definition),
            'rootLabels' => LeadCatalogs::rootLabels($definition),
            'seo' => [
                'title' => $definition['title'].' · Catálogo PDF',
                'description' => $definition['description'],
                'canonical' => route('catalogos.show', $catalog),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Catálogos', 'url' => route('catalogos.index')],
                    ['name' => $definition['title'], 'url' => route('catalogos.show', $catalog)],
                ]),
            ],
        ]);
    }

    public function download(
        Request $request,
        string $catalog,
        CatalogPdfBuilder $builder,
        AnalyticsRecorder $analytics,
    ): BinaryFileResponse {
        $definition = LeadCatalogs::find($catalog);

        abort_if($definition === null, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:254'],
            'company' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'terms' => ['accepted'],
        ]);

        CatalogLeadDownload::create([
            'catalog_key' => $catalog,
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'company' => $validated['company'],
            'phone' => $validated['phone'] ?? null,
            'source' => 'catalogos',
        ]);

        $analytics->record(
            'generate_lead',
            ['source' => 'catalogos', 'catalog' => $catalog],
            dedupeKey: $catalog.'|'.mb_strtolower($validated['email']),
            dedupeSeconds: 60,
        );

        return response()->download(
            $builder->build($catalog, $definition),
            $definition['filename'],
            ['Content-Type' => 'application/pdf'],
        );
    }
}
