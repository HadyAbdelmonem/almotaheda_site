<?php

namespace App\Services;

use App\Enums\StockMovementReason;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Product;
use App\Support\ArabicNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Excel catalog import/export (spec 7.1).
 *
 * Upsert key is the deterministic catalog_identity (normalized
 * model_code + brand id, or an empty brand key when brand is null),
 * exactly as computed by the Product model on save. Rows are processed
 * in chunks of at most 200 per call so one HTTP request never processes
 * a whole large file; the caller (the admin Livewire page) loops.
 */
class ProductImportService
{
    public const MAX_ROWS_PER_REQUEST = 200;

    public const MAX_ROWS_PER_FILE = 5000;

    /** Exact template/export header (spec 7.1), in order. */
    public const HEADERS = [
        'name', 'model_code', 'brand', 'category', 'subcategory',
        'cost_price', 'price', 'sale_price', 'stock_quantity', 'unit_code',
        'min_order_quantity', 'quantity_step', 'max_order_quantity',
        'specs', 'attributes', 'short_description',
    ];

    /**
     * Owner answers for look-alike names: "cat|مراوح" => "existing:12" or "new".
     * Set by the import page after the owner reviews the preview list.
     *
     * @var array<string, string>
     */
    private array $overrides = [];

    public function __construct(
        private readonly QuantityService $quantities,
        private readonly CatalogAttributeService $attributeService,
        private readonly StockService $stock,
    ) {}

    /** @param array<string, string> $overrides */
    public function setTaxonomyOverrides(array $overrides): void
    {
        $this->overrides = $overrides;
    }

    private function overrideFor(string $type, string $name): ?string
    {
        $key = $type.'|'.ArabicNormalizer::normalize($name);

        return $this->overrides[$key] ?? null;
    }

