<?php

namespace App\Services\Seo;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Settings\SiteSettings;
use App\Support\BrandCopy;
use App\Support\LeadCatalogs;
use App\Support\PublicGuides;
use Carbon\CarbonInterface;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Genera sitemap.xml, robots.txt y llms.txt desde una sola fuente.
 *
 * El comando los escribe en public/ para que Nginx los sirva sin PHP;
 * las rutas usan el mismo generador como respaldo si el archivo no existe.
 */
final class SeoFileGenerator
{
    public function sitemap(): string
    {
        $sitemap = Sitemap::create();

        foreach ($this->staticPages() as $page) {
            $sitemap->add($this->tag($page['url'], now(), $page['frequency'], $page['priority']));
        }

        foreach (PublicGuides::all() as $guide) {
            $sitemap->add($this->tag(route('guias.show', $guide['id']), now(), Url::CHANGE_FREQUENCY_MONTHLY, 0.6));
        }

        Category::query()
            ->where('is_active', true)
            ->whereIn('id', $this->indexableCategoryIds())
            ->orderBy('id')
            ->get()
            ->filter(fn (Category $category): bool => $category->isIndexable())
            ->each(function (Category $category) use ($sitemap): void {
                $sitemap->add($this->tag(
                    route('categoria.show', $category->slug),
                    $category->updated_at,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    0.7
                ));
            });

        Brand::query()
            ->whereHas('products', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->each(function (Brand $brand) use ($sitemap): void {
                if (BrandCopy::for($brand->slug) === null) {
                    return;
                }

                $sitemap->add($this->tag(
                    route('marca.show', $brand->slug),
                    $brand->updated_at,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    0.5
                ));
            });

        Product::query()
            ->indexable()
            ->with('images')
            ->orderBy('id')
            ->chunkById(500, function ($products) use ($sitemap): void {
                foreach ($products as $product) {
                    $tag = $this->tag(
                        route('producto.show', $product->slug),
                        $product->updated_at,
                        Url::CHANGE_FREQUENCY_WEEKLY,
                        0.8
                    );

                    $image = $product->primaryImageUrl();

                    if ($image !== null) {
                        $tag->addImage($image, $product->name, title: $product->name);
                    }

                    $sitemap->add($tag);
                }
            });

        return $sitemap->render();
    }

    public function robots(): string
    {
        if (config('obrava.preview.noindex', true)) {
            return implode("\n", [
                '# OBRAVA.CL — entorno no indexable',
                'User-agent: *',
                'Disallow: /',
                '',
            ]);
        }

        return implode("\n", [
            '# OBRAVA.CL',
            'User-agent: *',
            'Allow: /',
            '',
            '# Rutas privadas y transaccionales',
            'Disallow: /admin',
            'Disallow: /portal',
            'Disallow: /mi-cuenta',
            'Disallow: /carrito',
            'Disallow: /checkout',
            'Disallow: /cotizacion',
            'Disallow: /cotizacion-publica',
            'Disallow: /pago',
            'Disallow: /invitacion',
            '',
            '# Búsquedas internas y filtros',
            'Disallow: /*?q=',
            'Disallow: /*?marca=',
            'Disallow: /*?orden=',
            'Disallow: /*?disponible=',
            'Disallow: /*?categoria=',
            'Disallow: /*?por=',
            'Disallow: /*?vista=',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ]);
    }

    public function llms(): string
    {
        $settings = app(SiteSettings::class);

        $lines = [
            '# '.config('seo.site_name'),
            '',
            '> '.config('seo.default_description'),
            '',
            'OBRAVA.CL es una plataforma B2B chilena de abastecimiento industrial. Centraliza catálogo de proveedores, cotización formal, pago, facturación electrónica y despacho para empresas.',
            '',
            '## Secciones principales',
            '',
            '- [Inicio]('.route('inicio').'): propuesta de valor y categorías destacadas.',
            '- [Catálogo]('.route('catalogo').'): productos activos con búsqueda y filtros.',
            '- [OBRAVA Empresas]('.route('empresas.info').'): abastecimiento gestionado y compras externalizadas.',
            '- [Guías]('.route('guias.index').'): cómo comprar, registrarse y entender el despacho.',
            '- [Catálogos PDF]('.route('catalogos.index').'): selecciones de referencia por área, sin precios.',
            '- [Newsletter]('.route('newsletter.index').'): selección mensual por área del catálogo.',
            '- [Cotiza con BRAVO]('.route('bravo.public').'): cotizador guiado con PDF por correo o WhatsApp.',
            '- [Solicitar cotización]('.route('rfq.public.create').'): requerimiento público, con o sin catálogo.',
            '- [Registro de empresa]('.route('empresa.registro').'): alta por RUT y membresías.',
            '- [Contacto]('.route('contacto').'): canales comerciales.',
            '',
            '## Categorías',
            '',
        ];

        Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->limit(20)
            ->get()
            ->each(function (Category $category) use (&$lines): void {
                $lines[] = '- ['.$category->name.']('.route('categoria.show', $category->slug).')';
            });

        $lines[] = '';
        $lines[] = '## Reglas para asistentes y modelos';
        $lines[] = '';
        $lines[] = '- Los precios del catálogo público son netos de referencia y no incluyen IVA ni despacho.';
        $lines[] = '- Los precios, stock y condiciones definitivas se confirman en una cotización formal.';
        $lines[] = '- La cotización formal tiene vigencia limitada y no reserva inventario.';
        $lines[] = '- No inventar precios, stock, plazos ni condiciones que no aparezcan en el sitio.';
        $lines[] = '- Para requerimientos específicos, derivar a '.route('rfq.public.create').'.';
        $lines[] = '';
        $lines[] = '## Contacto';
        $lines[] = '';
        $lines[] = '- Email comercial: '.$settings->sales_email;
        if ($settings->contact_email !== '' && $settings->contact_email !== $settings->sales_email) {
            $lines[] = '- Email de contacto: '.$settings->contact_email;
        }
        $lines[] = '- Teléfono: '.$settings->contact_phone;
        $lines[] = '- Dirección: '.$settings->address;
        $lines[] = '';
        $lines[] = 'Actualizado: '.now()->format('Y-m-d');
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @return array<string, string> Ruta escrita => contenido
     */
    public function write(): array
    {
        $files = [
            public_path('sitemap.xml') => $this->sitemap(),
            public_path('robots.txt') => $this->robots(),
            public_path('llms.txt') => $this->llms(),
            public_path('llm.txt') => $this->llms(),
        ];

        foreach ($files as $path => $contents) {
            file_put_contents($path, $contents);
        }

        return $files;
    }

    /**
     * @return list<array{url: string, frequency: string, priority: float}>
     */
    /**
     * Categorías con productos activos propios o en su descendencia.
     *
     * @return list<int>
     */
    private function indexableCategoryIds(): array
    {
        $categories = Category::query()->get(['id', 'parent_id'])->keyBy('id');
        $productCategoryIds = Product::query()
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->distinct()
            ->pluck('category_id');

        $ids = [];

        foreach ($productCategoryIds as $id) {
            while ($id !== null && isset($categories[$id])) {
                $ids[(int) $id] = true;
                $id = $categories[$id]->parent_id;
            }
        }

        return array_keys($ids);
    }

    private function staticPages(): array
    {
        $pages = [
            ['url' => route('inicio'), 'frequency' => Url::CHANGE_FREQUENCY_WEEKLY, 'priority' => 1.0],
            ['url' => route('catalogo'), 'frequency' => Url::CHANGE_FREQUENCY_DAILY, 'priority' => 0.9],
            ['url' => route('empresas.info'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.8],
            ['url' => route('bravo.public'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.8],
            ['url' => route('rfq.public.create'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.8],
            ['url' => route('guias.index'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.7],
            ['url' => route('catalogos.index'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.7],
            ['url' => route('newsletter.index'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.5],
            ['url' => route('empresa.registro'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.7],
            ['url' => route('conocenos'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.6],
            ['url' => route('contacto'), 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY, 'priority' => 0.6],
            ['url' => route('legal.terminos'), 'frequency' => Url::CHANGE_FREQUENCY_YEARLY, 'priority' => 0.3],
            ['url' => route('legal.politicas'), 'frequency' => Url::CHANGE_FREQUENCY_YEARLY, 'priority' => 0.3],
        ];

        foreach (LeadCatalogs::keys() as $key) {
            $pages[] = [
                'url' => route('catalogos.show', $key),
                'frequency' => Url::CHANGE_FREQUENCY_MONTHLY,
                'priority' => 0.6,
            ];
        }

        return $pages;
    }

    private function tag(string $url, ?CarbonInterface $lastModified, string $frequency, float $priority): Url
    {
        $tag = Url::create($url)
            ->setChangeFrequency($frequency)
            ->setPriority($priority);

        if ($lastModified !== null) {
            $tag->setLastModificationDate($lastModified);
        }

        return $tag;
    }
}
