<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Every value is keyed by site: ['ksaac' => ..., 'jac' => ...].
        $this->migrator->add('seo.title_template', ['ksaac' => '%title% | KSAAC', 'jac' => '%title% | JAC']);
        $this->migrator->add('seo.default_description', ['ksaac' => ['ar' => null, 'en' => null], 'jac' => ['ar' => null, 'en' => null]]);
        $this->migrator->add('seo.default_image', ['ksaac' => null, 'jac' => null]);
        $this->migrator->add('seo.google_verification', ['ksaac' => null, 'jac' => null]);
        $this->migrator->add('seo.bing_verification', ['ksaac' => null, 'jac' => null]);
        $this->migrator->add('seo.robots', ['ksaac' => "User-agent: *\nDisallow: /admin\n", 'jac' => "User-agent: *\nDisallow: /admin\n"]);
    }
};
