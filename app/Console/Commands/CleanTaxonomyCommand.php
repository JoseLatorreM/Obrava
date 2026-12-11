<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\CategoryRedirect;
use App\Models\Product;
use App\Services\Taxonomy\TaxonomyClassifier;
use App\Services\Taxonomy\TaxonomySynchronizer;
use App\Support\Taxonomy;
use Illuminate\Console\Command;

/**
 * Lleva el catálogo a la taxonomía pública: crea las 8 raíces y sus hojas,
 * reasigna productos de categorías viejas, desactiva basura y deja 301.
 */
class CleanTaxonomyCommand extends Command
{
    protected $signature = 'obrava:taxonomy-cleanup
                            {--dry-run : Muestra el plan sin modificar datos}
                            {--deactivate-thin : Desactiva hojas con menos SKU que el mínimo}';

    protected $description = 'Sanea la taxonomía del catálogo según config/taxonomy.php';

    public function handle(TaxonomySynchronizer $synchronizer, TaxonomyClassifier $classifier): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun) {
            $synchronizer->ensureCategories();
        }

        $targetSlugs = Taxonomy::targetSlugs();
        $targetIds = $dryRun
            ? []
            : Category::query()->whereIn('slug', $targetSlugs)->pluck('id', 'slug')->all();

        $oldCategories = Category::query()
            ->whereNotIn('slug', $targetSlugs)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'is_active']);

        $rows = [];
        $reassigned = 0;
        $deactivated = 0;
        $redirects = 0;

        foreach ($oldCategories as $category) {
            $targetSlug = $classifier->classify(
                $category->name,
                null,
                Taxonomy::isBrandCategory($category->slug) ? $category->name : null,
            );

            if (! isset($targetIds[$targetSlug]) && ! $dryRun) {
                $targetSlug = Taxonomy::fallbackLeaf();
            }

            $productCount = $category->products()->count();

            $rows[] = [
                $category->slug,
                $category->name,
                (string) $productCount,
                $targetSlug,
                $this->reason($category->slug),
            ];

            if ($dryRun) {
                continue;
            }

            $targetId = $targetIds[$targetSlug] ?? null;

            if ($targetId === null) {
                continue;
            }

            if ($productCount > 0) {
                $reassigned += $category->products()->update(['category_id' => $targetId]);
            }

            if ($category->is_active) {
                $deactivated++;
            }

            $category->update(['is_active' => false, 'is_featured' => false]);

            CategoryRedirect::updateOrCreate(
                ['from_slug' => $category->slug],
                ['to_slug' => $targetSlug],
            );

            $redirects++;
        }

        if (! $dryRun) {
            $reassigned += $this->moveProductsFromRoots($classifier, $targetIds);
            $reassigned += $this->assignUncategorized($targetIds);
            $this->deactivateThinLeaves($targetIds);
        }

        $this->renderReport($rows, $reassigned, $deactivated, $redirects, $dryRun);

        return self::SUCCESS;
    }

    private function reason(string $slug): string
    {
        if (Taxonomy::isBlacklisted($slug)) {
            return 'lista negra';
        }

        if (Taxonomy::isBrandCategory($slug)) {
            return 'marca como categoría';
        }

        return 'fuera de taxonomía';
    }

    /**
     * @param  array<string, int>  $targetIds
     */
    private function moveProductsFromRoots(TaxonomyClassifier $classifier, array $targetIds): int
    {
        $moved = 0;

        foreach (Taxonomy::roots() as $root) {
            $rootId = $targetIds[$root['slug']] ?? null;

            if ($rootId === null) {
                continue;
            }

            Product::query()
                ->where('category_id', $rootId)
                ->select(['id', 'name', 'brand_id'])
                ->with('brand')
                ->chunkById(200, function ($products) use ($classifier, $root, $targetIds, &$moved): void {
                    $groups = [];

                    foreach ($products as $product) {
                        $slug = $classifier->classify($root['name'], $product->name, $product->brand?->name);
                        $slug = isset($targetIds[$slug]) ? $slug : $root['default_leaf'];
                        $groups[$slug][] = $product->id;
                    }

                    foreach ($groups as $slug => $ids) {
                        $moved += Product::query()->whereIn('id', $ids)->update(['category_id' => $targetIds[$slug]]);
                    }
                });
        }

        return $moved;
    }

    /**
     * @param  array<string, int>  $targetIds
     */
    private function assignUncategorized(array $targetIds): int
    {
        $fallbackId = $targetIds[Taxonomy::fallbackLeaf()] ?? null;

        if ($fallbackId === null) {
            return 0;
        }

        return Product::query()->whereNull('category_id')->update(['category_id' => $fallbackId]);
    }

    /**
     * @param  array<string, int>  $targetIds
     */
    private function deactivateThinLeaves(array $targetIds): void
    {
        $minimum = Taxonomy::minProductsPerLeaf();

        if ($this->option('deactivate-thin')) {
            foreach (Taxonomy::leaves() as $slug => $leaf) {
                $id = $targetIds[$slug] ?? null;

                if ($id === null) {
                    continue;
                }

                $count = Product::query()->where('category_id', $id)->where('is_active', true)->count();

                if ($count < $minimum) {
                    Category::query()->whereKey($id)->update(['is_active' => false]);
                }
            }
        }

        $this->reportThinLeaves();
    }

    private function reportThinLeaves(): void
    {
        $minimum = Taxonomy::minProductsPerLeaf();
        $thin = [];

        foreach (Taxonomy::leaves() as $slug => $leaf) {
            $count = Product::query()
                ->whereHas('category', fn ($query) => $query->where('slug', $slug))
                ->where('is_active', true)
                ->count();

            if ($count < $minimum) {
                $thin[] = [$slug, (string) $count];
            }
        }

        if ($thin === []) {
            return;
        }

        $this->warn('Hojas bajo el mínimo de '.$minimum.' SKU (candidatas a fusión):');

        $this->table(['Hoja', 'SKU activos'], array_slice($thin, 0, 20));
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string}>  $rows
     */
    private function renderReport(array $rows, int $reassigned, int $deactivated, int $redirects, bool $dryRun): void
    {
        $this->table(['Raíces', 'Hojas', 'Modo'], [
            [(string) count(Taxonomy::roots()), (string) count(Taxonomy::leaves()), $dryRun ? 'simulación' : 'aplicado'],
        ]);

        if ($rows !== []) {
            $this->table(['Slug', 'Nombre', 'Productos', 'Destino', 'Motivo'], array_slice($rows, 0, 40));

            if (count($rows) > 40) {
                $this->line('… y '.(count($rows) - 40).' categorías más.');
            }
        }

        $this->table(['Métrica', 'Valor'], [
            ['Categorías fuera de la taxonomía', (string) count($rows)],
            ['Productos reasignados', (string) $reassigned],
            ['Categorías desactivadas', (string) $deactivated],
            ['Redirecciones 301', (string) $redirects],
        ]);

        if ($dryRun) {
            $this->warn('Dry run: no se modificó ningún dato.');
        }
    }
}
