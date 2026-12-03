<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class AnalyticsSettings extends Settings
{
    /** Dashboard shows sample figures (for client previews) instead of real tracked data. */
    public bool $demo_mode;

    public bool $ga4_enabled;

    public ?string $ga4_measurement_id;

    public static function group(): string
    {
        return 'analytics';
    }

    /** GA4 tag id to print on public pages, or null when GA4 is off. */
    public function ga4Id(): ?string
    {
        return $this->ga4_enabled && $this->ga4_measurement_id ? $this->ga4_measurement_id : null;
    }
}
