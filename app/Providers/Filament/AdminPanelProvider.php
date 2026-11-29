<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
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
            ->path('')
            ->login()
            ->brandName(fn () => \App\Support\Brand::name())
            ->favicon('/icons/icon-192.png')
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Stone,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            // Move between sections without full reloads; pwa.loading styles the progress bar and skeleton.
            ->spa()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render(<<<'HTML'
                <link rel="manifest" href="/manifest.webmanifest">
                <meta name="theme-color" content="#1d6b52">
                <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
                <meta name="apple-mobile-web-app-capable" content="yes">
                <meta name="apple-mobile-web-app-title" content="{{ \App\Support\Brand::name() }}">
                HTML))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('pwa.loading'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => new \Illuminate\Support\HtmlString(
                "<script>if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js'); }</script>"
            ))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('pwa.app-nav'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                \App\Http\Middleware\RememberBrand::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                \App\Http\Middleware\Authenticate::class,
                \App\Http\Middleware\EnsureOnboarded::class,
            ]);
    }
}
