<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Support\Fields;
use App\Settings\KsaacSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** KSAAC website identity, contact details, app links and footer. */
class KsaacSite extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string $settings = KsaacSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Ksaac;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'ksaac/site-settings';

    public function getTitle(): string|Htmlable
    {
        return __('Website settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Website settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                    Tab::make(__('Identity'))->key('identity')->icon(Heroicon::OutlinedIdentification)->columns(2)->schema([
                        Fields::translatable(TextInput::make('org_name')->label('Society name')->required()->maxLength(160))->columnSpanFull(),
                        Fields::translatable(TextInput::make('tagline')->maxLength(60))->columnSpanFull(),
                        FileUpload::make('logo')->image()->directory('settings')->helperText(__('Shown in the website header and footer.')),
                        FileUpload::make('favicon')->image()->directory('settings')->maxSize(512)->helperText(__('Browser tab icon: a square PNG, SVG or ICO.')),
                    ]),
                    Tab::make(__('Contact details'))->key('contact')->icon(Heroicon::OutlinedPhone)->columns(2)->schema([
                        TextInput::make('phone')->tel()->maxLength(40),
                        TextInput::make('email')->email()->maxLength(255),
                        Fields::translatable(Textarea::make('address')->rows(2)->maxLength(300))->columnSpanFull(),
                    ]),
                    Tab::make(__('Mobile app'))->key('app')->icon(Heroicon::OutlinedDevicePhoneMobile)->columns(2)->schema([
                        TextInput::make('ios_app_url')->label('App Store link')->url()->maxLength(255),
                        TextInput::make('android_app_url')->label('Google Play link')->url()->maxLength(255),
                    ]),
                    Tab::make(__('Bank transfer'))->key('bank')->icon(Heroicon::OutlinedBuildingLibrary)->columns(2)->schema([
                        Fields::translatable(TextInput::make('bank_holder')->label('Account holder')->maxLength(160))->columnSpanFull(),
                        Fields::translatable(TextInput::make('bank_name')->label('Bank and branch')->maxLength(160))->columnSpanFull(),
                        TextInput::make('bank_swift')->label('SWIFT code')->maxLength(20),
                        Repeater::make('bank_accounts')->label('Accounts')->helperText(__('Shown on the purchase page, one box per account.'))
                            ->columnSpanFull()->columns(2)->reorderable()->defaultItems(0)
                            ->schema([
                                Fields::translatable(TextInput::make('currency')->label('Account label')->placeholder(__('e.g. Kuwaiti dinar account'))->required()->maxLength(80))->columnSpanFull(),
                                TextInput::make('account_number')->label('Account number')->required()->maxLength(40),
                                TextInput::make('iban')->label('IBAN')->required()->maxLength(50),
                            ]),
                    ]),
                    Tab::make(__('General Assembly'))->key('assembly')->icon(Heroicon::OutlinedUserGroup)->schema([
                        Repeater::make('assembly_members')->label('Members')->helperText(__('Shown on the General Assembly page, in this order.'))
                            ->columns(2)->reorderable()->collapsible()->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => localized_value($state['name'] ?? null) ?: null)
                            ->schema([
                                Fields::translatable(TextInput::make('title')->placeholder(__('e.g. Dr.'))->maxLength(40))->columnSpanFull(),
                                Fields::translatable(TextInput::make('name')->required()->maxLength(160))->columnSpanFull(),
                            ]),
                        Repeater::make('assembly_deceased')->label('Deceased members')
                            ->columns(3)->reorderable()->collapsible()->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => localized_value($state['name'] ?? null) ?: null)
                            ->schema([
                                Fields::translatable(TextInput::make('name')->required()->maxLength(160))->columnSpan(2),
                                TextInput::make('year')->label('Year of passing')->numeric()->minValue(1900)->maxValue(2100),
                            ]),
                    ]),
                    Tab::make(__('Footer'))->key('footer')->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
                        Fields::translatable(Textarea::make('footer_about')->label('About text')->rows(3)->maxLength(400)),
                        Fields::translatable(TextInput::make('copyright')->maxLength(160)),
                    ]),
                ]),
            ]);
    }
}
