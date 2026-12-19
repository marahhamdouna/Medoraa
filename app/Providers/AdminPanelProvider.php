<?php

namespace App\Providers;

use App\Filament\Pages\Dashboard;
use App\Http\Middleware\AdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->favicon(asset('favicon/mark.svg'))->login()
            ->brandName('Medora')
            ->brandLogo(fn () => view('admin.brand'))
            ->darkMode(false)
            ->sidebarWidth('16.5rem')
            ->colors(['primary' => '#3046c7'])
            ->renderHook(PanelsRenderHook::BODY_START, fn () => view('partials-loading'))
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('admin.styles'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('admin.tools'))
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('admin.tools'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class])
            ->databaseTransactions()
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->middleware([AdminLocale::class], isPersistent: true)
            ->authMiddleware([Authenticate::class]);
    }
}
