<?php

namespace App\Support;

use App\Enums\Site;
use Carbon\CarbonImmutable;

/**
 * Sample analytics for demo mode. Values are seeded by site + date, so the same day always shows
 * the same number and switching filters never makes the charts "jump".
 */
class DemoData
{
    private const BASE_VIEWS = ['ksaac' => 380, 'jac' => 240];

    private const DOWNLOAD_RATE = ['ksaac' => 0.06, 'jac' => 0.14];

    /** label => weight, per site. */
    private const LISTS = [
        'pages' => [
            'ksaac' => ['/' => 30, '/about' => 9, '/projects' => 8, '/publications' => 8, '/news' => 7, '/kids-stories' => 6, '/conferences' => 4, '/contact' => 3],
            'jac' => ['/jac' => 22, '/jac/issues/current' => 14, '/jac/archive' => 9, '/jac/articles/early-literacy-in-kuwait' => 6, '/jac/submit' => 5, '/jac/editorial-board' => 4, '/jac/guidelines' => 4, '/jac/awards' => 2],
        ],
        'downloads' => [
            'ksaac' => ['Annual-Report-2025.pdf' => 18, 'Child-Rights-Guide.pdf' => 11, 'Conference-Programme-2026.pdf' => 8, 'Parenting-Handbook.pdf' => 6, 'Kids-Story-The-Pearl.pdf' => 5],
            'jac' => ['JAC-Issue-104.pdf' => 24, 'JAC-Issue-103.pdf' => 13, 'Author-Guidelines.pdf' => 10, 'Early-Literacy-in-Kuwait.pdf' => 9, 'Play-and-Learning.pdf' => 7, 'JAC-Issue-102.pdf' => 6],
        ],
        'referrers' => [
            'ksaac' => ['google.com' => 41, '' => 27, 'instagram.com' => 12, 'x.com' => 8, 'facebook.com' => 6, 'bing.com' => 3],
            'jac' => ['google.com' => 34, 'scholar.google.com' => 21, '' => 19, 'x.com' => 6, 'researchgate.net' => 5, 'bing.com' => 3],
        ],
        'devices' => [
            'ksaac' => ['mobile' => 61, 'desktop' => 33, 'tablet' => 6],
            'jac' => ['mobile' => 44, 'desktop' => 51, 'tablet' => 5],
        ],
    ];

    /** @param 'views'|'visitors'|'downloads' $metric */
    public static function daily(string $metric, ?Site $site, string $date): int
    {
        if (! $site) {
            return self::daily($metric, Site::Ksaac, $date) + self::daily($metric, Site::Jac, $date);
        }

        $day = CarbonImmutable::parse($date);
        mt_srand(crc32($site->value.'|'.$date));
        $noise = mt_rand(85, 115) / 100;
        $visitorRate = mt_rand(38, 45) / 100;
        $downloadJitter = mt_rand(80, 120) / 100;
        mt_srand(); // hand the global generator back unseeded

        $weekend = match ($day->dayOfWeek) {
            5 => 0.62, 6 => 0.78, default => 1.0
        }; // Kuwait weekend: Fri/Sat
        $growth = 1 + max(0, CarbonImmutable::parse('2026-01-01')->diffInDays($day)) / 900;
        $views = (int) round(self::BASE_VIEWS[$site->value] * $weekend * $noise * $growth);

        return match ($metric) {
            'views' => $views,
            'visitors' => (int) round($views * $visitorRate),
            'downloads' => (int) round($views * self::DOWNLOAD_RATE[$site->value] * $downloadJitter),
        };
    }

    /** Spread $total across a fixed list by weight. @return array<string, int> */
    public static function ranked(string $kind, ?Site $site, int $total, int $limit): array
    {
        $weights = $site
            ? self::LISTS[$kind][$site->value]
            : collect(self::LISTS[$kind]['ksaac'])->mergeRecursive(self::LISTS[$kind]['jac'])->map(fn ($w) => array_sum((array) $w))->all();

        $sum = array_sum($weights);

        return collect($weights)
            ->map(fn ($w) => (int) round($total * $w / $sum))
            ->sortDesc()
            ->take($limit)
            ->all();
    }

    /** @return array<string, int> status value => count */
    public static function submissions(int $days): array
    {
        $scale = max(1, $days / 30);

        return collect(['received' => 6, 'screening' => 4, 'under_review' => 9, 'revisions_requested' => 3, 'accepted' => 4, 'rejected' => 2, 'published' => 3, 'withdrawn' => 1])
            ->map(fn ($n) => (int) round($n * $scale))
            ->all();
    }
}
