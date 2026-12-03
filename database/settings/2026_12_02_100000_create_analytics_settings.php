<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Demo on by default so the client can review the dashboard before real traffic exists.
        $this->migrator->add('analytics.demo_mode', true);
        $this->migrator->add('analytics.ga4_enabled', false);
        $this->migrator->add('analytics.ga4_measurement_id');
    }
};
