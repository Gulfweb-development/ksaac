<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** KSAAC website identity, contact details and footer. Bilingual values are ['ar' => ..., 'en' => ...]. */
class KsaacSettings extends Settings
{
    public array $org_name;

    public array $tagline;

    public ?string $logo;

    public ?string $favicon;

    public ?string $phone;

    public ?string $email;

    public array $address;

    public ?string $ios_app_url;

    public ?string $android_app_url;

    public array $footer_about;

    public array $copyright;

    /** Purchase page bank transfer box. */
    public array $bank_holder;

    public array $bank_name;

    public ?string $bank_swift;

    // List of ['currency' => ['ar' => …, 'en' => …], 'account_number' => …, 'iban' => …]. Plain comment: the settings package parses @var tags.
    public array $bank_accounts;

    // General Assembly page. Members: ['title' => [ar, en], 'name' => [ar, en]]; deceased: ['name' => [ar, en], 'year' => …].
    public array $assembly_members;

    public array $assembly_deceased;

    public static function group(): string
    {
        return 'ksaac';
    }
}
