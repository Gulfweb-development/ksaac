<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Support\Visitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Redirects manager: when a public GET would be a 404, send it to the matching active redirect instead. */
class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethod('GET') || $request->is('admin', 'admin/*', 'livewire*')) {
            return $response;
        }

        $site = Visitor::site($request);
        $redirect = Redirect::query()
            ->where('is_active', true)
            ->where('from_path', Redirect::normalize($request->path()))
            ->where(fn ($q) => $q->where('site', $site)->orWhereNull('site'))
            ->orderByRaw('site is null') // a site-specific rule wins over an "all sites" one
            ->first();

        if (! $redirect) {
            return $response;
        }

        $redirect->increment('hits', 1, ['last_hit_at' => now()]);
        $target = str_starts_with($redirect->to_url, '/') ? $request->root().$redirect->to_url : $redirect->to_url;

        return redirect()->to($target, $redirect->status_code);
    }
}
