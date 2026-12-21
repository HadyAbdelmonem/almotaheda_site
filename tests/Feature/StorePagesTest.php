<?php

use App\Models\Page;
use App\Models\Setting;
use App\Support\StoreContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('the branch and contact pages carry the full address, the hours and the email', function () {
    foreach (['/branch', '/contact'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee(StoreContact::address())
            ->assertSee(StoreContact::hours())
            ->assertSee(StoreContact::email());
    }
});

test('the branch page shows a google maps embed built from the address', function () {
    $this->get('/branch')
        ->assertOk()
        ->assertSee('maps.google.com/maps?q=', false)
        ->assertSee(rawurlencode(StoreContact::address()), false);
});

test('a map_embed setting that is not a google maps url is not rendered', function () {
    Setting::query()->create(['key' => 'map_embed', 'value' => 'https://evil.example/embed']);
    Cache::forget('setting.map_embed');

    // Owner input still ends up in a frame on a public page: only Google Maps
    // is accepted, and the address-built map is used instead.
    $this->get('/branch')
        ->assertOk()
        ->assertDontSee('evil.example', false)
        ->assertSee('maps.google.com/maps?q=', false);
});

test('the 22 Dec migration fills the responsible party and stops claiming the photos', function () {
    Page::query()->create([
        'slug' => 'privacy',
        'title' => 'الخصوصية',
        'content' => '<p>المسؤول عن حماية البيانات: <strong>[يُملأ: الاسم والصفة]</strong>.</p>',
        'is_active' => true,
    ]);
    Page::query()->create([
        'slug' => 'terms',
        'title' => 'الشروط',
        'content' => '<h2>الملكية الفكرية</h2><p>اسم المتجر وشعاره وصور المنتجات ومحتوى الموقع ملك للمتجر، '
            .'ولا يجوز استخدامها تجارياً دون إذن.</p><h2>الدفع</h2><p>الدفع عند الاستلام، أو تحويل بنكي.</p>',
        'is_active' => true,
    ]);
    Page::query()->create([
        'slug' => 'about',
        'title' => 'من نحن',
        'content' => '<ul><li>العنوان: التجمع الخامس، القاهرة</li></ul><p>بيانات الحساب البنكي للتحويل: <strong>[يُملأ]</strong>.</p>',
        'is_active' => true,
    ]);

    // The pages were written once, so the migration - not the seeder - is what
    // reaches a live install.
    (require database_path('migrations/2026_12_22_000001_update_store_contact_pages_and_payment_copy.php'))->up();

    $privacy = (string) Page::query()->where('slug', 'privacy')->value('content');
    expect($privacy)->toContain('محل الصفا للتوريدات الكهربائية')
        ->toContain(StoreContact::email())
        ->not->toContain('يُملأ');

    $terms = (string) Page::query()->where('slug', 'terms')->value('content');
    expect($terms)->toContain('صور مؤقتة')
        ->toContain('Wikimedia Commons')
        ->toContain('Pexels')
        ->toContain('تحويل فوري يدوي')
        ->not->toContain('تحويل بنكي');

    $about = (string) Page::query()->where('slug', 'about')->value('content');
    expect($about)->toContain(StoreContact::address())
        ->toContain('بيانات التحويل بتتبعتلك على واتساب')
        ->not->toContain('بيانات الحساب البنكي');
});

test('the 22 Dec migration writes the store address, hours and email once', function () {
    $migration = require database_path('migrations/2026_12_22_000001_update_store_contact_pages_and_payment_copy.php');
    $migration->up();

    expect(Setting::query()->where('key', 'address')->value('value'))->toBe(StoreContact::DEFAULT_ADDRESS)
        ->and(Setting::query()->where('key', 'working_hours')->value('value'))->toBe(StoreContact::DEFAULT_HOURS)
        ->and(Setting::query()->where('key', 'email')->value('value'))->toBe(StoreContact::DEFAULT_EMAIL);
});
