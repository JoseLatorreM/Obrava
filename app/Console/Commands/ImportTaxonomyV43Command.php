<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\CategoryRedirect;
use App\Models\Product;
use App\Services\Taxonomy\TaxonomyV43Matcher;
use App\Support\TaxonomyV43;
use Illuminate\Console\Command;

/**
 * Importa el árbol oficial V4.3 (485 nodos) y migra los productos desde la
 * taxonomía provisoria de 8/39 hojas a las subcategorías/familias V4.3.
 */
class ImportTaxonomyV43Command extends Command
{
    protected $signature = 'obrava:import-taxonomy-v43
                            {--apply : Escribe el árbol y reasigna los productos}
                            {--limit=0 : Procesar solo N productos para la muestra}';

    protected $description = 'Importa la taxonomía oficial V4.3 y migra los productos';

    /**
     * Mapa de la taxonomía provisoria (8 raíces / 39 hojas) a subcategorías V4.3.
     *
     * @var array<string, string>
     */
    private const LEGACY_SUBCATEGORY_MAP = [
        'herramientas' => 'D01',
        'herramientas-manuales' => 'D01',
        'herramientas-electricas' => 'D02',
        'herramientas-neumaticas' => 'D03',
        'medicion' => 'D31',
        'corte-y-preparacion-de-tubos' => 'D54',
        'discos-y-abrasivos' => 'D05',
        'consumibles' => 'D05',
        'soldadura' => 'D06',
        'soldadoras' => 'D06',
        'lubricantes' => 'D21',
        'quimicos' => 'D34',
        'seguridad-y-epp' => 'D10',
        'proteccion-cabeza' => 'D10',
        'proteccion-visual' => 'D10',
        'proteccion-auditiva' => 'D10',
        'proteccion-respiratoria' => 'D10',
        'proteccion-manos' => 'D10',
        'calzado-seguridad' => 'D10',
        'proteccion-caidas' => 'D11',
        'pernos-y-fijaciones' => 'D07',
        'anclajes' => 'D08',
        'pernos' => 'D07',
        'tuercas-y-golillas' => 'D07',
        'adhesivos-estructurales' => 'D26',
        'morteros-y-grouts' => 'D22',
        'aceros' => 'D23',
        'mallas' => 'D23',
        'perfiles' => 'D23',
        'materiales' => 'D22',
        'compresores' => 'D20',
        'generadores' => 'D47',
        'izaje' => 'D16',
        'bombas' => 'D15',
        'maquinaria-y-equipos' => 'D15',
        'maquinaria' => 'D15',
        'abrazaderas' => 'D09',
        'cadenas' => 'D16',
        'cables' => 'D16',
        'mangueras' => 'D27',
        'fittings' => 'D27',
        'ferreteria-y-accesorios' => 'D09',
        'aseo-industrial' => 'D34',
        'insumos-de-faena' => 'D34',
        'vestuario' => 'D10',
        'senalizacion' => 'D12',
        'botiquin' => 'D13',
    ];

