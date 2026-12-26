<?php

namespace App\Models;

use App\Enums\ProductAvailability;
use App\Services\Media\CloudinaryService;
use App\Support\CatalogTextSanitizer;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\Searchable;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Product extends Model
{
    use HasSlug, Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'obrava_sku',
        'api_source_id',
        'external_id',
        'category_id',
        'brand_id',
        'sku',
        'mpn',
        'gtin',
        'name',
        'slug',
        'original_name',
        'short_description',
        'description',
        'price',
        'compare_at_price',
        'stock',
        'availability',
        'lead_time_days',
        'unit',
        'pack_factor',
        'norm_standard',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'volumetric_weight_kg',
        'is_fragile',
        'is_hazardous',
        'is_stackable',
        'requires_pallet_or_crane',
        'origin_region',
        'origin_commune',
        'is_active',
        'is_featured',
        'has_authorized_image',
        'content_hash',
        'locked_fields',
        'synced_at',
    ];

    /**
     * Never expose B2B price or internal hashes directly via default array/JSON output.
     *
     * @var list<string>
     */
    protected $hidden = [
        'price',
        'compare_at_price',
        'content_hash',
        'locked_fields',
        'original_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'availability' => ProductAvailability::class,
            'lead_time_days' => 'integer',
            'pack_factor' => 'integer',
            'weight_kg' => 'float',
            'length_cm' => 'float',
            'width_cm' => 'float',
            'height_cm' => 'float',
            'volumetric_weight_kg' => 'float',
            'is_fragile' => 'boolean',
            'is_hazardous' => 'boolean',
            'is_stackable' => 'boolean',
            'requires_pallet_or_crane' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'has_authorized_image' => 'boolean',
            'locked_fields' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Product $product): void {
            if (! $product->obrava_sku) {
                $product->forceFill([
                    'obrava_sku' => sprintf('OBR-%06d', $product->id),
                ])->saveQuietly();
            }
        });
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'obrava_sku' => $this->obrava_sku,
            'name' => $this->name,
            'sku' => $this->sku,
            'mpn' => $this->mpn,
            'gtin' => $this->gtin,
            'norm_standard' => $this->norm_standard,
            'short_description' => $this->short_description,
            'description' => $this->description,
        ];
    }

    public function isFieldLocked(string $field): bool
    {
        return in_array($field, $this->locked_fields ?? [], true);
    }

    /**
     * Código visible al cliente: siempre el interno OBR; si un registro
     * antiguo aún no tiene OBR, cae al SKU de proveedor como último recurso.
     */
    public function displaySku(): string
    {
        return trim((string) ($this->obrava_sku ?: $this->sku));
    }

    public function hasShippingDimensions(): bool
    {
        return $this->weight_kg !== null
            && $this->weight_kg > 0
            && $this->length_cm !== null
            && $this->width_cm !== null
            && $this->height_cm !== null;
    }

    public function billableWeightKg(): ?float
    {
        if ($this->weight_kg === null && $this->volumetric_weight_kg === null) {
            return null;
        }

        return round(max((float) ($this->weight_kg ?? 0), (float) ($this->volumetric_weight_kg ?? 0)), 3);
    }

    public function volumeM3(): ?float
    {
        if (! $this->length_cm || ! $this->width_cm || ! $this->height_cm) {
            return null;
        }

        return round(($this->length_cm * $this->width_cm * $this->height_cm) / 1_000_000, 4);
    }

    public function apiSource(): BelongsTo
    {
        return $this->belongsTo(ApiSource::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function taxonomyProposal(): HasOne
    {
        return $this->hasOne(TaxonomyProposal::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(SupplierOffer::class);
    }

    public function supplierOffers(): HasMany
    {
        return $this->hasMany(SupplierOffer::class);
    }

    public function equivalences(): HasMany
    {
        return $this->hasMany(ProductEquivalence::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    /**
     * Atributos visibles en la ficha pública; excluye datos de
     * abastecimiento marcados como internos por los importadores.
     */
    public function publicAttributes(): HasMany
    {
        return $this->attributes()->where('is_public', true);
    }

    /**
     * Productos con contenido suficiente para competir en buscadores.
     * Sin categoría, imagen propia o descripción quedan fuera del sitemap.
     */
    public function scopeIndexable(Builder $query): Builder
    {
        $shortMin = max(1, (int) config('seo.indexability.product_min_short_description', 80));
        $descriptionMin = max(1, (int) config('seo.indexability.product_min_description', 120));

        return $query
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->where('has_authorized_image', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('images')
            ->where(function (Builder $query) use ($shortMin, $descriptionMin): void {
                $query->whereRaw('LENGTH(TRIM(short_description)) >= ?', [$shortMin])
                    ->orWhereRaw('LENGTH(TRIM(description)) >= ?', [$descriptionMin]);
            });
    }

    public function isIndexable(): bool
    {
        if (! $this->is_active || ! $this->category_id || ! $this->has_authorized_image) {
            return false;
        }

        $category = $this->relationLoaded('category')
            ? $this->category
            : $this->category()->first();

        if (! $category?->is_active) {
            return false;
        }

        $hasImage = $this->relationLoaded('images')
            ? $this->images->isNotEmpty()
            : $this->images()->exists();

        if (! $hasImage) {
            return false;
        }

        $shortMin = max(1, (int) config('seo.indexability.product_min_short_description', 80));
        $descriptionMin = max(1, (int) config('seo.indexability.product_min_description', 120));

        return strlen(trim((string) $this->short_description)) >= $shortMin
            || strlen(trim((string) $this->description)) >= $descriptionMin;
    }

    /**
     * Descripción legible para la ficha pública (limpia CSS/HTML/mojibake
     * aunque la base todavía conserve un dato antiguo).
     */
    public function displayDescription(): ?string
    {
        return CatalogTextSanitizer::clean($this->description);
    }

    public function displayShortDescription(): ?string
    {
        return CatalogTextSanitizer::clean($this->short_description)
            ?? $this->displayDescription();
    }

    public function primaryImageUrl(): ?string
    {
        if (! $this->has_authorized_image) {
            return null;
        }

        $image = $this->relationLoaded('images')
            ? $this->images->first()
            : $this->images()->first();

        if (! $image) {
            return null;
        }

        if ($image->path) {
            return Storage::disk('public')->url($image->path);
        }

        $source = $image->source_url;

        return $source !== null && MediaUrl::isOwn($source)
            ? CloudinaryService::optimizeUrl($source)
            : null;
    }
}
