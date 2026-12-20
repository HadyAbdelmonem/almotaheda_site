<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->brandName(fn () => (string) setting('store_name', 'متجر الأدوات الكهربائية'))
            ->colors([
                'primary' => Color::Amber,
            ])
            // The panel's fields carry the browser's own `required` markers, so
            // Chrome pops its English bubble ("Please fill out this field")
            // before Filament can show an Arabic message. novalidate turns the
            // native bubble off; the fields stay required and the panel's own
            // validation still runs, in Arabic.
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    '<script>(function(){var f=function(){document.querySelectorAll("form:not([novalidate])").forEach(function(x){x.setAttribute("novalidate","")})};f();new MutationObserver(f).observe(document.documentElement,{childList:true,subtree:true})})();</script>'
                ),
            )
            // A table always renders a screen-reader "جارٍ التحميل..." status,
            // and Livewire's own rule does not hide it for this modifier chain,
            // so an empty table announced loading forever next to «لا توجد
            // نتائج». Hidden only while the table shows its empty state; a real
            // request still shows the table's own loading indicator.
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    '<style>.fi-ta-main:has(.fi-ta-empty-state) [data-testid="table-loading-state"]{display:none !important}</style>'
                ),
            )
            // Sidebar order (spec §7, Phase 8): Orders, Catalog, Marketing, Content, Settings.
            ->navigationGroups([
                NavigationGroup::make('الطلبات'),
                NavigationGroup::make('الكتالوج'),
                NavigationGroup::make('التسويق'),
                NavigationGroup::make('المحتوى'),
                NavigationGroup::make('الإعدادات'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
