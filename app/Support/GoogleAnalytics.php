<?php

namespace App\Support;

use App\Enums\Site;
use App\Settings\AnalyticsSettings;
use App\Support\Seo\Seo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads headline figures from the Google Analytics Data API (REST) with the service-account key saved in
 * Settings → Analytics. No SDK: the OAuth token is a self-signed RS256 JWT exchanged at Google's token endpoint.
 */
class GoogleAnalytics
{
    public const METRICS = ['activeUsers', 'sessions', 'screenPageViews', 'averageSessionDuration'];

    /** @param array{client_email: string, private_key: string, token_uri?: string} $key */
    public function __construct(private readonly string $propertyId, private readonly array $key) {}

    /** Null when the property ID or key is missing or the key is unreadable. */
    public static function fromSettings(): ?self
    {
        $settings = app(AnalyticsSettings::class);
        $key = json_decode((string) $settings->ga4_credentials, true);

        return filled($settings->ga4_property_id) && is_array($key) && filled($key['client_email'] ?? null) && filled($key['private_key'] ?? null)
            ? new self($settings->ga4_property_id, $key)
            : null;
    }

    /**
     * Totals for the range and the same-length range before it, cached for an hour.
     *
     * @return array{current: array<string, float>, previous: array<string, float>}
     */
    public function totals(?Site $site, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $cacheKey = 'ga4:totals:'.md5(implode('|', [$this->propertyId, $site?->value, $from->toDateString(), $to->toDateString()]));

        return Cache::remember($cacheKey, now()->addHour(), function () use ($site, $from, $to, $days) {
            $body = [
                'dateRanges' => [
                    ['startDate' => $from->toDateString(), 'endDate' => $to->toDateString(), 'name' => 'current'],
                    ['startDate' => $from->subDays($days)->toDateString(), 'endDate' => $from->subDay()->toDateString(), 'name' => 'previous'],
                ],
                'metrics' => array_map(fn ($m) => ['name' => $m], self::METRICS),
            ];

            if ($site) {
                // shortcut: matches by URL prefix, so if JAC is served under a KSAAC path the KSAAC figures include JAC; use separate GA4 streams/properties if that matters.
                $body['dimensionFilter'] = ['filter' => ['fieldName' => 'fullPageUrl', 'stringFilter' => [
                    'matchType' => 'BEGINS_WITH',
                    'value' => preg_replace('~^https?://~', '', Seo::baseUrl($site)),
                ]]];
            }

            $response = Http::withToken($this->accessToken())
                ->timeout(15)
                ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$this->propertyId}:runReport", $body);

            if ($response->failed()) {
                throw new RuntimeException('GA4 runReport failed: '.($response->json('error.message') ?? $response->status()));
            }

            $empty = array_fill_keys(self::METRICS, 0.0);
            $totals = ['current' => $empty, 'previous' => $empty];

            // With several date ranges GA4 adds a "dateRange" dimension holding each range's name.
            foreach ($response->json('rows', []) as $row) {
                $range = $row['dimensionValues'][0]['value'] ?? null;
                if (isset($totals[$range])) {
                    foreach (self::METRICS as $i => $metric) {
                        $totals[$range][$metric] = (float) ($row['metricValues'][$i]['value'] ?? 0);
                    }
                }
            }

            return $totals;
        });
    }

    private function accessToken(): string
    {
        return Cache::remember('ga4:token:'.md5($this->key['client_email']), now()->addMinutes(50), function () {
            $tokenUri = $this->key['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $now = time();
            $segments = array_map(
                fn (array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '='),
                [
                    ['alg' => 'RS256', 'typ' => 'JWT'],
                    ['iss' => $this->key['client_email'], 'scope' => 'https://www.googleapis.com/auth/analytics.readonly', 'aud' => $tokenUri, 'iat' => $now, 'exp' => $now + 3600],
                ],
            );

            if (! openssl_sign(implode('.', $segments), $signature, $this->key['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('GA4 service-account private key is invalid.');
            }

            $jwt = implode('.', $segments).'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
            $response = Http::asForm()->timeout(15)->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            return $response->json('access_token') ?? throw new RuntimeException('GA4 token request failed: '.($response->json('error_description') ?? $response->status()));
        });
    }
}
