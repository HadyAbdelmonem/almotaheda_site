<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\BridgeCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bridgeItem(string $sku, string $category = 'قواطع'): array
{
    return [
        'sku' => $sku,
        'name' => 'قاطع كهربائي',
        'price' => 150,
        'stock' => 5,
        'category' => $category,
        'created_at' => now()->toIso8601String(),
    ];
}

test('a bridge product the owner deleted stays deleted when dukkanos pushes it again', function () {
    config(['bridge.catalog_since' => null]);
    $category = Category::factory()->create(['name' => 'قواطع']);
    $product = Product::factory()->create([
        'name' => 'قاطع كهربائي',
        'model_code' => 'BRK-777',
        'category_id' => $category->id,
        'dukkonos_source' => true,
    ]);
    $product->delete();

    $result = app(BridgeCatalogService::class)->apply([bridgeItem('BRK-777')]);

    // Restoring it silently undid the owner's delete on every pull (audit,
    // 21 Dec 2026): the row stays in the trash and the reason is reported.
    expect($result['updated'])->toBe(0)
        ->and($result['skipped'])->toContain(['sku' => 'BRK-777', 'reason' => 'trashed_by_admin'])
        ->and(Product::withTrashed()->where('model_code', 'BRK-777')->first()->trashed())->toBeTrue();
});

test('a bridge product that was not deleted is still updated from dukkanos', function () {
    config(['bridge.catalog_since' => null]);
    $category = Category::factory()->create(['name' => 'قواطع']);
    $product = Product::factory()->create([
        'name' => 'قاطع كهربائي',
        'model_code' => 'BRK-888',
        'price' => 100,
        'stock_quantity' => 1,
        'category_id' => $category->id,
        'dukkonos_source' => true,
    ]);

    $result = app(BridgeCatalogService::class)->apply([bridgeItem('BRK-888')]);

    expect($result['updated'])->toBe(1)
        ->and($result['skipped'])->toBe([]);

    $fresh = $product->fresh();
    expect($fresh->price)->toBe('150.00')
        ->and($fresh->dukkonos_price)->toBe('150.00')
        ->and($fresh->trashed())->toBeFalse();
});
