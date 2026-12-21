<?php

namespace App\Providers\Filament;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SiteSetting;
use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Hammadzafar05\MobileBottomNav\MobileBottomNav;
use Hammadzafar05\MobileBottomNav\MobileBottomNavItem;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $siteSettings = Schema::hasTable('site_settings')
            ? SiteSetting::query()->first()
            : null;

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandLogo($siteSettings?->logo_url)
            ->darkModeBrandLogo($siteSettings?->logo_url)
            ->brandName($siteSettings?->site_brand ?? config('app.name', 'Pionflo'))
            ->colors([
                'primary' => '#cf0025',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                // Default widgets removed to show custom dashboard widgets
            ])
            ->navigationGroups([
                'Заказы',
                'Товары',
                'Маркетинг',
                'Отчеты',
                'Магазины',
                'Пользователи',
                'Журнал',
                'Настройки',
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3,
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ])
                    ->navigationGroup('Пользователи'),
                MobileBottomNav::make()
                    ->fromNavigation(5)
                    ->moreButtonLabel('Еще')
                    ->items([
                        MobileBottomNavItem::make('Главная')
                            ->icon('heroicon-o-home')
                            ->activeIcon('heroicon-s-home')
                            ->url('/admin'),
                        MobileBottomNavItem::make('Заказы')
                            ->icon('heroicon-o-shopping-cart')
                            ->url('/admin/orders')
                            ->badge(
                                Schema::hasTable('orders')
                                    ? (Order::query()
                                        ->whereNotIn('status', [OrderStatus::COMPLETED->value, OrderStatus::CANCELLED->value])
                                        ->count() ?: null)
                                    : null,
                                'danger'
                            ),
                        MobileBottomNavItem::make('Товары')
                            ->icon('heroicon-o-shopping-bag')
                            ->url('/admin/products'),
                    ]),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('shared.brand-colors'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new \Illuminate\Support\HtmlString('
                    <style>
                        .overdue-order-row {
                            background-color: rgba(239, 68, 68, 0.08) !important;
                        }
                        .dark .overdue-order-row {
                            background-color: rgba(239, 68, 68, 0.15) !important;
                        }
                    </style>
                '),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => new \Illuminate\Support\HtmlString('
                    <!-- Yandex.Metrika counter -->
                    <script type="text/javascript">
                        (function(m,e,t,r,i,k,a){
                            m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
                            m[i].l=1*new Date();
                            for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
                            k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
                        })(window, document,"script","https://mc.yandex.ru/metrika/tag.js?id=109983664", "ym");

                        ym(109983664, "init", {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
                    </script>
                    <noscript><div><img src="https://mc.yandex.ru/watch/109983664" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
                    <!-- /Yandex.Metrika counter -->
                '),
            )
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