    /**
     * @var array<string, string>
     */
    private const LEGACY_ROOT_MAP = [
        'herramientas' => 'herramientas',
        'seguridad-y-epp' => 'seguridad-industrial',
        'pernos-y-fijaciones' => 'pernos-y-fijaciones',
        'consumibles' => 'soldadura-y-abrasivos',
        'materiales' => 'materiales-de-construccion',
        'maquinaria-y-equipos' => 'maquinaria-y-repuestos',
        'ferreteria-y-accesorios' => 'pernos-y-fijaciones',
        'insumos-de-faena' => 'aseo-higiene-y-servicios-generales',
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private array $sample = [];

    public function handle(TaxonomyV43Matcher $matcher): int
    {
        $apply = (bool) $this->option('apply');
        $limit = max(0, (int) $this->option('limit'));

        $byCode = $apply ? $this->ensureNodes() : [];
        $legacy = Category::query()
            ->whereNull('taxonomy_code')
            ->orderBy('id')
            ->get(['id', 'name', 'slug'])
            ->keyBy('slug');

        $stats = [
            'family' => 0,
            'subcategory' => 0,
            'unmapped' => 0,
            'legacy_products' => 0,
        ];

        foreach (self::LEGACY_SUBCATEGORY_MAP as $legacySlug => $targetCode) {
            $category = $legacy->get($legacySlug);

            if (! $category) {
                continue;
            }

            $targetId = $byCode[$targetCode] ?? null;
            $targetSlug = TaxonomyV43::byCode($targetCode)['slug'] ?? null;

            Product::query()
                ->where('category_id', $category->id)
                ->with('brand')
                ->orderBy('id')
                ->chunkById(200, function ($products) use ($category, $targetCode, $matcher, $apply, $targetId, $targetSlug, $byCode, $limit, &$stats): bool {
                    foreach ($products as $product) {
                        if ($limit > 0 && $stats['legacy_products'] >= $limit) {
                            return false;
                        }

                        $stats['legacy_products']++;
                        $text = $product->name.' '.($product->brand?->name ?? '').' '.$category->name;
                        $match = $matcher->match($text, $targetCode);

                        if ($match !== null) {
                            $stats['family']++;
                            $code = $match['code'];
                            $destination = $targetSlug;
                            $familyNode = TaxonomyV43::byCode($code);
                            $destination = $familyNode['slug'] ?? $targetSlug;
                            $this->addSample($product->name, $destination, $match['score']);

                            if ($apply && isset($byCode[$code])) {
                                Product::query()->whereKey($product->id)->update(['category_id' => $byCode[$code]]);
                            }
                        } else {
                            $stats['subcategory']++;
                            $this->addSample($product->name, $targetSlug, 0);

                            if ($apply && $targetId !== null) {
                                Product::query()->whereKey($product->id)->update(['category_id' => $targetId]);
                            }
                        }
                    }

                    return true;
                });
        }

        // Catch-all y productos sin categoría: intentar familia en toda la guía.
        $this->classifyRemainingLegacy($matcher, $byCode, $apply, $limit, $stats, $legacy);
        $this->classifyCatchAll($matcher, $byCode, $apply, $limit, $stats);

        if ($apply) {
            $this->deactivateLegacy();
            $this->seedRedirects();
        }

        $this->renderReport($stats, $apply, count($byCode));

        return self::SUCCESS;
    }

    /**
     * @return array<string, int>
     */
    private function ensureNodes(): array
    {
        $nodes = TaxonomyV43::nodes();
        usort($nodes, static fn (array $left, array $right): int => [(int) $left['level'], (int) $left['order']] <=> [(int) $right['level'], (int) $right['order']]);

        $byCode = [];

        foreach ($nodes as $node) {
            $code = (string) $node['code'];
            $parentId = ! empty($node['parent']) ? ($byCode[$node['parent']] ?? null) : null;

            $attributes = [
                'taxonomy_code' => $code,
                'parent_id' => $parentId,
                'taxonomy_level' => (int) $node['level'],
                'taxonomy_type' => (string) $node['type'],
                'name' => (string) ($node['display_name'] ?: $node['name']),
                'sort_order' => (int) $node['order'],
                'is_active' => $node['type'] === 'Producto',
                'is_featured' => (int) $node['level'] === 1,
            ];

            $category = Category::query()->where('taxonomy_code', $code)->first()
                ?? Category::query()->where('slug', $node['slug'])->whereNull('taxonomy_code')->first();

            if ($category) {
                $category->update($attributes);
            } else {
                $category = Category::create($attributes + ['slug' => (string) $node['slug']]);
            }

            $byCode[$code] = $category->id;
        }

        return $byCode;
    }

    /**
     * Categorías legadas que no estaban en el mapa 8/39 (proveedores viejos).
     *
     * @param  array<string, int>  $byCode
     * @param  array<string, int>  $stats
     * @param  \Illuminate\Support\Collection<string, Category>  $legacy
     */
    private function classifyRemainingLegacy(TaxonomyV43Matcher $matcher, array $byCode, bool $apply, int $limit, array &$stats, $legacy): void
    {
        foreach ($legacy as $category) {
            if (isset(self::LEGACY_SUBCATEGORY_MAP[$category->slug]) || $category->slug === 'accesorios-generales') {
                continue;
            }

            Product::query()
                ->where('category_id', $category->id)
                ->with('brand')
                ->orderBy('id')
                ->chunkById(200, function ($products) use ($category, $matcher, $byCode, $apply, $limit, &$stats): bool {
                    foreach ($products as $product) {
                        if ($limit > 0 && $stats['legacy_products'] >= $limit) {
                            return false;
                        }

                        $stats['legacy_products']++;
                        $text = $product->name.' '.($product->brand?->name ?? '').' '.$category->name;
                        $match = $matcher->match($text);

                        if ($match !== null) {
                            $stats['family']++;
                            $node = TaxonomyV43::byCode($match['code']);
                            $this->addSample($product->name, $node['slug'] ?? $match['code'], $match['score']);

                            if ($apply && isset($byCode[$match['code']])) {
                                Product::query()->whereKey($product->id)->update(['category_id' => $byCode[$match['code']]]);
                            }

                            continue;
                        }

                        $subcategory = $this->subcategoryFor($category->name);

                        if ($subcategory !== null) {
                            $stats['subcategory']++;
                            $this->addSample($product->name, $subcategory['slug'], 0);

                            if ($apply && isset($byCode[$subcategory['code']])) {
                                Product::query()->whereKey($product->id)->update(['category_id' => $byCode[$subcategory['code']]]);
                            }

                            continue;
                        }

                        $stats['unmapped']++;
                    }

                    return true;
                });
        }
    }

    /**
     * @return array{code: string, slug: string}|null
     */
    private function subcategoryFor(string $categoryName): ?array
    {
        $name = \App\Support\SearchText::normalize($categoryName);

        if ($name === '') {
            return null;
        }

        foreach (TaxonomyV43::subcategories() as $node) {
            $nodeName = \App\Support\SearchText::normalize((string) $node['name']);

            if ($nodeName !== '' && str_contains($name, $nodeName)) {
                return ['code' => $node['code'], 'slug' => $node['slug']];
            }
        }

        return null;
    }

    /**
     * @param  array<string, int>  $byCode
     * @param  array<string, int>  $stats
     */
    private function classifyCatchAll(TaxonomyV43Matcher $matcher, array $byCode, bool $apply, int $limit, array &$stats): void
    {
        $legacy = Category::query()
            ->whereNull('taxonomy_code')
            ->where('slug', 'accesorios-generales')
            ->first();

        if ($legacy) {
            Product::query()
                ->where('category_id', $legacy->id)
                ->with('brand')
                ->orderBy('id')
                ->chunkById(200, function ($products) use ($matcher, $byCode, $apply, $limit, &$stats): bool {
                    foreach ($products as $product) {
                        if ($limit > 0 && $stats['legacy_products'] >= $limit) {
                            return false;
                        }

                        $stats['legacy_products']++;
                        $match = $matcher->match($product->name.' '.($product->brand?->name ?? ''));

                        if ($match === null) {
                            $stats['unmapped']++;

                            continue;
                        }

                        $stats['family']++;
                        $node = TaxonomyV43::byCode($match['code']);
                        $this->addSample($product->name, $node['slug'] ?? $match['code'], $match['score']);

                        if ($apply && isset($byCode[$match['code']])) {
                            Product::query()->whereKey($product->id)->update(['category_id' => $byCode[$match['code']]]);
                        }
                    }

                    return true;
                });
        }

        // Productos sin categoría.
        Product::query()
            ->whereNull('category_id')
            ->with('brand')
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($matcher, $byCode, $apply, $limit, &$stats): bool {
                foreach ($products as $product) {
                    if ($limit > 0 && $stats['legacy_products'] >= $limit) {
                        return false;
                    }

                    $stats['legacy_products']++;
                    $match = $matcher->match($product->name.' '.($product->brand?->name ?? ''));

                    if ($match === null) {
                        $stats['unmapped']++;

                        continue;
                    }

                    $stats['family']++;
                    $node = TaxonomyV43::byCode($match['code']);
                    $this->addSample($product->name, $node['slug'] ?? $match['code'], $match['score']);

                    if ($apply && isset($byCode[$match['code']])) {
                        Product::query()->whereKey($product->id)->update(['category_id' => $byCode[$match['code']]]);
                    }
                }

                return true;
            });
    }

