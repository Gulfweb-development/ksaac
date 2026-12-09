<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class AnalyticsSettings extends Settings
{
    /** Dashboard shows sample figures (for client previews) instead of real tracked data. */
    public bool $demo_mode;

    public bool $ga4_enabled;

    public ?string $ga4_measurement_id;

    /** Web stream ID, kept for reference only. */
    public ?string $ga4_stream_id;

    /** GA4 property (numbers only) read by the Google Analytics Data API for dashboard statistics. */
    public ?string $ga4_property_id;

    /** Service-account JSON key for the Data API; stored encrypted. */
    public ?string $ga4_credentials;

    public static function group(): string
    {
        return 'analytics';
    }

    public static function encrypted(): array
    {
        return ['ga4_credentials'];
    }

    /** GA4 tag id to print on public pages, or null when GA4 is off. */
    public function ga4Id(): ?string
    {
        return $this->ga4_enabled && $this->ga4_measurement_id ? $this->ga4_measurement_id : null;
    }
}
