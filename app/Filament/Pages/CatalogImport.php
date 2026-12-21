<?php

namespace App\Filament\Pages;

use App\Exports\ProductCatalogExport;
use App\Exports\ProductTemplateExport;
use App\Imports\ProductRowsImport;
use App\Services\BulkImageAttachService;
use App\Services\CombinedCatalogImportService;
use App\Services\PriceUpdateImportService;
use App\Services\ProductImportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Catalog Excel import/export + bulk image attach (spec 7.1).
 *
 * One HTTP request never processes a whole large file: the workbook is
 * stored after upload, then each "process next chunk" request handles
 * at most 200 rows (images: at most 20 files). Progress and tallies
 * live in the cache; failed rows are written to a downloadable CSV.
 */
class CatalogImport extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'استيراد وتصدير الكتالوج';

    protected static ?string $title = 'استيراد وتصدير الكتالوج';

    protected static string|UnitEnum|null $navigationGroup = 'الكتالوج';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.catalog-import';

    /** @var mixed Uploaded spreadsheet file. */
    public $importFile = null;

    /** @var array<int, mixed> Uploaded product images. */
    public array $imageFiles = [];

    #[Locked]
    public ?string $importToken = null;

    /** What the single-file import would create (shown before it writes). */
    public array $plannedCreations = [];

    /** Similar-name questions that must be answered before importing. */
    public array $plannedConflicts = [];

    /** One line per look-alike name, answered by the owner (default: existing). */
    public array $taxonomyDecisions = [];

    /** True while the owner still has to answer the look-alike list. */
    public bool $awaitingTaxonomyConfirm = false;

    public int $totalRows = 0;

    public int $processedRows = 0;

    public int $createdCount = 0;

    public int $updatedCount = 0;

    /** @var array<int, array{row: int, model_code: string, reason: string}> */
    public array $failedRows = [];

    /** @var array<int, array{path: string, name: string}> */
    #[Locked]
    public array $pendingImages = [];

    /** @var array{attached: int, unmatched: array<int, string>, ambiguous: array<int, string>} */
    public array $imageResult = ['attached' => 0, 'unmatched' => [], 'ambiguous' => []];

    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(new ProductTemplateExport, 'products-template.xlsx');
    }

    public function downloadExport(): BinaryFileResponse
    {
        return Excel::download(new ProductCatalogExport, 'products-export.xlsx');
    }

    public function startImport(ProductImportService $service): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $import = new ProductRowsImport;
        Excel::import($import, $this->importFile);
        $rows = $import->rows;

        if ($rows === []) {
            Notification::make()->title('الملف فارغ')->danger()->send();

            return;
        }

        $header = array_map(fn ($cell) => trim((string) $cell), array_values($rows[0]));
        if ($header !== ProductImportService::HEADERS) {
            Notification::make()
                ->title('أعمدة الملف لا تطابق القالب')
                ->body('حمّل القالب الرسمي واملأه كما هو دون تغيير أسماء الأعمدة أو ترتيبها.')
                ->danger()
                ->send();

            return;
        }

        $dataRows = array_slice($rows, 1);
        // Drop fully empty trailing rows.
        $dataRows = array_values(array_filter($dataRows, fn ($row) => collect($row)->filter(fn ($cell) => $cell !== null && trim((string) $cell) !== '')->isNotEmpty()));

        if (count($dataRows) > ProductImportService::MAX_ROWS_PER_FILE) {
            Notification::make()
                ->title('الملف أكبر من الحد الأقصى')
                ->body('الحد الأقصى 5,000 صف لكل ملف. قسّم الملف وحاول مرة أخرى.')
                ->danger()
                ->send();

            return;
        }

        // Owner decision, 21 Dec 2026: categories and brands that do not exist
        // are created with the row, but a name one letter away from an existing
        // one is never created silently — the file stops and the questions are
        // shown, so the same word never becomes two categories.
        $plan = $service->taxonomyPlan($dataRows);
        $this->plannedCreations = $plan['creates'];
        $this->plannedConflicts = $plan['conflicts'];

        // Look-alike names never stop the file: every one of them is listed once,
        // with "use the existing one" already chosen, and the owner answers them
        // in one pass before the import runs.
        $this->taxonomyDecisions = $service->taxonomyDecisions($dataRows);
        $this->awaitingTaxonomyConfirm = $this->taxonomyDecisions !== [];

        // A name that is waiting for an answer is not announced as "will be
        // created": it only becomes a new category if the owner says so.
        if ($this->taxonomyDecisions !== []) {
            $decided = array_map(fn (array $d): string => \App\Support\ArabicNormalizer::normalize($d['typed']), $this->taxonomyDecisions);
            $this->plannedCreations = array_values(array_filter(
                $this->plannedCreations,
                function (string $creation) use ($decided): bool {
                    $normal = \App\Support\ArabicNormalizer::normalize($creation);
                    foreach ($decided as $name) {
                        if ($name !== '' && str_contains($normal, $name)) {
                            return false;
                        }
                    }

                    return true;
                }
            ));
        }

        $this->importToken = 'catalog-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        Cache::put("import.{$this->importToken}.rows", $dataRows, now()->addHours(4));
        $this->totalRows = count($dataRows);
        $this->processedRows = 0;
        $this->createdCount = 0;
        $this->updatedCount = 0;
        $this->failedRows = [];

        Notification::make()->title("تم تحميل {$this->totalRows} صفاً — اضغط «معالجة الدفعة التالية» للبدء")->success()->send();
    }

    /** The owner has answered the look-alike list; the import may run. */
    public function confirmTaxonomy(): void
    {
        $this->awaitingTaxonomyConfirm = false;
    }

    public function processNextChunk(ProductImportService $service): void
    {
        if ($this->importToken === null || $this->processedRows >= $this->totalRows) {
            return;
        }

        if ($this->awaitingTaxonomyConfirm) {
            return;
        }

        $service->setTaxonomyOverrides(ProductImportService::overridesFromDecisions($this->taxonomyDecisions));
        $rows = Cache::get("import.{$this->importToken}.rows", []);
        $result = $service->processChunk($rows, $this->processedRows, ProductImportService::MAX_ROWS_PER_REQUEST);

        $chunkSize = min(ProductImportService::MAX_ROWS_PER_REQUEST, $this->totalRows - $this->processedRows);
        $this->processedRows += $chunkSize;
        $this->createdCount += $result['created'];
        $this->updatedCount += $result['updated'];
        $this->failedRows = array_merge($this->failedRows, $result['failed']);
        $this->writeFailedRowsCsv();

        if ($this->processedRows >= $this->totalRows) {
            Cache::forget("import.{$this->importToken}.rows");
            Notification::make()
                ->title('اكتمل الاستيراد')
                ->body("أُنشئ {$this->createdCount} · حُدّث {$this->updatedCount} · فشل ".count($this->failedRows))
                ->success()
                ->send();
        }
    }

    public function downloadFailedRows(): ?StreamedResponse
    {
        $path = "imports/failed-{$this->importToken}.csv";
        if ($this->importToken === null || ! Storage::exists($path)) {
            Notification::make()->title('لا توجد صفوف فاشلة للتحميل')->warning()->send();

            return null;
        }

        return Storage::download($path);
    }

    private function writeFailedRowsCsv(): void
    {
        if ($this->importToken === null) {
            return;
        }
        $lines = ['row,model_code,reason'];
        foreach ($this->failedRows as $failed) {
            $lines[] = implode(',', [
                $failed['row'],
                '"'.str_replace('"', '""', $failed['model_code']).'"',
                '"'.str_replace('"', '""', $failed['reason']).'"',
            ]);
        }
        Storage::put("imports/failed-{$this->importToken}.csv", implode("\n", $lines));
    }

    public function startImageAttach(): void
    {
        $this->validate([
            'imageFiles' => ['required', 'array', 'max:200'],
            'imageFiles.*' => ['image', 'max:4096'],
        ]);

        $this->pendingImages = [];
        foreach ($this->imageFiles as $file) {
            $stored = $file->store('imports/images');
            $this->pendingImages[] = [
                'path' => Storage::path($stored),
                'name' => $file->getClientOriginalName(),
                'stored' => $stored,
            ];
        }
        $this->imageResult = ['attached' => 0, 'unmatched' => [], 'ambiguous' => []];

        Notification::make()->title('تم رفع '.count($this->pendingImages).' صورة — اضغط «معالجة الدفعة التالية» للربط')->success()->send();
    }

    public function processNextImages(BulkImageAttachService $service): void
    {
        if ($this->pendingImages === []) {
            return;
        }
        $chunk = array_slice($this->pendingImages, 0, BulkImageAttachService::MAX_FILES_PER_REQUEST);
        $result = $service->attachPaths($chunk, BulkImageAttachService::MAX_FILES_PER_REQUEST);

        $this->imageResult['attached'] += $result['attached'];
        $this->imageResult['unmatched'] = array_merge($this->imageResult['unmatched'], $result['unmatched']);
        $this->imageResult['ambiguous'] = array_merge($this->imageResult['ambiguous'], $result['ambiguous']);

        foreach ($chunk as $item) {
            if (isset($item['stored'])) {
                Storage::delete($item['stored']);
            }
        }
        $this->pendingImages = array_slice($this->pendingImages, BulkImageAttachService::MAX_FILES_PER_REQUEST);
    }

    public function getProgressPercentProperty(): int
    {
        return $this->totalRows > 0 ? (int) floor($this->processedRows * 100 / $this->totalRows) : 0;
    }

    // ------------------------------------------------------------------
    // Combined import: spreadsheet + image archive in one flow (spec 7.1)
    // ------------------------------------------------------------------

    /** @var mixed Combined-flow spreadsheet upload. */
    public $combinedSheet = null;

    /** @var mixed Combined-flow image archive upload. */
    public $combinedZip = null;

    #[Locked]
    public ?string $combinedToken = null;

    /** @var array{create: int, update: int, error: int} */
    public array $combinedRowSummary = ['create' => 0, 'update' => 0, 'error' => 0];

    /** @var array{matched: int, unmatched: int, ambiguous: int} */
    public array $combinedImageSummary = ['matched' => 0, 'unmatched' => 0, 'ambiguous' => 0];

    /** @var array<int, array{row: int, model_code: string, name: string, action: string, reason: string}> */
    public array $combinedRowPreview = [];

    /** @var array<int, array{name: string, sku: ?string, order: int, target: string, reason: string}> */
    public array $combinedImagePreview = [];

    public int $combinedRowsTotal = 0;

    public int $combinedRowsDone = 0;

    public int $combinedCreated = 0;

    public int $combinedUpdated = 0;

    /** @var array<int, array{row: int, model_code: string, reason: string}> */
    public array $combinedRowErrors = [];

    public int $combinedImagesTotal = 0;

    public int $combinedImagesDone = 0;

    public int $combinedImagesAttached = 0;

    public int $combinedImagesSkipped = 0;

    /** @var array<int, string> */
    public array $combinedImagesUnmatched = [];

    /** @var array<int, string> */
    public array $combinedImagesAmbiguous = [];

    /** Validate both uploads and show the plan. Writes nothing to the catalog. */
    public function previewCombined(CombinedCatalogImportService $combined): void
    {
        $this->pruneOldArchives();

        $this->validate([
            'combinedSheet' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
            'combinedZip' => ['required', 'file', 'mimes:zip', 'max:20480'],
        ]);

        $import = new ProductRowsImport;
        Excel::import($import, $this->combinedSheet);
        $rows = $import->rows;
        if ($rows === []) {
            Notification::make()->title('ملف المنتجات فارغ')->danger()->send();

            return;
        }

        $header = array_map(fn ($cell) => trim((string) $cell), array_values($rows[0]));
        if ($header !== ProductImportService::HEADERS) {
            Notification::make()
                ->title('أعمدة الملف لا تطابق القالب')
                ->body('حمّل القالب الرسمي واملأه كما هو دون تغيير أسماء الأعمدة أو ترتيبها.')
                ->danger()
                ->send();

            return;
        }

        $dataRows = array_slice($rows, 1);
        $dataRows = array_values(array_filter($dataRows, fn ($row) => collect($row)->filter(fn ($cell) => $cell !== null && trim((string) $cell) !== '')->isNotEmpty()));

        if ($dataRows === []) {
            Notification::make()->title('لا توجد صفوف بيانات في الملف')->danger()->send();

            return;
        }
        if (count($dataRows) > ProductImportService::MAX_ROWS_PER_FILE) {
            Notification::make()
                ->title('الملف أكبر من الحد الأقصى')
                ->body('الحد الأقصى 5,000 صف لكل ملف. قسّم الملف وحاول مرة أخرى.')
                ->danger()
                ->send();

            return;
        }

        $token = 'combined-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        $stored = $this->combinedZip->store('imports/'.$token, 'local');
        $zipPath = Storage::disk('local')->path($stored);

        try {
            $entries = $combined->imageEntries($zipPath);
        } catch (\Throwable $e) {
            Notification::make()->title('تعذّر قراءة ملف الصور')->body($e->getMessage())->danger()->send();

            return;
        }

        if ($entries === []) {
            Notification::make()->title('ملف ZIP لا يحتوي صوراً')->danger()->send();

            return;
        }
        if (count($entries) > CombinedCatalogImportService::MAX_IMAGES_PER_ZIP) {
            Notification::make()
                ->title('عدد الصور أكبر من الحد الأقصى')
                ->body('الحد الأقصى '.CombinedCatalogImportService::MAX_IMAGES_PER_ZIP.' صورة في الملف الواحد.')
                ->danger()
                ->send();

            return;
        }

        $plan = $combined->plan($dataRows, $entries);

        Cache::put("combined.{$token}", [
            'rows' => $dataRows,
            'entries' => $entries,
            'plan' => $plan,
            'zip' => $zipPath,
        ], now()->addHours(6));

        $this->combinedToken = $token;
        $this->combinedRowSummary = $plan['summary'];
        $this->combinedImageSummary = $plan['imagesSummary'];
        $this->combinedRowPreview = array_slice($plan['rows'], 0, 40);
        $this->combinedImagePreview = array_slice($plan['images'], 0, 60);
        $this->combinedRowsTotal = count($dataRows);
        $this->combinedRowsDone = 0;
        $this->combinedCreated = 0;
        $this->combinedUpdated = 0;
        $this->combinedRowErrors = [];
        $this->combinedImagesTotal = count($plan['images']);
        $this->combinedImagesDone = 0;
        $this->combinedImagesAttached = 0;
        $this->combinedImagesSkipped = 0;
        $this->combinedImagesUnmatched = [];
        $this->combinedImagesAmbiguous = [];

        Notification::make()
            ->title('معاينة جاهزة — لم يُكتب أي شيء بعد')
            ->body('منتجات: جديد '.$plan['summary']['create'].' · تحديث '.$plan['summary']['update'].' · خطأ '.$plan['summary']['error']
                .' — صور: مطابقة '.$plan['imagesSummary']['matched'].' · غير مطابقة '.$plan['imagesSummary']['unmatched'])
            ->success()
            ->send();
    }

    /** @return array<string, mixed>|null */
    private function combinedState(): ?array
    {
        if ($this->combinedToken === null) {
            return null;
        }

        return Cache::get("combined.{$this->combinedToken}");
    }

    public function runCombinedRows(ProductImportService $service): void
    {
        $state = $this->combinedState();
        if ($state === null) {
            Notification::make()->title('انتهت صلاحية المعاينة — أعد الرفع من جديد')->danger()->send();

            return;
        }
        $rows = $state['rows'];
        if ($this->combinedRowsDone >= count($rows)) {
            return;
        }

        $result = $service->processChunk($rows, $this->combinedRowsDone, ProductImportService::MAX_ROWS_PER_REQUEST);
        $chunkSize = min(ProductImportService::MAX_ROWS_PER_REQUEST, count($rows) - $this->combinedRowsDone);
        $this->combinedRowsDone += $chunkSize;
        $this->combinedCreated += $result['created'];
        $this->combinedUpdated += $result['updated'];
        $this->combinedRowErrors = array_merge($this->combinedRowErrors, $result['failed']);

        if ($this->combinedRowsDone >= count($rows)) {
            Notification::make()
                ->title('اكتمل استيراد المنتجات')
                ->body("جديد {$this->combinedCreated} · محدَّث {$this->combinedUpdated} · فشل ".count($this->combinedRowErrors))
                ->success()
                ->send();
        }
    }

    public function runCombinedImages(CombinedCatalogImportService $service): void
    {
        $state = $this->combinedState();
        if ($state === null) {
            Notification::make()->title('انتهت صلاحية المعاينة — أعد الرفع من جديد')->danger()->send();

            return;
        }
        if ($this->combinedRowsDone < $this->combinedRowsTotal) {
            Notification::make()->title('أكمل استيراد المنتجات أولاً ثم اربط الصور')->warning()->send();

            return;
        }

        $plan = $state['plan']['images'];
        $slice = array_slice($plan, $this->combinedImagesDone, CombinedCatalogImportService::MAX_IMAGES_PER_REQUEST);
        if ($slice === []) {
            return;
        }

        $tempDir = storage_path('app/imports/'.$this->combinedToken.'/tmp');
        $items = [];
        foreach ($slice as $image) {
            $path = null;
            if (($image['sku'] ?? null) !== null && ($image['target'] ?? '') !== 'unmatched') {
                $path = $service->extractEntry((string) $state['zip'], (string) $image['name'], $tempDir);
            }
            $items[] = [
                'path' => $path,
                'name' => basename((string) $image['name']),
                'sku' => $image['sku'],
                'order' => (int) $image['order'],
            ];
        }

        $result = $service->attachImages($items, CombinedCatalogImportService::MAX_IMAGES_PER_REQUEST);

        foreach ($items as $item) {
            if (($item['path'] ?? null) !== null && is_file($item['path'])) {
                @unlink($item['path']);
            }
        }

        $this->combinedImagesAttached += $result['attached'];
        $this->combinedImagesSkipped += $result['skipped'];
        $this->combinedImagesUnmatched = array_merge($this->combinedImagesUnmatched, $result['unmatched']);
        $this->combinedImagesAmbiguous = array_merge($this->combinedImagesAmbiguous, $result['ambiguous']);
        $this->combinedImagesDone += count($slice);

        if ($this->combinedImagesDone >= count($plan)) {
            // Nothing reads the archive any more: deleting it here keeps a
            // 20 MB upload per import from piling up on the shared host. The
            // report rows stay in the cache so the CSV is still downloadable
            // (audit, 21 Dec 2026).
            $this->forgetCombinedArchive($state);

            Notification::make()
                ->title('اكتمل ربط الصور')
                ->body("رُبطت {$this->combinedImagesAttached} · موجودة مسبقاً {$this->combinedImagesSkipped} · غير مطابقة ".count($this->combinedImagesUnmatched))
                ->success()
                ->send();
        }
    }

    /**
     * Delete the uploaded ZIP and its temp folder once the images are attached.
     *
     * @param  array<string, mixed>  $state
     */
    private function forgetCombinedArchive(array $state): void
    {
        $zip = (string) ($state['zip'] ?? '');
        if ($zip !== '' && is_file($zip)) {
            @unlink($zip);
        }

        if ($this->combinedToken === null) {
            return;
        }

        $tempDir = storage_path('app/imports/'.$this->combinedToken.'/tmp');
        if (is_dir($tempDir)) {
            @rmdir($tempDir);
        }
    }

    /**
     * Drop combined-import folders older than a day. An import that was
     * previewed and then abandoned used to leave its archive on the disk
     * forever; only this flow's own token folders are ever touched.
     */
    private function pruneOldArchives(): void
    {
        $cutoff = now()->subDay()->getTimestamp();

        foreach (Storage::directories('imports') as $directory) {
            if (preg_match('#^imports/(combined|catalog|prices)-\d{14}-\d{4}$#', $directory) !== 1) {
                continue;
            }

            $modified = @filemtime(Storage::path($directory));
            if ($modified === false || $modified > $cutoff) {
                continue;
            }

            Storage::deleteDirectory($directory);
        }
    }

    public function downloadCombinedReport(): ?StreamedResponse
    {
        $state = $this->combinedState();
        if ($state === null || $this->combinedToken === null) {
            Notification::make()->title('لا توجد معاينة للتحميل')->warning()->send();

            return null;
        }

        $lines = ['type,row_or_file,code_or_sku,reason'];
        foreach ($state['plan']['rows'] as $row) {
            if ($row['action'] !== 'error') {
                continue;
            }
            $lines[] = 'row,'.$row['row'].',"'.str_replace('"', '""', $row['model_code']).'","'.str_replace('"', '""', $row['reason']).'"';
        }
        foreach ($state['plan']['images'] as $image) {
            if (in_array($image['target'], ['unmatched', 'ambiguous'], true)) {
                $lines[] = 'image,,"'.str_replace('"', '""', (string) ($image['sku'] ?? '')).'","'.str_replace('"', '""', basename($image['name']).' — '.$image['reason']).'"';
            }
        }

        $path = "imports/combined-report-{$this->combinedToken}.csv";
        Storage::disk('local')->put($path, implode("\n", $lines));

        return Storage::disk('local')->download($path);
    }
    // ------------------------------------------------------------------
    // Price-only update (the shop's Arabic review sheet)
    // ------------------------------------------------------------------

    /** @var mixed Uploaded price review sheet. */
    public $priceFile = null;

    #[Locked]
    public ?string $priceToken = null;

    /** @var array<int, array<string, mixed>> */
    public array $pricePreview = [];

    /** @var array<string, int> */
    public array $priceSummary = ['change' => 0, 'same' => 0, 'blank' => 0, 'error' => 0, 'not_found' => 0, 'ambiguous' => 0];

    /** @var array{updated: int, total: int, rows: array<int, array<string, mixed>>} */
    public array $priceApplied = ['updated' => 0, 'total' => 0, 'rows' => []];

    /** Read the review sheet and show what would change. Writes nothing. */
    public function previewPriceUpdate(PriceUpdateImportService $prices): void
    {
        $this->validate([
            'priceFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $sheets = Excel::toArray(new ProductRowsImport, $this->priceFile);

        try {
            $rows = $prices->selectSheet($sheets);
        } catch (InvalidArgumentException $e) {
            Notification::make()->title('الملف مش مقروء')->body($e->getMessage())->danger()->send();

            return;
        }

        if ($rows === []) {
            Notification::make()->title('الملف فارغ')->danger()->send();

            return;
        }

        try {
            $plan = $prices->plan($rows);
        } catch (InvalidArgumentException $e) {
            Notification::make()->title('الملف مش مقروء')->body($e->getMessage())->danger()->send();

            return;
        }

        $token = 'prices-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        Cache::put("prices.{$token}", $plan, now()->addHours(6));

        $this->priceToken = $token;
        $this->priceSummary = $plan['summary'];
        $this->pricePreview = array_slice($plan['rows'], 0, 60);
        $this->priceApplied = ['updated' => 0, 'total' => $plan['summary']['change'], 'rows' => []];

        Notification::make()
            ->title('معاينة الأسعار جاهزة — لم يتغير أي سعر بعد')
            ->body('هيتغير '.$plan['summary']['change'].' سعر · نفس السعر '.$plan['summary']['same']
                .' · خانة فاضية '.$plan['summary']['blank'].' · كود مش موجود '.$plan['summary']['not_found']
                .' · خطأ '.$plan['summary']['error'].' · كود مكرر '.$plan['summary']['ambiguous'])
            ->success()
            ->send();
    }

    /** Write only the prices the preview marked as a real change. */
    public function runPriceUpdate(PriceUpdateImportService $prices): void
    {
        if ($this->priceToken === null) {
            Notification::make()->title('اعمل معاينة الأول')->warning()->send();

            return;
        }

        $plan = Cache::get("prices.{$this->priceToken}");
        if ($plan === null) {
            Notification::make()->title('انتهت صلاحية المعاينة — أعد رفع الملف من جديد')->danger()->send();

            return;
        }

        if ($this->priceApplied['total'] > 0 && $this->priceApplied['updated'] >= $this->priceApplied['total']) {
            Notification::make()->title('الأسعار اتحدثت بالفعل في المعاينة دي — ارفع الملف من جديد لو فيه تعديل')->warning()->send();

            return;
        }

        $result = $prices->apply($plan);

        $this->priceApplied = [
            'updated' => $result['updated'],
            'total' => $plan['summary']['change'],
            'rows' => $result['rows'],
        ];

        Cache::forget("prices.{$this->priceToken}");

        Notification::make()
            ->title('تم تحديث الأسعار')
            ->body('اتغير '.$result['updated'].' سعر. سعر التكلفة والمخزون وباقي الحقول متلمستش.')
            ->success()
            ->send();
    }

    public function downloadPriceReport(): ?StreamedResponse
    {
        if ($this->pricePreview === []) {
            Notification::make()->title('لا توجد معاينة للتحميل')->warning()->send();

            return null;
        }

        $lines = ['row,model_code,name,old_price,new_price,action,reason'];
        foreach ($this->pricePreview as $row) {
            $lines[] = implode(',', [
                $row['row'],
                '"'.str_replace('"', '""', (string) $row['sku']).'"',
                '"'.str_replace('"', '""', (string) $row['name']).'"',
                $row['old_price'] === null ? '' : $row['old_price'],
                $row['new_price'] === null ? '' : $row['new_price'],
                $row['action'],
                '"'.str_replace('"', '""', (string) $row['reason']).'"',
            ]);
        }

        $path = 'imports/prices-report-'.($this->priceToken ?? 'preview').'.csv';
        Storage::disk('local')->put($path, implode("\n", $lines));

        return Storage::disk('local')->download($path);
    }
}
