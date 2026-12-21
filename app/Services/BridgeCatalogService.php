<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\ArabicNormalizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Applies the catalog DukkanOS sends: a product created there appears here.
 *
 * Rules, in order of importance:
 *  - a row that existed before the bridge is never overwritten and never
 *    duplicated; it is reported as "linked" and left exactly as it is;
 *  - only rows the bridge itself created are updated (name, brand, category,
 *    price, stock, active flag) - photos, gallery, text, meta and sale price
 *    are never touched;
 *  - the bridge never changes visibility: a new product arrives hidden and
 *    only the shop owner publishes it from the admin; nothing is ever
 *    deleted here either, and a product the owner deleted stays deleted;
 *  - only products created in DukkanOS after the bridge went live are
 *    created here, so switching the push on does not dump the whole shop
 *    catalog onto the site.
 */
final class BridgeCatalogService
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{created: int, updated: int, linked: array<int, string>, hidden: int, skipped: array<int, array{sku: string, reason: string}>}
     */
    public function apply(array $items): array
    {
        $created = 0;
        $updated = 0;
        $hidden = 0;
        $linked = [];
        $skipped = [];
        $seen = [];
        $since = $this->since();

        foreach ($items as $item) {
            $sku = trim((string) ($item['sku'] ?? ''));
            if ($sku === '') {
                continue;
            }
            $seen[] = mb_strtoupper($sku);

            $product = Product::withTrashed()
                ->whereRaw('UPPER(TRIM(model_code)) = ?', [mb_strtoupper($sku)])
                ->first();

            if ($product !== null && ! $product->dukkonos_source) {
                // Existed on the site before the bridge: link, never overwrite.
                $linked[] = $sku;

                continue;
            }

            if ($product === null && ! $this->createdAfter($item, $since)) {
                continue; // older than the bridge: not pushed, not created
            }

            $fields = $this->fieldsFor($item);
            if ($fields === null) {
                $skipped[] = ['sku' => $sku, 'reason' => 'no_price_or_name'];

                continue;
            }

            try {
                if ($product === null) {
                    $product = new Product;
                    $product->fill($fields + [
                        'model_code' => $sku,
                        'slug' => $this->uniqueSlug($sku, null),
                        'dukkonos_source' => true,
                        // DukkanOS created it, so DukkanOS owns its stock.
                        'stock_owner' => 'dukkonos',
                        // Arrives hidden, always. Publishing is the shop
                        // owner's decision in the admin, never the bridge's.
                        'is_active' => false,
                    ]);
                    $product->save();
                    $created++;
                } else {
                    if ($product->trashed()) {
                        // The owner deleted this product here on purpose, and
                        // the bridge brings the row back on every pull: silently
                        // restoring it undid that decision. Leave it in the
                        // trash and report why (audit, 21 Dec 2026).
                        $skipped[] = ['sku' => $sku, 'reason' => 'trashed_by_admin'];

                        continue;
                    }
                    // A product the shop already carries keeps its brand: a
                    // rename in the admin must never be undone by the next
                    // pull, and must never orphan the product either.
                    $fields['brand_id'] = $product->brand_id ?? $fields['brand_id'];
                    $product->fill($fields);
                    $product->dukkonos_source = true;
                    $product->save();
                    $updated++;
                }
            } catch (\Throwable $e) {
                Log::warning('dukkonos bridge: product push failed', ['sku' => $sku, 'error' => $e->getMessage()]);
                $skipped[] = ['sku' => $sku, 'reason' => 'save_failed'];
            }
        }

        return ['created' => $created, 'updated' => $updated, 'linked' => $linked, 'hidden' => $hidden, 'skipped' => $skipped];
    }

    /**
     * Only the columns the bridge owns. Everything else on the row (photos,
     * gallery, description, meta, sale price, cost, variants) is left alone.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function fieldsFor(array $item): ?array
    {
        $name = trim((string) ($item['name'] ?? ''));
        $price = $item['price'] ?? null;
        if ($name === '' || $price === null || $price === '' || ! is_numeric($price)) {
            return null;
        }

        $category = $this->category((string) ($item['category'] ?? ''), (string) ($item['category_parent'] ?? ''));
        if ($category === null) {
            return null;
        }

        $unitCode = $this->unitCode((string) ($item['unit'] ?? ''));
        $priceValue = number_format((float) $price, 2, '.', '');

        return [
            'category_id' => $category->id,
            'brand_id' => $this->brand((string) ($item['brand'] ?? ''))?->id,
            'name' => $name,
            'unit_code' => $unitCode,
            'min_order_quantity' => (string) config("units.{$unitCode}.default_min", '1'),
            'quantity_step' => (string) config("units.{$unitCode}.default_step", '1'),
            'price' => $priceValue,
            'dukkonos_price' => $priceValue,
            'stock_quantity' => number_format(max(0.0, (float) ($item['stock'] ?? 0)), 3, '.', ''),
            'track_stock' => true,
            'dukkonos_synced_at' => now(),
        ];
    }

    private function unitCode(string $unitName): string
    {
        $needle = ArabicNormalizer::normalize($unitName);
        foreach ((array) config('units', []) as $code => $spec) {
            if ($needle !== '' && ArabicNormalizer::normalize((string) ($spec['label_ar'] ?? '')) === $needle) {
                return (string) $code;
            }
        }

        return 'piece';
    }

    private function brand(string $brandName): ?Brand
    {
        $brandName = trim($brandName);
        if ($brandName === '') {
            return null;
        }
        $normalized = ArabicNormalizer::normalize($brandName);
        foreach (Brand::query()->get() as $brand) {
            if (ArabicNormalizer::normalize((string) $brand->name) === $normalized) {
                return $brand;
            }
        }
        // Same brand under a different script (a rename in the admin): the
        // slug is the stable key, so an Arabic name that transliterates to an
        // existing brand's slug resolves to that brand instead of a duplicate.
        $slug = Str::slug($brandName);
        if ($slug !== '') {
            $bySlug = Brand::query()->where('slug', $slug)->first();
            if ($bySlug !== null) {
                return $bySlug;
            }
        }
        // The Arabic name the brand is known by in DukkanOS. This is what
        // keeps a brand renamed to its international name from being
        // duplicated on the next pull.
        $byAlias = Brand::query()->whereNotNull('name_ar')->get()
            ->first(fn (Brand $b) => ArabicNormalizer::normalize((string) $b->name_ar) === $normalized);
        if ($byAlias !== null) {
            return $byAlias;
        }

        // Same rule as the importer: a brand the site did not have is created
        // active, so its products never end up on a brand page that 404s.
        $slug = Str::slug($brandName) ?: 'brand-'.substr(hash('sha256', $brandName), 0, 8);
        if (Brand::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.substr(hash('sha256', $brandName.microtime()), 0, 6);
        }

        $created = Brand::create(['name' => $brandName, 'slug' => $slug, 'is_active' => true]);
        // A brand the bridge had to invent means the source name matched
        // nothing here: the next orphan shows up as this line in the log
        // instead of as a filter that silently stops returning products.
        Log::warning('dukkonos bridge: brand created from source name', [
            'source_name' => $brandName,
            'brand_id' => $created->id,
            'slug' => $slug,
        ]);

        return $created;
    }

    private function category(string $categoryName, string $parentName): ?Category
    {
        $categoryName = trim($categoryName);
        if ($categoryName === '') {
            return null;
        }
        $parent = $parentName !== '' ? $this->categoryRow($parentName, null) : null;
        $existing = $this->categoryRow($categoryName, $parent?->id);
        if ($existing !== null) {
            return $existing;
        }

        $slug = Str::slug($categoryName) ?: 'cat-'.substr(hash('sha256', $categoryName), 0, 8);
        if (Category::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.substr(hash('sha256', $categoryName.microtime()), 0, 6);
        }

        return Category::create([
            'parent_id' => $parent?->id,
            'name' => $categoryName,
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    /**
     * Find the site's own category for a DukkanOS one. The name is what
     * matters, not the level: the site keeps some sections under a parent
     * where DukkanOS has them at the top, and matching on the parent as well
     * created a duplicate section with the same name. Same parent first,
     * then a top-level section, then any section with that name.
     */
    private function categoryRow(string $name, ?int $parentId): ?Category
    {
        $normalized = ArabicNormalizer::normalize($name);
        $sameName = Category::query()->get()
            ->filter(fn (Category $category): bool => ArabicNormalizer::normalize((string) $category->name) === $normalized);

        if ($sameName->isEmpty()) {
            return null;
        }

        // The site's own section is always the older row: the bridge only ever
        // creates one when the name is genuinely new to the site.
        // The level is deliberately ignored: the site keeps sections under a
        // parent where DukkanOS has them at the top, and matching the level as
        // well is what created a second section with the same name. The site's
        // own row is always the older one.
        return $sameName->sortBy('id')->first();
    }

    /** @param  array<string, mixed>  $item */
    private function createdAfter(array $item, ?Carbon $since): bool
    {
        if ($since === null) {
            return false; // no cutoff configured: never create, only update
        }
        $created = (string) ($item['created_at'] ?? '');
        if ($created === '') {
            return false;
        }

        try {
            return Carbon::parse($created)->greaterThanOrEqualTo($since);
        } catch (\Throwable) {
            return false;
        }
    }

    private function since(): ?Carbon
    {
        $value = trim((string) config('bridge.catalog_since', ''));
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function uniqueSlug(string $modelCode, ?int $ignoreId): string
    {
        $base = Str::slug($modelCode) ?: 'product-'.substr(hash('sha256', $modelCode), 0, 8);
        $slug = $base;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
