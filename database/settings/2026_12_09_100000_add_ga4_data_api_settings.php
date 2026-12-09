<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('analytics.ga4_stream_id');
        $this->migrator->add('analytics.ga4_property_id');
        $this->migrator->addEncrypted('analytics.ga4_credentials');
    }

    public function down(): void
    {
        $this->migrator->delete('analytics.ga4_stream_id');
        $this->migrator->delete('analytics.ga4_property_id');
        $this->migrator->delete('analytics.ga4_credentials');
    }
};
