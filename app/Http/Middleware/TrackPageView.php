<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Support\Visitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Counts successful HTML page views on the public sites (web group). Admin, Livewire, files and bots are skipped. */
class TrackPageView
{
    private const SKIP = ['admin', 'admin/*', 'livewire*', 'storage/*', 'download/*', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            try {
                // shortcut: one insert per view, synchronous. Move to a queued job or daily rollup if traffic grows large.
                PageView::record($request);
            } catch (Throwable $e) {
                report($e); // tracking must never break the page
            }
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && ! $request->ajax()
            && ! $request->is(...self::SKIP)
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! Visitor::isBot($request);
    }
}
