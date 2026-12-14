<?php
/**
 * One-time installer for the InfinityFree deployment (no SSH, no Composer,
 * no `php artisan` on the host).
 *
 * Copy this file to public/install.php, set INSTALL_KEY in .env to a long
 * random string, then open:
 *
 *   https://YOUR-SITE/install.php?key=THE-SAME-KEY
 *
 * Actions (all require the key):
 *   (no action)      shows whether the app boots and what is in the database
 *   &action=fresh    drops every table and runs the migrations from scratch
 *   &action=migrate  runs `php artisan migrate --force`
 *   &action=seed     runs ProductionSeeder (settings, shipping, categories,
 *                    brands, static pages - no demo products)
 *   &action=admin    creates an admin user and prints a generated password once
 *   &action=cache    caches config + routes + views for production
 *
 * DELETE THIS FILE from public/ as soon as the site is set up.
 */

declare(strict_types=1);

if (! file_exists(__DIR__.'/../vendor/autoload.php')) {
    http_response_code(500);
    exit('vendor/ is missing - upload the full application first.');
}

require __DIR__.'/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$expected = (string) env('INSTALL_KEY', '');
$given = (string) ($_GET['key'] ?? '');

if ($expected === '' || ! hash_equals($expected, $given)) {
    http_response_code(404);
    exit('Not found.');
}

header('Content-Type: text/plain; charset=utf-8');

$action = (string) ($_GET['action'] ?? 'status');
$out = [];

$out[] = 'APP_ENV: '.app()->environment();
$out[] = 'APP_URL: '.config('app.url');
$out[] = 'DB: '.config('database.default');
$out[] = 'PHP: '.PHP_VERSION;
$out[] = 'ext-bcmath: '.(extension_loaded('bcmath') ? 'yes' : 'NO - the app needs it');
$out[] = 'ext-intl: '.(extension_loaded('intl') ? 'yes' : 'no');
$out[] = 'storage writable: '.(is_writable(storage_path()) ? 'yes' : 'NO');
$out[] = 'bootstrap/cache writable: '.(is_writable(base_path('bootstrap/cache')) ? 'yes' : 'NO');
$out[] = '';

try {
    switch ($action) {
        case 'fresh':
            \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
            $out[] = trim(\Illuminate\Support\Facades\Artisan::output());
            $out[] = 'migrate:fresh: done (every table dropped and recreated)';
            break;

        case 'migrate':
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $out[] = trim(\Illuminate\Support\Facades\Artisan::output());
            $out[] = 'migrate: done';
            break;

        case 'seed':
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\ProductionSeeder',
                '--force' => true,
            ]);
            $out[] = trim(\Illuminate\Support\Facades\Artisan::output());
            $out[] = 'seed: done';
            break;

        case 'admin':
            $email = (string) ($_GET['email'] ?? 'admin@example.com');
            $password = \Illuminate\Support\Str::password(16);
            $user = \App\Models\User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => 'Admin',
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ])->save();
            $out[] = 'admin created: '.$email;
            $out[] = 'password (shown once): '.$password;
            $out[] = 'log in at /admin and change it immediately.';
            break;

        case 'cache':
            \Illuminate\Support\Facades\Artisan::call('config:cache');
            \Illuminate\Support\Facades\Artisan::call('route:cache');
            \Illuminate\Support\Facades\Artisan::call('view:cache');
            $out[] = 'config/routes/views cached';
            break;

        default:
            $out[] = 'products: '.\App\Models\Product::count();
            $out[] = 'categories: '.\App\Models\Category::count();
            $out[] = 'admins: '.\App\Models\User::where('is_admin', true)->count();
            $out[] = 'orders: '.\App\Models\Order::count();
            $out[] = '';
            $out[] = 'next: &action=migrate then &action=seed then &action=admin';
            break;
    }
} catch (\Throwable $e) {
    $out[] = 'ERROR: '.$e->getMessage();
    $out[] = 'at '.$e->getFile().':'.$e->getLine();
}

$out[] = '';
$out[] = 'DELETE public/install.php when you are done.';

echo implode("\n", $out);
