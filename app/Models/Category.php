<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Category extends Model
{
    use HasSlug;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'taxonomy_code',
        'parent_id',
        'taxonomy_level',
        'taxonomy_type',
        'api_source_id',
        'external_id',
        'name',
        'slug',
        'description',
        'image_path',
        'sort_order',
        'is_active',
        'is_featured',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taxonomy_level' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * IDs de la categoría y todos sus descendientes (hasta 3 niveles).
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $ids = [(int) $this->id];
        $frontier = [(int) $this->id];

        while ($frontier !== []) {
            $children = self::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $children = array_values(array_diff($children, $ids));

            if ($children === []) {
                break;
            }

            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return $ids;
    }

    /**
     * Una categoría sin copy propio necesita suficientes productos para
     * aportar valor; si no, queda noindex hasta que se enriquezca.
     */
    public function isIndexable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $minDescription = max(1, (int) config('seo.indexability.category_min_description', 120));
        $hasCopy = strlen(trim((string) $this->description)) >= $minDescription;

        $products = Product::query()
            ->whereIn('category_id', $this->descendantIds())
            ->where('is_active', true);

        if ($hasCopy) {
            return $products->exists();
        }

        $minProducts = max(1, (int) config('seo.indexability.category_min_products', 10));

        return $products->count() >= $minProducts;
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->preventOverwrite();
    }

    /**
     * Categoría raíz de la rama (área V4.3) a la que pertenece esta categoría.
     */
    public function root(): ?self
    {
        $category = $this;

        while ($category->parent !== null) {
            $category = $category->parent;
        }

        return $category;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
