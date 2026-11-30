# محل المتحدة للأدوات الكهربائية (Al-Motaheda Electrical Shop)

Arabic (RTL) online store. Laravel + Livewire + Filament admin + Tailwind v4.

This branch (`redesign`) is the refreshed design: new hero, stats, category tiles,
parallax band, self-hosted Cairo font, new logo, and fixes for the missing logo,
section titles that never appeared, and broken hero links. It also includes the
demo catalog from `demo-data` (demo products only, no real customer data).

## Run locally
Requires PHP 8.3+ (with intl, gd, exif, sqlite), Composer, Node 20+.

```
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # set DB_CONNECTION=sqlite in .env
php artisan migrate --seed
php artisan db:seed --class=RichDemoSeeder   # optional demo products
php artisan storage:link
npm install && npm run build
php artisan serve
```
Admin panel: `/admin`. Create an admin user with `php artisan make:filament-user`
(or use the one your seeder creates). Set `APP_URL` to the address you serve from.

## Tests
`php artisan test` (Pest). All tests pass with the intl extension enabled.

More: `docs/DEPLOYMENT.md`, `docs/PROJECT_SPEC.md`.
