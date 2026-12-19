<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config([
            'inertia.pages.paths' => [resource_path('pages')],
            'inertia.ssr.enabled' => false,
        ]);
    }
}
