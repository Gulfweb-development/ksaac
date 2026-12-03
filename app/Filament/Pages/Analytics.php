<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Settings\AnalyticsSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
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
                    ]),
            ]);
    }
}