    private function deactivateLegacy(): void
    {
        Category::query()
            ->whereNull('taxonomy_code')
            ->update(['is_active' => false, 'is_featured' => false]);
    }

    private function seedRedirects(): void
    {
        foreach (self::LEGACY_SUBCATEGORY_MAP as $legacySlug => $targetCode) {
            if (TaxonomyV43::bySlug($legacySlug) !== null) {
                continue;
            }

            $node = TaxonomyV43::byCode($targetCode);

            if ($node !== null) {
                CategoryRedirect::updateOrCreate(
                    ['from_slug' => $legacySlug],
                    ['to_slug' => $node['slug']],
                );
            }
        }

        foreach (self::LEGACY_ROOT_MAP as $legacySlug => $targetSlug) {
            if ($legacySlug === $targetSlug || TaxonomyV43::bySlug($legacySlug) !== null) {
                continue;
            }

            CategoryRedirect::updateOrCreate(
                ['from_slug' => $legacySlug],
                ['to_slug' => $targetSlug],
            );
        }

        // Cualquier categoría legada sin redirección explícita: evitar 410 en
        // fichas que aún muestran su nombre mientras se clasifican.
        foreach (Category::query()->whereNull('taxonomy_code')->get(['slug', 'name']) as $legacyCategory) {
            if (CategoryRedirect::query()->where('from_slug', $legacyCategory->slug)->exists()) {
                continue;
            }

            $subcategory = $this->subcategoryFor($legacyCategory->name);

            CategoryRedirect::updateOrCreate(
                ['from_slug' => $legacyCategory->slug],
                ['to_slug' => $subcategory['slug'] ?? 'herramientas'],
            );
        }

        // Redirecciones antiguas que apuntaban a una hoja provisoria.
        foreach (CategoryRedirect::all() as $redirect) {
            $targetCode = self::LEGACY_SUBCATEGORY_MAP[$redirect->to_slug] ?? null;

            if ($targetCode === null) {
                continue;
            }

            $node = TaxonomyV43::byCode($targetCode);

            if ($node !== null && $redirect->to_slug !== $node['slug']) {
                $redirect->update(['to_slug' => $node['slug']]);
            }
        }
    }

    private function addSample(string $name, ?string $destination, int $score): void
    {
        if (count($this->sample) >= 30) {
            return;
        }

        $this->sample[] = [mb_substr($name, 0, 55), (string) $destination, (string) $score];
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function renderReport(array $stats, bool $apply, int $nodeCount): void
    {
        $this->table(['Métrica', 'Valor'], [
            ['Nodos V4.3', (string) $nodeCount],
            ['Productos procesados', (string) $stats['legacy_products']],
            ['Asignados a familia', (string) $stats['family']],
            ['Asignados a subcategoría', (string) $stats['subcategory']],
            ['Sin clasificar (quedan en cuarentena)', (string) $stats['unmapped']],
            ['Modo', $apply ? 'aplicado' : 'simulación'],
        ]);

        if ($this->sample !== []) {
            $this->table(['Producto', 'Destino V4.3', 'Score'], $this->sample);
        }

        if (! $apply) {
            $this->warn('Simulación: no se escribió el árbol ni se movieron productos. Ejecuta con --apply.');
        }
    }
}
