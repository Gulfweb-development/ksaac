<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Support\Fields;
use App\Settings\JacSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\CheckboxList;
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

/** Journal website identity, contact details, header, top bar, footer, sidebars, app links and bank accounts. Home page copy: JacHomepage. */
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

    /** Icons the JAC site draws (resources/views/components/site/icon.blade.php there). */
    public static function iconOptions(): array
    {
        return [
            'info' => __('Info'), 'users' => __('People'), 'user' => __('Person'), 'doc' => __('Document'), 'book' => __('Book'),
            'books' => __('Books'), 'send' => __('Send'), 'search' => __('Search'), 'mail' => __('Mail'), 'phone' => __('Phone'),
            'pin' => __('Location'), 'link' => __('Link'), 'calendar' => __('Calendar'), 'award' => __('Award'), 'folder' => __('Folder'),
            'pdf' => __('PDF'), 'lock' => __('Lock'), 'globe' => __('Globe'),
        ];
    }

    /** Bilingual label + link (+ optional icon) list. */
    private static function links(string $name, string $label, bool $icon = true): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->columns($icon ? 3 : 2)
            ->defaultItems(0)
            ->reorderableWithDragAndDrop()
            ->collapsible()
            ->itemLabel(fn (array $state) => $state['label'][app()->getLocale()] ?? $state['label']['ar'] ?? null)
            ->schema([
                TextInput::make('label')->required()->maxLength(80)->translatableGroup()->columnSpanFull(),
                TextInput::make('url')->label('Link')->required()->maxLength(255)->helperText(__('Use /about for pages on this site.'))->columnSpan($icon ? 2 : 'full'),
                ...($icon ? [Select::make('icon')->options(self::iconOptions())] : []),
            ]);
    }

    private static function sidebar(string $page, string $label): CheckboxList
    {
        $names = [
            'toc' => __('“On this page” headings list'),
            'contact' => __('Contact the journal'),
            'related' => __('Other news / other issues'),
            'researchers' => __('For researchers links'),
            'useful_links' => __('Useful links'),
            'correspondence' => __('Send all correspondence to'),
            'video' => __('“How to submit” video'),
        ];

        return CheckboxList::make("sidebars.$page")
            ->label($label)
            ->options(collect(JacSettings::SIDEBAR_BOXES[$page])->mapWithKeys(fn ($key) => [$key => $names[$key]])->all())
            ->helperText(__('Shown in this order. Untick all to show no sidebar boxes.'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                    Tab::make(__('Identity'))->key('identity')->icon(Heroicon::OutlinedIdentification)->columns(2)->schema([
                        Fields::translatable(TextInput::make('name')->label('Journal name')->required()->maxLength(160)),
                        TextInput::make('website_url')->label('Website address')->url()->maxLength(255)
                            ->placeholder(config('app.jac_url'))
                            ->helperText(__('Used by “View website” in the admin menu and in emails. Empty = :url', ['url' => config('app.jac_url')])),
                        FileUpload::make('logo')->image()->directory('settings')->helperText(__('Shown in the website header, footer, emails and printed pages. Empty = the journal emblem.')),
                        FileUpload::make('favicon')->image()->directory('settings')->maxSize(512)->helperText(__('Browser tab icon: a square PNG, SVG or ICO. Empty = the journal emblem.')),
                    ]),
                    Tab::make(__('Contact details'))->key('contact')->icon(Heroicon::OutlinedPhone)->columns(3)->schema([
                        TextInput::make('phone')->maxLength(80),
                        TextInput::make('fax')->maxLength(40),
                        TextInput::make('email')->email()->maxLength(255),
                        Fields::translatable(Textarea::make('address')->rows(2)->maxLength(300)),
                        Fields::translatable(TextInput::make('po_box')->label('P.O. Box')->maxLength(120)),
                    ]),
                    Tab::make(__('Header'))->key('header')->icon(Heroicon::OutlinedWindow)->schema([
                        Section::make(__('Header button'))->columns(2)->schema([
                            Fields::translatable(TextInput::make('header_cta_label')->label('Button text')->maxLength(40))->columnSpanFull(),
                            TextInput::make('header_cta_url')->label('Button link')->maxLength(255)->helperText(__('Use /submit for pages on this site. Empty text hides the button.')),
                        ]),
                        Section::make(__('Top bar'))->columns(2)->schema([
                            Text::make(__('The sign-in link and the language switch always show.'))->columnSpanFull(),
                            Fields::translatable(TextInput::make('parent_label')->label('Society link text')->maxLength(120))->columnSpanFull(),
                            TextInput::make('parent_url')->label('Society link')->url()->maxLength(255)->helperText(__('Empty = the KSAAC website. Also used for the link at the bottom of the footer.')),
                            self::links('util_links', __('Extra top-bar links'))->columnSpanFull(),
                        ]),
                        Section::make(__('Search suggestions'))->schema([
                            Repeater::make('search_suggestions')
                                ->hiddenLabel()
                                ->helperText(__('Words offered under the header search box.'))
                                ->columns(2)
                                ->defaultItems(0)
                                ->maxItems(8)
                                ->reorderableWithDragAndDrop()
                                ->schema([
                                    TextInput::make('ar')->label('Arabic')->required()->maxLength(40)->extraInputAttributes(['dir' => 'rtl']),
                                    TextInput::make('en')->label('English')->required()->maxLength(40),
                                ]),
                        ]),
                    ]),
                    Tab::make(__('Footer'))->key('footer')->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
                        Fields::translatable(Textarea::make('footer_about')->label('About text')->rows(3)->maxLength(400)),
                        Fields::translatable(TextInput::make('copyright')->maxLength(160)),
                        Repeater::make('footer_columns')
                            ->label('Link columns')
                            ->helperText(__('Shown between the about text and the contact details.'))
                            ->defaultItems(0)
                            ->maxItems(3)
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->itemLabel(fn (array $state) => $state['title'][app()->getLocale()] ?? $state['title']['ar'] ?? null)
                            ->schema([
                                TextInput::make('title')->label('Column heading')->required()->maxLength(60)->translatableGroup(),
                                self::links('links', __('Links'), icon: false),
                            ]),
                    ]),
                    Tab::make(__('Sidebars'))->key('sidebars')->icon(Heroicon::OutlinedViewColumns)->schema([
                        Section::make(__('Boxes per page'))->columns(2)->schema([
                            self::sidebar('page', __('About, publishing rules and other text pages')),
                            self::sidebar('news', __('News item')),
                            self::sidebar('issue', __('Issue page')),
                            self::sidebar('submit', __('Submit research page')),
                            Text::make(__('The subscribers box on the current issue always shows while it is for subscribers only. Contact details come from the Contact details tab; the video from Homepage → Researchers band.'))->columnSpanFull(),
                        ]),
                        Section::make(__('Box links'))->columns(2)->schema([
                            self::links('researcher_links', __('For researchers')),
                            self::links('useful_links', __('Useful links')),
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
                ]),
            ]);
    }
}
