<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Support\CategorySlugShortener;
use App\Support\TaxonomyV43;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Acorta los slugs V4.3 de subcategorías y familias a máximo 4 palabras y
 * deja redirecciones 301 desde las URLs anteriores.
 *
 * Las categorías legacy inactivas que ocupaban el slug corto se renombran
 * a `legacy-*` para liberar la URL limpia sin borrar historial.
 */
class ShortenCategorySlugsCommand extends Command
{
    protected $signature = 'obrava:shorten-category-slugs
                            {--apply : Aplica los cambios en categorías y redirecciones 301}';

    protected $description = 'Acorta slugs V4.3 no raíz y crea redirecciones 301';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $categories = Category::query()
            ->whereNotNull('taxonomy_code')
            ->where('taxonomy_level', '>', 1)
            ->orderBy('id')
            ->get(['id', 'taxonomy_code', 'slug', 'name']);

        $targets = $this->targets($categories);
        $mapping = [];

        foreach ($categories as $category) {
            $target = $targets[(int) $category->id] ?? null;

            if ($target !== null && $target !== $category->slug) {
                $mapping[$category->slug] = $target;
            }
        }

        $legacyConflicts = $this->legacyConflicts($targets);

        if ($apply && ($mapping !== [] || $legacyConflicts !== [])) {
            DB::transaction(function () use ($categories, $targets, $mapping, $legacyConflicts): void {
                $this->renameLegacyConflicts($legacyConflicts);
                $this->updateCategorySlugs($categories, $targets);
                $this->syncRedirects($mapping, $targets);
            });
        }

        $this->table(['Métrica', 'Valor'], [
            ['Categorías V4.3 no raíz', (string) $categories->count()],
            ['Slugs a cambiar', (string) count($mapping)],
            ['Legacy liberados', (string) count($legacyConflicts)],
            ['Redirecciones 301', $apply ? 'sincronizadas' : 'simulación'],
            ['Modo', $apply ? 'aplicado' : 'simulación'],
        ]);

        if (! $apply) {
            $this->warn('Dry run: no se modificaron categorías ni redirecciones. Usa --apply.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  iterable<Category>  $categories
     * @return array<int, string>
     */
    private function targets(iterable $categories): array
    {
        $reserved = array_fill_keys(TaxonomyV43::rootSlugs(), true);
        $v43Slugs = [];

        foreach ($categories as $category) {
            $v43Slugs[(string) $category->slug] = (int) $category->id;
        }

        $targets = [];

        foreach ($categories as $category) {
            $base = CategorySlugShortener::slugFor((string) $category->name);
            $target = $base;
            $suffix = 2;

            while (isset($reserved[$target]) || (
                isset($v43Slugs[$target]) && $v43Slugs[$target] !== (int) $category->id
            )) {
                $target = $base.'-'.$suffix;
                $suffix++;
            }

            $reserved[$target] = true;
            $targets[(int) $category->id] = $target;
        }

        return $targets;
    }

    /**
     * @param  array<int, string>  $targets
     * @return array<int, string> id legacy => slug provisional
     */
    private function legacyConflicts(array $targets): array
    {
        $targetSlugs = array_values($targets);
        $existingSlugs = array_fill_keys(Category::query()->pluck('slug')->all(), true);
        $renames = [];

        $conflicts = Category::query()
            ->whereIn('slug', $targetSlugs)
            ->get(['id', 'slug'])
            ->filter(static fn (Category $category): bool => ($targets[(int) $category->id] ?? null) !== $category->slug);

        foreach ($conflicts as $category) {
            $legacySlug = 'legacy-'.$category->slug.'-'.$category->id;
            $suffix = 2;

            while (isset($existingSlugs[$legacySlug])) {
                $legacySlug = 'legacy-'.$category->slug.'-'.$category->id.'-'.$suffix;
                $suffix++;
            }

            $existingSlugs[$legacySlug] = true;
            $renames[(int) $category->id] = $legacySlug;
        }

        return $renames;
    }

    /**
     * @param  array<int, string>  $renames
     */
    private function renameLegacyConflicts(array $renames): void
    {
        foreach ($renames as $id => $slug) {
            DB::table('categories')
                ->where('id', $id)
                ->update(['slug' => $slug, 'updated_at' => now()]);
        }
    }

    /**
     * @param  iterable<Category>  $categories
     * @param  array<int, string>  $targets
     */
    private function updateCategorySlugs(iterable $categories, array $targets): void
    {
        foreach ($categories as $category) {
            $target = $targets[(int) $category->id] ?? null;

            if ($target === null || $target === $category->slug) {
                continue;
            }

            DB::table('categories')
                ->where('id', $category->id)
                ->update(['slug' => $target, 'updated_at' => now()]);
        }
    }

    /**
     * @param  array<string, string>  $mapping slug antiguo => slug nuevo
     * @param  array<int, string>  $targets
     */
    private function syncRedirects(array $mapping, array $targets): void
    {
        if ($mapping === []) {
            return;
        }

        $targetSet = array_fill_keys(array_values($targets), true);

        DB::table('category_redirects')
            ->whereIn('from_slug', array_keys($targetSet))
            ->delete();

        $final = [];
        $now = now();

        foreach (DB::table('category_redirects')->get(['from_slug', 'to_slug']) as $redirect) {
            $from = (string) $redirect->from_slug;
            $to = $mapping[(string) $redirect->to_slug] ?? (string) $redirect->to_slug;

            if ($from !== $to && ! isset($targetSet[$from])) {
                $final[$from] = $to;
            }
        }

        foreach ($mapping as $old => $new) {
            if ($old !== $new && ! isset($targetSet[$old])) {
                $final[$old] = $new;
            }
        }

        DB::table('category_redirects')->delete();

        $rows = [];

        foreach ($final as $from => $to) {
            $rows[] = [
                'from_slug' => $from,
                'to_slug' => $to,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('category_redirects')->insert($chunk);
        }
    }
}