    /**
     * Process a slice of data rows (each row is a list of cells in
     * HEADERS order). Returns per-chunk tallies and failed rows.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{created: int, updated: int, failed: array<int, array{row: int, model_code: string, reason: string}>}
     */
    public function processChunk(array $rows, int $offset, int $limit = self::MAX_ROWS_PER_REQUEST): array
    {
        $limit = max(1, min($limit, self::MAX_ROWS_PER_REQUEST));
        $slice = array_slice($rows, $offset, $limit);
        $result = ['created' => 0, 'updated' => 0, 'failed' => []];

        foreach ($slice as $i => $cells) {
            $rowNumber = $offset + $i + 2; // +1 header, +1 for 1-based rows
            $data = $this->mapRow(is_array($cells) ? array_values($cells) : []);
            try {
                $outcome = $this->importRow($data);
                $result[$outcome]++;
            } catch (\Throwable $e) {
                $result['failed'][] = [
                    'row' => $rowNumber,
                    'model_code' => (string) ($data['model_code'] ?? ''),
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return $result;
    }

    /**
     * Public view of the row mapper, used by the combined (rows + images)
     * import so both flows read a spreadsheet cell-for-cell identically.
     *
     * @param  array<int, mixed>  $cells
     * @return array<string, mixed>
     */
    public function mapCells(array $cells): array
    {
        return $this->mapRow($cells);
    }

    /**
     * Validate and plan one row WITHOUT writing anything: the row is imported
     * inside a transaction that is always rolled back, so the combined import
     * can preview "create / update / error" exactly as the real run would.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidArgumentException
     */
    public function dryRunRow(array $data): string
    {
        DB::beginTransaction();
        try {
            return $this->importRow($data);
        } finally {
            DB::rollBack();
        }
    }

    /** @param array<int, mixed> $cells */
    private function mapRow(array $cells): array
    {
        $data = [];
        foreach (self::HEADERS as $index => $key) {
            $value = $cells[$index] ?? null;
            $data[$key] = is_string($value) ? trim($value) : $value;
        }

        return $data;
    }

    /**
     * Import one row. Returns 'created' or 'updated'.
     *
     * @throws InvalidArgumentException with an Arabic, admin-actionable reason.
     */
    public function importRow(array $data): string
    {
        $name = (string) ($data['name'] ?? '');
        $modelCode = (string) ($data['model_code'] ?? '');
        if ($name === '' || $modelCode === '') {
            throw new InvalidArgumentException('اسم المنتج وكود الموديل مطلوبان.');
        }

        $unitCode = (string) ($data['unit_code'] ?? 'piece');
        if (! array_key_exists($unitCode, config('units', []))) {
            throw new InvalidArgumentException("وحدة بيع غير صالحة: {$unitCode}");
        }

        $price = $data['price'] ?? null;
        if ($price === null || $price === '' || ! is_numeric($price)) {
            throw new InvalidArgumentException('سعر البيع مطلوب ويجب أن يكون رقماً.');
        }

        $category = $this->resolveCategory((string) ($data['category'] ?? ''), (string) ($data['subcategory'] ?? ''));

        $brand = $this->resolveBrand((string) ($data['brand'] ?? ''));

        $minQty = $this->decimalOrDefault($data['min_order_quantity'] ?? null, (string) config("units.{$unitCode}.default_min", '1'));
        $step = $this->decimalOrDefault($data['quantity_step'] ?? null, (string) config("units.{$unitCode}.default_step", '1'));
        $maxQty = ($data['max_order_quantity'] ?? null) === null || $data['max_order_quantity'] === ''
            ? null : $this->quantities->normalize((string) $data['max_order_quantity']);

        // Validate quantity rules server-side (spec 4.11): a piece product
        // rejects a fractional step/min, a meter product may use fractions.
        try {
            $this->quantities->validate($minQty, $minQty, $step, $maxQty);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException('قواعد الكمية غير صالحة: '.$e->getMessage());
        }

        $stockQty = $this->decimalOrDefault($data['stock_quantity'] ?? null, '0');
        try {
            $this->quantities->validate($stockQty, '0', $step);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException('كمية المخزون غير صالحة: '.$e->getMessage());
        }

        $attributes = $this->parseAttributes((string) ($data['attributes'] ?? ''), $category);

        return DB::transaction(function () use ($data, $name, $modelCode, $unitCode, $price, $category, $brand, $minQty, $step, $maxQty, $stockQty, $attributes) {
            $identity = ArabicNormalizer::catalogIdentity($modelCode, $brand !== null ? (string) $brand->id : '');
            $product = Product::withTrashed()->where('catalog_identity', $identity)->first();
            $created = $product === null;
            $product ??= new Product;

            $oldStock = $created ? '0' : $this->quantities->normalize((string) $product->stock_quantity);

            $product->fill([
                'category_id' => $category->id,
                'brand_id' => $brand?->id,
                'name' => $name,
                'model_code' => $modelCode,
                'short_description' => ($data['short_description'] ?? null) ?: null,
                'cost_price' => $this->decimalOrDefault($data['cost_price'] ?? null, '0'),
                'price' => $price,
                'sale_price' => ($data['sale_price'] ?? null) === null || $data['sale_price'] === '' ? null : $data['sale_price'],
                'stock_quantity' => $stockQty,
                'unit_code' => $unitCode,
                'min_order_quantity' => $minQty,
                'quantity_step' => $step,
                'max_order_quantity' => $maxQty,
                'specs' => $this->parseSpecs((string) ($data['specs'] ?? '')),
            ]);
            if ($created || ! $product->slug) {
                $product->slug = $this->uniqueSlug($modelCode, $product->id);
            }
            if ($product->trashed()) {
                $product->restore();
            }
            // Search-engine fields are generated from the product data when the
            // row (or a previous edit) does not already carry them, so every
            // imported product is indexable without hand work. An existing
            // meta value is never overwritten by an import.
            if (blank($product->meta_title) || blank($product->meta_description)) {
                $meta = self::metaFor($name, $modelCode, (string) ($data['short_description'] ?? ''));
                if (blank($product->meta_title)) {
                    $product->meta_title = $meta['title'];
                }
                if (blank($product->meta_description)) {
                    $product->meta_description = $meta['description'];
                }
            }
            $product->save();

            // Structured technical attribute values (spec 4.12).
            foreach ($attributes as [$attribute, $value]) {
                $column = match ($attribute->data_type) {
                    'number' => 'value_number',
                    'boolean' => 'value_boolean',
                    default => 'value_text',
                };
                $payload = [
                    'value_text' => null, 'value_number' => null,
                    'value_boolean' => null, 'value_label_snapshot' => null,
                ];
                $payload[$column] = $attribute->data_type === 'boolean'
                    ? in_array($value, [true, 1, '1', 'true'], true)
                    : $value;
                if ($attribute->data_type === 'select') {
                    $option = collect($attribute->options ?? [])->firstWhere('value', (string) $value);
                    $payload['value_label_snapshot'] = $option['label'] ?? (string) $value;
                }
                $product->attributeValues()->updateOrCreate(
                    ['category_attribute_id' => $attribute->id],
                    $payload
                );
            }

            // Stock differences from import are audited (spec 7.1).
            if ($this->quantities->compare($oldStock, $stockQty) !== 0) {
                $diff = $this->quantities->compare($stockQty, $oldStock) > 0
                    ? $this->quantities->sub($stockQty, $oldStock)
                    : '-'.$this->quantities->sub($oldStock, $stockQty);
                $this->stock->recordMovement($product, null, $diff, StockMovementReason::Import, null, 'Excel import');
            }

            return $created ? 'created' : 'updated';
        });
    }

    /**
     * Search-engine title and description built only from the product's own
     * data (name, model code, short description) plus the store name. No
     * claims, prices or keywords are invented.
     *
     * @return array{title: string, description: string}
     */
    public static function metaFor(string $name, string $modelCode, string $shortDescription): array
    {
        $store = (string) setting('store_name', 'الصفا للتوريدات الكهربائية');
        $title = $name.($modelCode !== '' ? ' — '.$modelCode : '');
        if (mb_strlen($title) > 70) {
            $title = mb_substr($title, 0, 67).'…';
        }

        $body = trim($shortDescription) !== '' ? trim($shortDescription) : $name;
        $body = rtrim($body, ".، \t\n");
        $description = $body.' — '.$store.'، توصيل لـ٢٧ محافظة.';
        if (mb_strlen($description) > 300) {
            $description = mb_substr($description, 0, 297).'…';
        }

        return ['title' => $title, 'description' => $description];
    }

    /**
     * A missing category or subcategory is created instead of failing the row
     * (owner decision, 21 Dec 2026): the shop uploads a whole catalogue at once
     * and cannot stop to add every category by hand first. Names are matched on
     * their normalised form, so «مراوح» and « مروحه » are the same category.
     */
    private function resolveCategory(string $categoryName, string $subcategoryName): Category
    {
        $categoryName = trim($categoryName);
        if ($categoryName === '') {
            throw new InvalidArgumentException('التصنيف مطلوب.');
        }

        $category = $this->findCategory($categoryName, null);
        if ($category === null) {
            $category = $this->resolvedSimilarCategory($categoryName, null);
            if ($category === null) {
                $this->refuseSimilarCategory($categoryName, null);
                $category = $this->createCategory($categoryName, null);
            }
        }

        if ($subcategoryName === '') {
            return $category;
        }

        $child = $this->findCategory($subcategoryName, (int) $category->id);
        if ($child === null) {
            $child = $this->resolvedSimilarCategory($subcategoryName, (int) $category->id);
            if ($child === null) {
                $this->refuseSimilarCategory($subcategoryName, (int) $category->id);
                $child = $this->createCategory($subcategoryName, (int) $category->id);
            }
        }

        return $child;
    }

    /**
     * Root form of a name: the word without its final ة/ه and without the long
     * vowels inside. «مروحة» and «مراوح» share the root «مروح»; two names are
     * treated as the same word only when these roots are EXACTLY equal, so no
     * two different categories are ever merged by guesswork.
     */
    private static function rootKey(string $name): string
    {
        $key = ArabicNormalizer::normalize($name);
        $key = rtrim($key, 'ه');
        $key = preg_replace('/[اوي]/u', '', $key) ?? $key;

        return trim($key);
    }

    /**
     * The owner's answer for a look-alike category: reuse the existing one, or
     * nothing (null) and the caller either creates it or stops.
     */
    private function resolvedSimilarCategory(string $name, ?int $parentId): ?Category
    {
        $similar = $this->findSimilarCategory($name, $parentId);
        if ($similar === null) {
            return null;
        }

        $answer = $this->overrideFor($parentId === null ? 'cat' : 'sub', $name);
        if ($answer === 'new') {
            return null;
        }
        if ($answer !== null && str_starts_with($answer, 'existing:')) {
            return Category::query()->find((int) substr($answer, 9)) ?? $similar;
        }

        // No answer yet: the existing category wins (never a duplicate).
        return $similar;
    }

    private function findSimilarCategory(string $name, ?int $parentId): ?Category
    {
        $root = self::rootKey($name);
        $normal = ArabicNormalizer::normalize($name);
        if ($root === '') {
            return null;
        }

        $candidates = Category::query()
            ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'), fn ($q) => $q->where('parent_id', $parentId))
            ->get();

        foreach ($candidates as $candidate) {
            if (ArabicNormalizer::normalize((string) $candidate->name) === $normal) {
                continue;
            }
            if (self::rootKey((string) $candidate->name) === $root) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * A name one letter away from an existing category is NOT created: the row
     * stops and the preview asks the owner which one he means.
     */
    private function refuseSimilarCategory(string $name, ?int $parentId): void
    {
        $similar = $this->findSimilarCategory($name, $parentId);
        if ($similar === null) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'قسم مشابه موجود: %s — «%s» هيتعمل جديد ولا نستخدم الموجود؟ غيّر الاسم في الملف لاسم القسم الموجود لو عايز تستخدمه.',
            $similar->name,
            $name,
        ));
    }

    /** Same name up to Arabic spelling: spaces, tashkeel, أ/ا, ة/ه, ى/ي. */
    private function findCategory(string $name, ?int $parentId): ?Category
    {
        $key = ArabicNormalizer::normalize($name);
        if ($key === '') {
            return null;
        }

        $candidates = Category::query()
            ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'), fn ($q) => $q->where('parent_id', $parentId))
            ->get();

        foreach ($candidates as $candidate) {
            if (ArabicNormalizer::normalize((string) $candidate->name) === $key) {
                return $candidate;
            }
        }

        // A top-level name that already exists as a child is reused rather than
        // duplicated, so one catalogue never carries the same word twice.
        if ($parentId === null) {
            foreach (Category::query()->whereNotNull('parent_id')->get() as $candidate) {
                if (ArabicNormalizer::normalize((string) $candidate->name) === $key) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function createCategory(string $name, ?int $parentId): Category
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = 'cat-'.substr(hash('sha256', $name), 0, 8);
        }
        $base = $slug;
        $i = 1;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parentId,
            'is_active' => true,
            'sort_order' => (int) (Category::query()->max('sort_order') ?? 0) + 1,
        ]);
    }

    private function resolveBrand(string $brandName): ?Brand
    {
        $brandName = trim(preg_replace('/\s+/u', ' ', $brandName) ?? $brandName);
        if ($brandName === '') {
            return null;
        }

        $key = ArabicNormalizer::normalize($brandName);
        $all = Brand::query()->get();
        foreach ($all as $candidate) {
            if (ArabicNormalizer::normalize((string) $candidate->name) === $key) {
                return $candidate;
            }
        }
        $root = self::rootKey($brandName);
        foreach ($all as $candidate) {
            if ($root === '' || self::rootKey((string) $candidate->name) !== $root) {
                continue;
            }
            $answer = $this->overrideFor('brand', $brandName);
            if ($answer === 'new') {
                break;
            }
            if ($answer !== null && str_starts_with($answer, 'existing:')) {
                return Brand::query()->find((int) substr($answer, 9)) ?? $candidate;
            }

            // No answer: the existing brand wins, never a duplicate.
            return $candidate;
        }

        $slug = Str::slug($brandName) ?: 'brand-'.substr(hash('sha256', $brandName), 0, 8);
        if (Brand::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.substr(hash('sha256', $brandName.microtime()), 0, 6);
        }

        // Created active (owner decision, 21 Dec 2026): a brand that arrives with
        // the catalogue is meant to be used, not left switched off.
        return Brand::create(['name' => $brandName, 'slug' => $slug, 'is_active' => true]);
    }

    /**
     * What this row would create in the tree, WITHOUT writing anything — the
     * import preview shows it so the owner approves new categories first.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string> e.g. ['قسم: مراوح', 'ماركة: أوسا']
     */
    public function plannedTaxonomy(array $data): array
    {
        $planned = [];

        $categoryName = trim((string) ($data['category'] ?? ''));
        $subName = trim((string) ($data['subcategory'] ?? ''));
        $brandName = trim((string) ($data['brand'] ?? ''));

        if ($categoryName !== '' && $this->findCategory($categoryName, null) === null) {
            $planned[] = 'قسم رئيسي: '.$categoryName;
        }
        if ($categoryName !== '' && $subName !== '') {
            $parent = $this->findCategory($categoryName, null);
            $parentId = $parent?->id;
            if ($parentId !== null && $this->findCategory($subName, (int) $parentId) === null) {
                $planned[] = 'قسم فرعي: '.$subName.' (تحت '.$categoryName.')';
            }
        }
        if ($brandName !== '') {
            $key = ArabicNormalizer::normalize($brandName);
            $exists = Brand::query()->get()->contains(
                fn ($b): bool => ArabicNormalizer::normalize((string) $b->name) === $key
            );
            if (! $exists) {
                $planned[] = 'ماركة: '.$brandName;
            }
        }

        return $planned;
    }

    /**
     * Similar-but-not-identical names in one row, as questions for the owner.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    public function similarTaxonomy(array $data): array
    {
        $found = [];

        $categoryName = trim((string) ($data['category'] ?? ''));
        $subName = trim((string) ($data['subcategory'] ?? ''));
        $brandName = trim((string) ($data['brand'] ?? ''));

        if ($categoryName !== '' && $this->findCategory($categoryName, null) === null) {
            $similar = $this->findSimilarCategory($categoryName, null);
            if ($similar !== null) {
                $found[] = 'قسم مشابه موجود: '.$similar->name.' — «'.$categoryName.'» هيتعمل جديد ولا نستخدم الموجود؟';
            }
        }
        if ($brandName !== '' && $categoryName !== '') {
            $key = ArabicNormalizer::normalize($brandName);
            $root = self::rootKey($brandName);
            foreach (Brand::query()->get() as $candidate) {
                $same = ArabicNormalizer::normalize((string) $candidate->name) === $key;
                if (! $same && $root !== '' && self::rootKey((string) $candidate->name) === $root) {
                    $found[] = 'ماركة مشابهة موجودة: '.$candidate->name.' — «'.$brandName.'» هتتعمل جديدة ولا نستخدم الموجودة؟';
                    break;
                }
            }
        }

        return $found;
    }

    /**
     * Every look-alike name in the file, once, with the existing name it is one
     * letter away from. The page shows this list and the owner answers each line
     * (use the existing one — the default — or create a new one).
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<int, array{key: string, type: string, typed: string, existing: string, existing_id: int, action: string}>
     */
    public function taxonomyDecisions(array $rows): array
    {
        $out = [];

        foreach (array_values($rows) as $cells) {
            $data = $this->mapRow(is_array($cells) ? array_values($cells) : []);
            $category = trim((string) ($data['category'] ?? ''));
            $sub = trim((string) ($data['subcategory'] ?? ''));
            $brand = trim((string) ($data['brand'] ?? ''));

            if ($category !== '' && $this->findCategory($category, null) === null) {
                $similar = $this->findSimilarCategory($category, null);
                if ($similar !== null) {
                    $key = 'cat|'.ArabicNormalizer::normalize($category);
                    $out[$key] ??= ['key' => $key, 'type' => 'قسم رئيسي', 'typed' => $category, 'existing' => $similar->name, 'existing_id' => (int) $similar->id, 'action' => 'existing'];
                }
            }

            if ($category !== '' && $sub !== '') {
                $parent = $this->findCategory($category, null);
                if ($parent !== null && $this->findCategory($sub, (int) $parent->id) === null) {
                    $similar = $this->findSimilarCategory($sub, (int) $parent->id);
                    if ($similar !== null) {
                        $key = 'sub|'.ArabicNormalizer::normalize($sub);
                        $out[$key] ??= ['key' => $key, 'type' => 'قسم فرعي', 'typed' => $sub, 'existing' => $similar->name, 'existing_id' => (int) $similar->id, 'action' => 'existing'];
                    }
                }
            }

            if ($brand !== '') {
                $normal = ArabicNormalizer::normalize($brand);
                $root = self::rootKey($brand);
                foreach (Brand::query()->get() as $candidate) {
                    if (ArabicNormalizer::normalize((string) $candidate->name) === $normal) {
                        break;
                    }
                    if ($root !== '' && self::rootKey((string) $candidate->name) === $root) {
                        $key = 'brand|'.$normal;
                        $out[$key] ??= ['key' => $key, 'type' => 'ماركة', 'typed' => $brand, 'existing' => $candidate->name, 'existing_id' => (int) $candidate->id, 'action' => 'existing'];
                        break;
                    }
                }
            }
        }

        return array_values($out);
    }

    /** @param array<int, array{key: string, action: string, existing_id?: int}> $decisions */
    public static function overridesFromDecisions(array $decisions): array
    {
        $map = [];
        foreach ($decisions as $decision) {
            $map[$decision['key']] = ($decision['action'] ?? 'existing') === 'new'
                ? 'new'
                : 'existing:'.(int) ($decision['existing_id'] ?? 0);
        }

        return $map;
    }

    /**
     * Whole-file taxonomy plan: what the import would create, and every
     * similar-name question, before a single row is written.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{creates: array<int, string>, conflicts: array<int, string>}
     */
    public function taxonomyPlan(array $rows): array
    {
        $creates = [];
        $conflicts = [];

        foreach (array_values($rows) as $i => $cells) {
            $data = $this->mapRow(is_array($cells) ? array_values($cells) : []);
            foreach ($this->plannedTaxonomy($data) as $creation) {
                $creates[$creation] = true;
            }
            foreach ($this->similarTaxonomy($data) as $question) {
                $conflicts[] = 'صف '.($i + 2).': '.$question;
            }
        }

        return ['creates' => array_keys($creates), 'conflicts' => $conflicts];
    }

    /** @return array<int, array{label: string, value: string}> */
    private function parseSpecs(string $specs): array
    {
        if ($specs === '') {
            return [];
        }
        $pairs = [];
        foreach (explode('|', $specs) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $pos = strpos($part, ':');
            if ($pos === false) {
                $pairs[] = ['label' => $part, 'value' => ''];
            } else {
                $pairs[] = ['label' => trim(substr($part, 0, $pos)), 'value' => trim(substr($part, $pos + 1))];
            }
        }

        return $pairs;
    }

    /**
     * Parse and validate "key=value | key2=value2" against the active
     * attributes of the category tree (spec 7.1/4.12).
     *
     * @return array<int, array{0: CategoryAttribute, 1: mixed}> keyed list of [attribute, value]
     */
    private function parseAttributes(string $attributes, Category $category): array
    {
        if ($attributes === '') {
            return [];
        }
        $defined = $this->attributeService->forCategory($category)->keyBy('key');
        $parsed = [];
        foreach (explode('|', $attributes) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $pos = strpos($part, '=');
            if ($pos === false) {
                throw new InvalidArgumentException("صيغة خاصية غير صالحة: {$part}");
            }
            $key = trim(substr($part, 0, $pos));
            $value = trim(substr($part, $pos + 1));
            $attribute = $defined->get($key);
            if ($attribute === null) {
                throw new InvalidArgumentException("خاصية غير معرفة لهذا التصنيف: {$key}");
            }
            $error = $this->attributeService->validateValue($attribute, $value);
            if ($error !== null) {
                throw new InvalidArgumentException("قيمة غير صالحة للخاصية {$key}: {$value}");
            }
            $parsed[] = [$attribute, $value];
        }

        return $parsed;
    }

    private function decimalOrDefault(mixed $value, string $default): string
    {
        if ($value === null || $value === '') {
            return $this->quantities->normalize($default);
        }
        if (! is_numeric($value)) {
            throw new InvalidArgumentException("قيمة رقمية غير صالحة: {$value}");
        }

        return $this->quantities->normalize((string) $value);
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

    /**
     * All catalog rows for export, in HEADERS order (spec 7.1).
     *
     * @return array<int, array<int, mixed>>
     */
    public function exportRows(): array
    {
        $rows = [self::HEADERS];
        Product::query()->with(['brand', 'category.parent', 'attributeValues.attribute'])->orderBy('id')->each(function (Product $product) use (&$rows) {
            $category = $product->category;
            $parent = $category?->parent;
            $specs = collect($product->specs ?? [])->map(fn ($pair) => ($pair['label'] ?? '').': '.($pair['value'] ?? ''))->implode(' | ');
            $attributes = $product->attributeValues->map(function ($value) {
                $raw = match ($value->attribute?->data_type) {
                    'number' => rtrim(rtrim((string) $value->value_number, '0'), '.'),
                    'boolean' => $value->value_boolean ? '1' : '0',
                    default => (string) $value->value_text,
                };

                return ($value->attribute?->key ?? '').'='.$raw;
            })->implode(' | ');
            $rows[] = [
                $product->name, $product->model_code, $product->brand?->name,
                $parent?->name ?? $category?->name, $parent ? $category?->name : null,
                (string) $product->cost_price, (string) $product->price,
                $product->sale_price !== null ? (string) $product->sale_price : null,
                rtrim(rtrim((string) $product->stock_quantity, '0'), '.'),
                $product->unit_code,
                rtrim(rtrim((string) $product->min_order_quantity, '0'), '.'),
                rtrim(rtrim((string) $product->quantity_step, '0'), '.'),
                $product->max_order_quantity !== null ? rtrim(rtrim((string) $product->max_order_quantity, '0'), '.') : null,
                $specs, $attributes, $product->short_description,
            ];
        });

        return $rows;
    }
}
