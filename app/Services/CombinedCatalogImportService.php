<?php

namespace App\Services;

use App\Models\Product;
use ZipArchive;

/**
 * Combined catalog import: one spreadsheet plus one ZIP of product images.
 *
 * The flow is preview-first: `plan()` writes nothing at all (row validation
 * runs inside a rolled-back transaction) and reports, per row, whether the
 * import would create or update it, and per image file which product code it
 * matched, so the admin can fix names before anything reaches the catalog.
 *
 * Image matching order, longest product code first:
 *   1. the whole file name equals the product code           BRK-32A.jpg
 *   2. the file name starts with the code + separator         BRK-32A-2.jpg
 *      (a trailing number is the gallery position)
 *   3. the code appears inside the name as its own segment    img-brk-32a-front.jpg
 *
 * Re-running the same files never duplicates anything: products upsert on
 * their catalog identity, and an image whose file name is already in the
 * product's gallery is skipped instead of attached twice.
 */
class CombinedCatalogImportService
{
    public const MAX_IMAGES_PER_ZIP = 500;

    public const MAX_IMAGES_PER_REQUEST = 20;

    /** Largest single image accepted from an archive (8 MB uncompressed). */
    public const MAX_SINGLE_IMAGE_BYTES = 8 * 1024 * 1024;

    /** Largest total uncompressed size accepted from one archive (100 MB). */
    public const MAX_TOTAL_UNCOMPRESSED_BYTES = 100 * 1024 * 1024;

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function __construct(private readonly ProductImportService $rows) {}

