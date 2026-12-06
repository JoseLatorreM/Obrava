<?php

namespace App\Support;

use App\Models\Product;
use App\Settings\SiteSettings;

/**
 * Construye datos estructurados schema.org para la web pública.
 *
 * Los precios solo se publican si el catálogo los expone; nunca se filtran
 * costos internos ni stock no confirmado.
 */
final class StructuredData
{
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
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => (string) ($product->obrava_sku ?: $product->sku),
            'url' => route('producto.show', $product->slug),
            'description' => Seo::description(
                $product->short_description ?: $product->description,
                $product->name.' — '.$product->category?->name
            ),
        ];

        if ($product->mpn) {
            $data['mpn'] = (string) $product->mpn;
        }

        if ($product->gtin) {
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

        $image = $product->primaryImageUrl();

        if ($image !== null) {
            $data['image'] = [$image];
        }

        if ($showPrice && (int) $product->price > 0) {
            $data['offers'] = [
                '@type' => 'Offer',
                'url' => route('producto.show', $product->slug),
                'priceCurrency' => 'CLP',
                'price' => (int) $product->price,
                'availability' => $product->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => config('seo.site_name'),
                ],
            ];
        }

        return array_filter($data, static fn ($value): bool => $value !== null && $value !== '');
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
