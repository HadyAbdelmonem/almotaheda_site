<?php

use App\Services\CombinedCatalogImportService;
use Illuminate\Http\UploadedFile;

/** Build a ZIP on disk from name => raw bytes. */
function zipOf(array $entries): string
{
    $path = sys_get_temp_dir().'/combined-'.uniqid('', true).'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($entries as $name => $bytes) {
        $zip->addFromString($name, $bytes);
    }
    $zip->close();

    return $path;
}

test('a file renamed to .jpg inside the archive is never written to disk', function () {
    $service = app(CombinedCatalogImportService::class);
    $zip = zipOf(['BRK-32A.jpg' => '<?php echo "not an image";']);
    $directory = storage_path('app/testing/combined-tmp');

    expect($service->extractEntry($zip, 'BRK-32A.jpg', $directory))->toBeNull()
        ->and(is_dir($directory) ? glob($directory.'/*') : [])->toBe([]);

    @unlink($zip);
});

test('a real image inside the archive is extracted with the extension of its bytes', function () {
    $service = app(CombinedCatalogImportService::class);
    $image = UploadedFile::fake()->image('BRK-32A.jpg', 40, 40);
    $zip = zipOf(['BRK-32A.jpg' => file_get_contents($image->getRealPath())]);
    $directory = storage_path('app/testing/combined-tmp');

    $path = (string) $service->extractEntry($zip, 'BRK-32A.jpg', $directory);

    expect($path)->not->toBe('')
        ->and(is_file($path))->toBeTrue()
        ->and(pathinfo($path, PATHINFO_EXTENSION))->toBe('jpeg');

    @unlink($path);
    @unlink($zip);
});

test('an image that expands past the size cap is refused with an arabic message', function () {
    $service = app(CombinedCatalogImportService::class);
    $zip = zipOf(['BIG-1.jpg' => str_repeat('A', CombinedCatalogImportService::MAX_SINGLE_IMAGE_BYTES + 10)]);

    try {
        $service->imageEntries($zip);
        $this->fail('an oversized archive entry was accepted');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toContain('أكبر من الحد المسموح');
    }

    @unlink($zip);
});

test('a file that is not an image is not treated as one', function () {
    $service = app(CombinedCatalogImportService::class);
    $zip = zipOf(['notes.txt' => 'hello', 'BRK-1.jpg' => 'x']);

    expect($service->imageEntries($zip))->toBe(['BRK-1.jpg']);

    @unlink($zip);
});
