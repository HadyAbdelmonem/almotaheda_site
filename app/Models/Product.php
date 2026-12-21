<?php

namespace App\Models;

use App\Support\ArabicNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    protected $guarded = ['id'];

    /** Admin-only fields that must never be serialized to the storefront (spec §9). */
    protected $hidden = ['cost_price'];

    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'sale_ends_at' => 'datetime',
            'min_order_quantity' => 'decimal:3',
            'quantity_step' => 'decimal:3',
            'max_order_quantity' => 'decimal:3',
            'stock_quantity' => 'decimal:3',
            'low_stock_threshold' => 'decimal:3',
            'sales_count' => 'decimal:3',
            'has_variants' => 'boolean',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * The product's URL segment: "led-9w-1573" (slug + id).
     *
     * The id is what keeps a link working after the slug is renamed; the slug
     * is what a shopper (and a search engine) reads. Same shape as noon.com
     * (owner decision, 22 Dec 2026).
     */
    public function urlKey(): string
    {
        $slug = trim((string) $this->slug);

        return $slug !== '' ? $slug.'-'.$this->getKey() : (string) $this->getKey();
    }

    /** Every generated product URL uses the slug + id form. */
    public function getRouteKey(): mixed
    {
        return $this->urlKey();
    }

    /**
     * Resolve a product URL segment back to an active product.
     *
     * Accepts the canonical "slug-id", an old "/products/{slug}" link, and a
     * link left behind by a rename ("old-slug-{id}"). Null when nothing
     * matches, so the page can answer 404.
     */
    public static function findByUrlKey(string $key): ?self
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }

        // An exact slug wins: slugs are unique, so an old "/products/led-9w"
        // still opens the right product even when "9w" looks like an id.
        $bySlug = static::query()->where('slug', $key)->where('is_active', true)->first();
        if ($bySlug !== null) {
            return $bySlug;
        }

        // Otherwise the trailing number is the id, which is the whole point of
        // carrying it: a renamed slug does not break the old link.
        if (preg_match('/^(.*)-(\d+)$/', $key, $matches) === 1) {
            return static::query()->whereKey((int) $matches[2])->where('is_active', true)->first();
        }

        return null;
    }

    /**
     * True when DukkanOS owns this product's stock, so the bridge must ask
     * DukkanOS to accept the sale. Site-owned products never touch the bridge.
     */
    public function isDukkanosStockOwned(): bool
    {
        return (string) ($this->stock_owner ?? 'site') === 'dukkonos';
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->catalog_identity = ArabicNormalizer::catalogIdentity(
                $product->model_code,
                $product->brand_id !== null ? (string) $product->brand_id : ($product->brand?->name ?? '')
            );
            $product->search_text = self::buildSearchText($product);
        });

        // The sitemap is cached for an hour; a product change makes it stale.
        static::saved(fn () => Cache::forget('sitemap:xml'));
        static::deleted(fn () => Cache::forget('sitemap:xml'));
    }

    public static function buildSearchText(Product $product): string
    {
        $parts = [$product->name, $product->model_code, $product->brand?->name];
        if ($product->relationLoaded('variants')) {
            foreach ($product->variants as $variant) {
                $parts[] = $variant->sku;
            }
        }

        // Separators become spaces so a model code stored as `ELSW-CAB-2X1_5`
        // is found by the same code typed with a dot, a hyphen or a space.
        return ArabicNormalizer::unifySeparators(
            ArabicNormalizer::normalize(implode(' ', array_filter($parts)))
        );
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ProductPriceTier::class);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function effectiveLowStockThreshold(): string
    {
        return (string) ($this->low_stock_threshold ?? setting('low_stock_default', 5));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['thumb' => 400, 'medium' => 800, 'large' => 1200] as $name => $width) {
            $this->addMediaConversion($name)->width($width)->format('webp')->nonQueued();
        }
    }
}
