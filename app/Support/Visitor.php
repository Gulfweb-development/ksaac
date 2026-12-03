<?php

namespace App\Support;

use App\Enums\Site;
use Illuminate\Http\Request;

/** Request facts shared by page-view and download tracking. Never stores the raw IP. */
class Visitor
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|headless|lighthouse|curl|wget|python|httpclient|monitor|facebookexternalhit/i';

    public static function isBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match(self::BOTS, $agent) === 1;
    }

    public static function site(Request $request): Site
    {
        return $request->getHost() === config('app.jac_host') ? Site::Jac : Site::Ksaac;
    }

    /** Same person, same day = same hash; it rotates daily so visitors cannot be followed across days. */
    public static function hash(Request $request): string
    {
        return hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.now()->toDateString(), (string) config('app.key'));
    }

    public static function device(Request $request): string
    {
        $agent = (string) $request->userAgent();

        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk/i', $agent) => 'tablet',
            (bool) preg_match('/mobi|android|iphone/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }

    /** External referrer host only; internal navigation and missing referrers return null ("Direct"). */
    public static function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        return $host && $host !== $request->getHost() ? preg_replace('/^www\./', '', strtolower($host)) : null;
    }
}
