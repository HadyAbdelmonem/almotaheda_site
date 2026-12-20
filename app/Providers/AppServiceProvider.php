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
