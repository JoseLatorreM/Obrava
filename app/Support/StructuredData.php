<?php

namespace App\Support;

use App\Enums\ProductAvailability;
use App\Models\Product;
use App\Settings\SiteSettings;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\Storage;

/**
 * Construye datos estructurados schema.org para la web pública.
 *
 * Los precios solo se publican si el catálogo los expone; nunca se filtran
 * costos internos ni stock no confirmado. Sin precio visible no se emite
 * `Offer`, porque Google no acepta un `Offer` sin `price` (ADR-005).
 */
final class StructuredData
{
    /** Los precios de lista se revalidan cada mes en la web pública. */
    private const PRICE_VALID_DAYS = 30;

    /**
     * @return array<string, mixed>
     */
    public static function organization(?SiteSettings $settings = null): array
    {
        $settings ??= app(SiteSettings::class);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $settings->company_name,
            'url' => route('inicio'),
            'logo' => self::absolute((string) config('seo.organization.logo', config('seo.default_image'))),
            'image' => self::absolute(config('seo.default_image')),
            'description' => (string) config('seo.default_description'),
            'email' => $settings->contact_email,
            'telephone' => $settings->contact_phone,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings->address,
                'addressLocality' => 'Santiago',
                'addressRegion' => (string) config('seo.organization.region', 'Región Metropolitana'),
                'addressCountry' => (string) config('seo.organization.country', 'CL'),
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Chile',
            ],
        ];

        if ($settings->sales_email !== '') {
            $data['contactPoint'] = [
                '@type' => 'ContactPoint',
                'contactType' => 'sales',
                'email' => $settings->sales_email,
                'telephone' => $settings->contact_phone,
                'areaServed' => 'CL',
                'availableLanguage' => 'es',
            ];
        }

        return array_filter($data, static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(?SiteSettings $settings = null): array
    {
        $settings ??= app(SiteSettings::class);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $settings->company_name,
            'url' => route('inicio'),
            'inLanguage' => (string) config('seo.language', 'es-CL'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('catalogo').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ],
                $items,
                array_keys($items)
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function product(Product $product, bool $showPrice = false): array
    {
        $url = route('producto.show', $product->slug);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => (string) ($product->obrava_sku ?: $product->sku),
            'url' => $url,
            'description' => Seo::description(
                $product->displayShortDescription() ?: $product->description,
                $product->name.' — '.$product->category?->name
            ),
        ];

        if ($product->mpn) {
            $data['mpn'] = (string) $product->mpn;
        }

        if ($product->gtin && preg_match('/^\d{8,14}$/', (string) $product->gtin) === 1) {
            $data['gtin'] = (string) $product->gtin;
        }

        if ($product->brand) {
            $data['brand'] = [
                '@type' => 'Brand',
                'name' => $product->brand->name,
            ];
        }

        if ($product->category) {
            $data['category'] = $product->category->name;
        }

        $images = self::productImages($product);

        // Google exige `image` en Product. Si el producto no tiene medio propio
        // se usa la imagen de marca por defecto, igual que el og:image de la ficha.
        $data['image'] = $images !== []
            ? $images
            : [self::absolute((string) config('seo.default_image'))];

        $offer = self::productOffer($product, $showPrice, $url);

        if ($offer !== null) {
            $data['offers'] = $offer;
        }

        return array_filter($data, static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * Solo imágenes propias: el hotlink al proveedor queda fuera del schema
     * hasta que P1-04 descargue los medios al dominio.
     *
     * @return list<string>
     */
    private static function productImages(Product $product): array
    {
        if (! $product->has_authorized_image) {
            return [];
        }

        $urls = [];

        $primary = $product->primaryImageUrl();

        if ($primary !== null) {
            $urls[] = $primary;
        }

        foreach ($product->images as $image) {
            if ($image->path) {
                $urls[] = Storage::disk('public')->url($image->path);
            } elseif ($image->source_url) {
                $urls[] = $image->source_url;
            }
        }

        $images = [];

        foreach ($urls as $url) {
            $absolute = self::absolute($url);

            if (MediaUrl::isOwn($absolute)) {
                $images[] = $absolute;
            }
        }

        return array_slice(array_values(array_unique($images)), 0, 5);
    }

    /**
     * Sin precio visible al visitante no se emite `Offer`: Google reporta
     * "Falta el campo price" como error crítico y un precio inventado
     * contradice la política de precios privados (ADR-005).
     *
     * @return array<string, mixed>|null
     */
    private static function productOffer(Product $product, bool $showPrice, string $url): ?array
    {
        if (! $showPrice || (int) $product->price <= 0) {
            return null;
        }

        return [
            '@type' => 'Offer',
            'url' => $url,
            'price' => (int) $product->price,
            'priceCurrency' => 'CLP',
            'priceValidUntil' => now()->addDays(self::PRICE_VALID_DAYS)->toDateString(),
            'availability' => self::availability($product),
            'itemCondition' => 'https://schema.org/NewCondition',
            'priceSpecification' => [
                '@type' => 'PriceSpecification',
                'price' => (int) $product->price,
                'priceCurrency' => 'CLP',
                'valueAddedTaxIncluded' => false,
            ],
            'seller' => [
                '@type' => 'Organization',
                'name' => (string) config('seo.site_name'),
                'url' => route('inicio'),
            ],
        ];
    }

    private static function availability(Product $product): string
    {
        return ($product->availability ?? ProductAvailability::OnRequest)->schemaUrl();
    }

    /**
     * @param  list<array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public static function faq(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(
                static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['answer'],
                    ],
                ],
                $items,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(string $title, string $description, string $url, string $updatedAt): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $title,
            'description' => $description,
            'mainEntityOfPage' => $url,
            'datePublished' => $updatedAt,
            'dateModified' => $updatedAt,
            'inLanguage' => (string) config('seo.language', 'es-CL'),
            'author' => [
                '@type' => 'Organization',
                'name' => (string) config('seo.site_name'),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => (string) config('seo.site_name'),
            ],
        ];
    }

    /**
     * @param  iterable<int, Product>  $products
     * @return array<string, mixed>
     */
    public static function itemList(iterable $products): array
    {
        $elements = [];
        $position = 1;

        foreach ($products as $product) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'url' => route('producto.show', $product->slug),
                'name' => $product->name,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @param  array{title: string, summary: string, steps: list<string>}  $guide
     * @return array<string, mixed>
     */
    public static function howTo(array $guide, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $guide['title'],
            'description' => $guide['summary'],
            'inLanguage' => (string) config('seo.language', 'es-CL'),
            'url' => $url,
            'step' => array_map(
                static fn (string $step, int $index): array => [
                    '@type' => 'HowToStep',
                    'position' => $index + 1,
                    'text' => $step,
                ],
                $guide['steps'],
                array_keys($guide['steps'])
            ),
        ];
    }

    private static function absolute(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return route('inicio');
        }

        return preg_match('/^https?:\/\//i', $path) === 1 ? $path : url($path);
    }
}
