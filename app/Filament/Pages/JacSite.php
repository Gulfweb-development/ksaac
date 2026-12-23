<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Support\Fields;
use App\Settings\JacSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/** Journal website identity, contact details, app links, footer and bank accounts for subscription payments. */
class JacSite extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string $settings = JacSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Jac;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'jac/site-settings';

    public function getTitle(): string|Htmlable
    {
        return __('Journal website settings');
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
                        Fields::translatable(TextInput::make('name')->label('Journal name')->required()->maxLength(160)),
                        FileUpload::make('logo')->image()->directory('settings')->helperText(__('Shown in the website header and footer.')),
                        FileUpload::make('favicon')->image()->directory('settings')->maxSize(512)->helperText(__('Browser tab icon: a square PNG, SVG or ICO.')),
                    ]),
                    Tab::make(__('Contact details'))->key('contact')->icon(Heroicon::OutlinedPhone)->columns(3)->schema([
                        TextInput::make('phone')->maxLength(80),
                        TextInput::make('fax')->maxLength(40),
                        TextInput::make('email')->email()->maxLength(255),
                        Fields::translatable(Textarea::make('address')->rows(2)->maxLength(300)),
                        Fields::translatable(TextInput::make('po_box')->label('P.O. Box')->maxLength(120)),
                    ]),
                    Tab::make(__('Home page'))->key('home')->icon(Heroicon::OutlinedHome)->schema([
                        Section::make(__('About block'))->columns(2)->schema([
                            Fields::translatable(TextInput::make('home_about_kicker')->label('Small heading')->maxLength(80)),
                            Fields::translatable(TextInput::make('home_about_title')->label('Title')->maxLength(160)),
                            Fields::translatable(Textarea::make('home_about_body')->label('Text')->rows(5)->maxLength(1500)),
                            Fields::translatable(Textarea::make('home_about_aims')->label('Aims')->rows(6)->maxLength(1500)->helperText(__('One aim per line.'))),
                            Fields::translatable(TextInput::make('home_about_badge')->label('Badge text')->maxLength(120)),
                            Fields::translatable(TextInput::make('home_about_sponsor')->label('Badge sponsor (bold)')->maxLength(120)),
                            FileUpload::make('home_about_image')->label('Cover picture')->image()->directory('settings')->helperText(__('Empty = the journal cover from the design.')),
                        ]),
                        Section::make(__('Researchers band'))->columns(2)->schema([
                            Fields::translatable(TextInput::make('home_researchers_kicker')->label('Small heading')->maxLength(80)),
                            Fields::translatable(TextInput::make('home_researchers_title')->label('Title')->maxLength(160)),
                            Fields::translatable(Textarea::make('home_researchers_body')->label('Text')->rows(3)->maxLength(600)),
                            TextInput::make('home_researchers_video_url')->label('“How to submit” video link')->url()->maxLength(255)->helperText(__('Empty hides the video button.')),
                        ]),
                        Section::make(__('Editorial board'))->schema([
                            Fields::translatable(Textarea::make('home_board_intro')->label('Intro text')->rows(2)->maxLength(400)),
                        ]),
                    ]),
                    Tab::make(__('Mobile app'))->key('app')->icon(Heroicon::OutlinedDevicePhoneMobile)->columns(2)->schema([
                        TextInput::make('ios_app_url')->label('App Store link')->url()->maxLength(255),
                        TextInput::make('android_app_url')->label('Google Play link')->url()->maxLength(255),
                    ]),
                    Tab::make(__('Bank accounts'))->key('bank')->icon(Heroicon::OutlinedBuildingLibrary)
                        ->visible(fn () => config('app.jac_subscriptions'))
                        ->schema([
                            Text::make(__('Shown on the subscription form so subscribers can pay by bank transfer.')),
                            Fields::translatable(TextInput::make('bank_name')->label('Bank')->maxLength(160)),
                            Fields::translatable(TextInput::make('account_holder')->label('Account holder')->maxLength(160)),
                            Repeater::make('bank_accounts')
                                ->label('Accounts')
                                ->columns(4)
                                ->defaultItems(0)
                                ->reorderableWithDragAndDrop()
                                ->itemLabel(fn (array $state) => $state['currency'] ?? null)
                                ->schema([
                                    Select::make('currency')->options(['KWD' => 'KWD', 'USD' => 'USD', 'EUR' => 'EUR'])->required(),
                                    TextInput::make('account_number')->label('Account number')->required()->maxLength(40),
                                    TextInput::make('swift')->label('SWIFT')->maxLength(11),
                                    TextInput::make('iban')->label('IBAN')->maxLength(42),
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
