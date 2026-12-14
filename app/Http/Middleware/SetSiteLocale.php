<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public site: the language comes from the URL (/ = ar, /en/... = en), not the session.
 * Runs after the global SetLocale, so it overrides the session choice for these routes.
 */
class SetSiteLocale
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        app()->setLocale($locale);
        View::share('lang', $locale);
        View::share('direction', config('app.directions')[$locale]);

        return $next($request);
    }
}