    /** Is this zip entry an image we can attach? */
    public function isImageEntry(string $entry): bool
    {
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));

        return in_array($ext, self::IMAGE_EXTENSIONS, true) && ! str_starts_with(basename($entry), '.');
    }

    /**
     * Image entries inside the archive, ignoring folders and junk files.
     *
     * @return array<int, string>
     */
    public function imageEntries(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('ملف الصور ليس ZIP صالحاً.');
        }
        $entries = [];
        $total = 0;
        $error = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }
            if (! $this->isImageEntry($name)) {
                continue;
            }

            // The size read here is the UNCOMPRESSED size: a small archive can
            // expand into gigabytes, and reading one entry at a time into memory
            // is how that took the whole request down (audit, 21 Dec 2026).
            $size = (int) ($zip->statIndex($i)['size'] ?? 0);
            if ($size > self::MAX_SINGLE_IMAGE_BYTES) {
                $error = 'الصورة «'.basename($name).'» أكبر من الحد المسموح (8 ميجا). صغّرها وارفع الملف تاني.';

                break;
            }
            $total += $size;
            if ($total > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                $error = 'حجم الصور بعد فك الضغط أكبر من الحد المسموح (100 ميجا). قسّم الصور على أكتر من ملف.';

                break;
            }

            $entries[] = $name;
        }
        $zip->close();

        if ($error !== null) {
            throw new \RuntimeException($error);
        }
        natcasesort($entries);

        return array_values($entries);
    }

    /**
     * Build the full preview without writing anything.
     *
     * @param  array<int, array<int, mixed>>  $rowCells  data rows in HEADERS order
     * @param  array<int, string>  $imageNames  zip entry names
     * @return array{
     *   rows: array<int, array{row: int, model_code: string, name: string, action: string, reason: string}>,
     *   summary: array{create: int, update: int, error: int},
     *   images: array<int, array{name: string, sku: ?string, order: int, target: string, reason: string}>,
     *   imagesSummary: array{matched: int, unmatched: int, ambiguous: int}
     * }
     */
    public function plan(array $rowCells, array $imageNames): array
    {
        $rowsPlan = [];
        $summary = ['create' => 0, 'update' => 0, 'error' => 0];
        $sheetCodes = [];

        foreach ($rowCells as $index => $cells) {
            $rowNumber = $index + 2; // header row is 1
            $data = $this->rows->mapCells(is_array($cells) ? array_values($cells) : []);
            $code = trim((string) ($data['model_code'] ?? ''));
            $upper = strtoupper($code);
            if ($upper !== '') {
                $sheetCodes[$upper] = true;
            }
            try {
                $outcome = $this->rows->dryRunRow($data);
                $action = $outcome === 'created' ? 'create' : 'update';
                $summary[$action]++;
                $rowsPlan[] = [
                    'row' => $rowNumber,
                    'model_code' => $code,
                    'name' => (string) ($data['name'] ?? ''),
                    'action' => $action,
                    'reason' => '',
                    // Categories and brands this row would create; the preview
                    // shows them so the owner approves before anything is added.
                    'creates' => $this->rows->plannedTaxonomy($data),
                ];
            } catch (\Throwable $e) {
                $summary['error']++;
                $rowsPlan[] = [
                    'row' => $rowNumber,
                    'model_code' => $code,
                    'name' => (string) ($data['name'] ?? ''),
                    'action' => 'error',
                    'reason' => $e->getMessage(),
                    'creates' => [],
                ];
            }
        }

        // Codes that images may target: the spreadsheet's codes plus every code
        // already in the catalog, so a second upload can add photos to existing
        // products without re-importing their rows.
        $known = $sheetCodes;
        foreach (Product::query()->whereNotNull('model_code')->pluck('model_code') as $code) {
            $upper = strtoupper(trim((string) $code));
            if ($upper !== '') {
                $known[$upper] = true;
            }
        }
        $codes = array_keys($known);
        usort($codes, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        $imagesPlan = [];
        $imagesSummary = ['matched' => 0, 'unmatched' => 0, 'ambiguous' => 0];
        $position = 0;
        foreach ($imageNames as $name) {
            $position++;
            $match = $this->matchImage($name, $codes);
            if ($match === null) {
                $imagesSummary['unmatched']++;
                $imagesPlan[] = [
                    'name' => $name,
                    'sku' => null,
                    'order' => $position,
                    'target' => 'unmatched',
                    'reason' => 'اسم الملف لا يحتوي كود منتج معروف',
                ];

                continue;
            }
            [$code, $order, $how] = $match;
            $existing = Product::query()
                ->whereRaw('UPPER(TRIM(model_code)) = ?', [$code])
                ->count();
            if ($existing > 1) {
                $imagesSummary['ambiguous']++;
                $imagesPlan[] = [
                    'name' => $name,
                    'sku' => $code,
                    'order' => $order,
                    'target' => 'ambiguous',
                    'reason' => 'أكثر من منتج بنفس الكود',
                ];

                continue;
            }
            if ($existing === 1) {
                $imagesSummary['matched']++;
                $imagesPlan[] = [
                    'name' => $name,
                    'sku' => $code,
                    'order' => $order,
                    'target' => 'existing',
                    'reason' => $how,
                ];

                continue;
            }
            if (isset($sheetCodes[$code])) {
                $imagesSummary['matched']++;
                $imagesPlan[] = [
                    'name' => $name,
                    'sku' => $code,
                    'order' => $order,
                    'target' => 'new',
                    'reason' => $how.' (يُنشأ في هذا الاستيراد)',
                ];

                continue;
            }
            $imagesSummary['unmatched']++;
            $imagesPlan[] = [
                'name' => $name,
                'sku' => $code,
                'order' => $order,
                'target' => 'unmatched',
                'reason' => 'الكود غير موجود في الكتالوج ولا في الملف',
            ];
        }

        return [
            'rows' => $rowsPlan,
            'summary' => $summary,
            'images' => $imagesPlan,
            'imagesSummary' => $imagesSummary,
        ];
    }

    /**
     * @param  array<int, string>  $codes  product codes, longest first
     * @return array{0: string, 1: int, 2: string}|null [code, gallery order, how]
     */
    private function matchImage(string $filename, array $codes): ?array
    {
        $base = strtoupper(trim(pathinfo(basename($filename), PATHINFO_FILENAME)));
        if ($base === '') {
            return null;
        }

        foreach ($codes as $code) {
            if ($base === $code) {
                return [$code, 1, 'اسم الملف = كود المنتج'];
            }
        }

        foreach ($codes as $code) {
            if (! str_starts_with($base, $code)) {
                continue;
            }
            $rest = substr($base, strlen($code));
            if (preg_match('/^[-_ .](\d{1,3})?$/', $rest, $m) === 1) {
                $order = ($m[1] ?? '') !== '' ? (int) $m[1] : 1;

                return [$code, max(1, $order), 'كود المنتج + ترتيب الصورة'];
            }
        }

        foreach ($codes as $code) {
            if (strlen($code) < 4) {
                continue;
            }
            if (preg_match('/(^|[^A-Z0-9])'.preg_quote($code, '/').'([^A-Z0-9]|$)/', $base) === 1) {
                return [$code, 1, 'كود المنتج داخل اسم الملف'];
            }
        }

        return null;
    }

    /**
     * Extract one archive entry to a temporary file so it can be attached.
     */
    public function extractEntry(string $zipPath, string $entry, string $directory): ?string
    {
        // A name ending in .jpg proves nothing: the bytes have to be an image
        // before anything is written to the disk (audit, 21 Dec 2026).
        if (! $this->isImageEntry($entry)) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return null;
        }

        $stat = $zip->statName($entry);
        $size = (int) ($stat['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_SINGLE_IMAGE_BYTES) {
            $zip->close();

            return null;
        }

        $contents = $zip->getFromName($entry);
        $zip->close();

        if ($contents === false || $contents === '' || strlen($contents) > self::MAX_SINGLE_IMAGE_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($contents);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return null;
        }

        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        // The extension comes from the detected type, never from the entry name.
        $extension = image_type_to_extension($info[2], false) ?: 'jpg';
        $target = rtrim($directory, '/').'/'.substr(hash('sha256', $entry.microtime(true)), 0, 16).'.'.$extension;
        if (@file_put_contents($target, $contents) === false) {
            return null;
        }

        return $target;
    }

    /**
     * Attach a slice of the planned images. Never replaces existing media and
     * skips a file whose name is already in that product's gallery.
     *
     * @param  array<int, array{path: ?string, name: string, sku: ?string, order: int}>  $items
     * @return array{attached: int, skipped: int, unmatched: array<int, string>, ambiguous: array<int, string>}
     */
    public function attachImages(array $items, int $limit = self::MAX_IMAGES_PER_REQUEST): array
    {
        $items = array_slice(array_values($items), 0, max(1, min($limit, self::MAX_IMAGES_PER_REQUEST)));
        usort($items, fn (array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        $result = ['attached' => 0, 'skipped' => 0, 'unmatched' => [], 'ambiguous' => []];

        foreach ($items as $item) {
            $code = $item['sku'] ?? null;
            if ($code === null || ($item['path'] ?? null) === null) {
                $result['unmatched'][] = $item['name'];

                continue;
            }
            $matches = Product::query()
                ->whereRaw('UPPER(TRIM(model_code)) = ?', [$code])
                ->get();
            if ($matches->isEmpty()) {
                $result['unmatched'][] = $item['name'];

                continue;
            }
            if ($matches->count() > 1) {
                $result['ambiguous'][] = $item['name'];

                continue;
            }
            $product = $matches->first();
            $already = $product->getMedia('gallery')
                ->contains(fn ($media): bool => $media->file_name === $item['name']);
            if ($already) {
                $result['skipped']++;

                continue;
            }
            $product->addMedia($item['path'])
                // The name comes from an entry inside an uploaded ZIP: only its
                // base name is a file name, never a path (audit, 18 Dec 2026).
                ->usingFileName(basename(str_replace('\\', '/', (string) $item['name'])))
                ->toMediaCollection('gallery');
            $result['attached']++;
        }

        return $result;
    }
}
