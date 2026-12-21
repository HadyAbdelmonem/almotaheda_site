<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The admin panel's password reset email, in the shop's own Arabic
        // wording instead of Laravel's English default. Filament resolves this
        // class from the container, so the flow itself is untouched.
        $this->app->bind(
            \Filament\Auth\Notifications\ResetPassword::class,
            \App\Notifications\FilamentResetPassword::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every admin list turns its rows into stacked cards on a phone. A
        // six-column table is wider than a 390px screen, and its row actions
        // (edit / delete / change status) end up scrolled off to the side, so
        // the buttons look broken. Stacking keeps them on screen.
        Table::configureUsing(fn (Table $table): Table => $table->stackedOnMobile());

        // Cache invalidation (spec §3): settings, category tree, brands
        // list and home sections are cached and must refresh on change.
        Setting::saved(fn (Setting $setting) => Cache::forget("setting.{$setting->key}"));
        Setting::deleted(fn (Setting $setting) => Cache::forget("setting.{$setting->key}"));

        // The reset link in the email is a signed URL, and a signature covers
        // the exact scheme and host. Opened as http://, or handed over by an
        // email client that trims a trailing character, the link answers
        // "403 Invalid signature" even though the token inside it is intact.
        // The token and the email are what authorize the reset and Filament
        // checks both, so this one route runs without the signature check and
        // any faithful copy of the link opens the form.
        $this->app->booted(function (): void {
            foreach ($this->app['router']->getRoutes() as $route) {
                if ($route->getName() !== 'filament.admin.auth.password-reset.reset') {
                    continue;
                }

                $middleware = array_values(array_filter(
                    $route->gatherMiddleware(),
                    fn ($name) => $name !== 'signed',
                ));

                $route->setAction(array_merge($route->getAction(), ['middleware' => $middleware]));
            }
        });

        $forgetCatalog = function () {
            Cache::forget('category_tree');
            Cache::forget('brands_list');
            Cache::forget('home_sections');
        };
        foreach ([Category::class, Brand::class, Product::class, Banner::class, Page::class] as $model) {
            $model::saved($forgetCatalog);
            $model::deleted($forgetCatalog);
        }
    }
}
