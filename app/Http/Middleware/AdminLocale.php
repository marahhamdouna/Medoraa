<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale($request->cookie('dw_language') === 'en' ? 'en' : 'ar');

        return $next($request);
    }
}
