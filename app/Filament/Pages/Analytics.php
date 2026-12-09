<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Settings\AnalyticsSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Dashboard data source (sample vs live) and the Google Analytics 4 tag for the public websites. */
class Analytics extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string $settings = AnalyticsSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'settings/analytics';

    public function getTitle(): string|Htmlable
    {
        return __('Analytics settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Analytics');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Dashboard data'))->schema([
                    Toggle::make('demo_mode')
                        ->label(__('Show sample data on the dashboard'))
                        ->helperText(__('On: the dashboard shows sample figures for previews. Off: it shows real visits, downloads and submissions.')),
                ]),
                Section::make(__('Google Analytics 4'))
                    ->description(__('Adds the GA4 tag to every public page of both websites. Visits are also counted by the website itself for this dashboard.'))
                    ->columns(2)
                    ->schema([
                        Toggle::make('ga4_enabled')->label(__('Enable Google Analytics'))->live()->columnSpanFull(),
                        TextInput::make('ga4_measurement_id')
                            ->label(__('Measurement ID'))
                            ->placeholder('G-XXXXXXXXXX')
                            ->regex('/^G-[A-Z0-9]{4,20}$/')
                            ->required(fn (Get $get) => $get('ga4_enabled'))
                            ->helperText(__('Found in Google Analytics: Admin → Data streams → Web.')),
                        TextInput::make('ga4_stream_id')
                            ->label(__('Web stream ID (for reference)'))
                            ->numeric()
                            ->maxLength(20),
                    ]),
                Section::make(__('Dashboard statistics (optional)'))
                    ->description(__('To show Google Analytics numbers on the admin dashboard: create a service account in Google Cloud, enable the "Google Analytics Data API", download its JSON key, and add the service-account email as a Viewer in GA4 → Admin → Property access management.'))
                    ->schema([
                        TextInput::make('ga4_property_id')
                            ->label(__('GA4 Property ID (numbers only)'))
                            ->regex('/^\d{5,20}$/')
                            ->maxLength(20),
                        // Write-only: the saved key is never sent back to the browser; leaving it empty keeps it.
                        Textarea::make('ga4_credentials')
                            ->label(__('Service account JSON key'))
                            ->rows(6)
                            ->formatStateUsing(fn () => null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->placeholder(fn () => filled(app(AnalyticsSettings::class)->ga4_credentials)
                                ? __('Saved — paste a new key to replace it')
                                : __('Paste the downloaded JSON key file contents'))
                            ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family:monospace', 'autocomplete' => 'off'])
                            ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) {
                                $key = json_decode((string) $value, true);
                                if (! is_array($key) || ($key['type'] ?? null) !== 'service_account' || empty($key['client_email']) || empty($key['private_key'])) {
                                    $fail(__('Paste the full service-account JSON key (it contains "type": "service_account", client_email and private_key).'));
                                }
                            }),
                    ]),
            ]);
    }
}
