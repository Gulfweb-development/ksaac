<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Enums\Site;
use App\Filament\Support\Fields;
use App\Settings\SeoSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Site-wide SEO defaults per website. Organization schema reuses each site's name, logo and social links. */
class Seo extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static string $settings = SeoSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'settings/seo';

    public function getTitle(): string|Htmlable
    {
        return __('SEO settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('SEO');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs(array_map(self::siteTab(...), Site::cases())),
        ]);
    }

    private static function siteTab(Site $site): Tab
    {
        $s = $site->value;

        return Tab::make($site->getLabel())->key($s)->schema([
            Section::make(__('Search appearance'))->columns(2)->schema([
                TextInput::make("title_template.{$s}")
                    ->label(__('Title template'))
                    ->required()
                    ->maxLength(80)
                    ->rule('regex:/%title%/')
                    ->validationMessages(['regex' => __('The template must contain %title%.')])
                    ->helperText(__('%title% is replaced by the page title, e.g. "%title% | KSAAC".'))
                    ->columnSpanFull(),
                Fields::translatable(Textarea::make("default_description.{$s}")->label(__('Default meta description'))->rows(2)->maxLength(160))->columnSpanFull(),
                FileUpload::make("default_image.{$s}")
                    ->label(__('Default share image'))
                    ->helperText(__('Used when a page has no image of its own. 1200×630 works best.'))
                    ->image()
                    ->directory('seo')
                    ->maxSize(5120),
            ]),
            Section::make(__('Search engine verification'))
                ->description(__('Paste only the code from the meta tag content="…", not the whole tag.'))
                ->columns(2)
                ->schema([
                    TextInput::make("google_verification.{$s}")->label(__('Google Search Console'))->maxLength(100)->alphaDash(),
                    TextInput::make("bing_verification.{$s}")->label(__('Bing Webmaster Tools'))->maxLength(100)->alphaNum(),
                ]),
            Section::make('robots.txt')
                ->description(__('The sitemap line is added automatically.'))
                ->schema([
                    Textarea::make("robots.{$s}")->hiddenLabel()->rows(8)->maxLength(5000)->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family:monospace']),
                ]),
        ]);
    }
}
