<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Resources\EditorialMembers\EditorialMemberResource;
use App\Filament\Resources\HeroSlides\HeroSlideResource;
use App\Filament\Resources\Issues\IssueResource;
use App\Filament\Resources\JournalNews\JournalNewsResource;
use App\Filament\Resources\Videos\VideoResource;
use App\Filament\Support\Fields;
use App\Settings\JacSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * jac-kw.org home page: which sections show, in what order, with what headings; plus the About and Researchers blocks.
 * Same settings as JAC website settings (JacSettings); this page saves only its own fields.
 */
class JacHomepage extends SettingsPage
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string $settings = JacSettings::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Jac;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'jac/homepage';

    public function getTitle(): string|Htmlable
    {
        return __('Journal homepage');
    }

    public static function getNavigationLabel(): string
    {
        return __('Homepage');
    }

    /** Keep exactly the sections the site can render: add new ones at the end, drop unknown keys. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $saved = collect($data['home_sections'] ?? [])->keyBy('key')->only(JacSettings::HOME_SECTIONS);
        $empty = ['ar' => '', 'en' => ''];

        foreach (JacSettings::HOME_SECTIONS as $key) {
            $saved[$key] ??= ['key' => $key, 'visible' => false, 'kicker' => $empty, 'title' => $empty, 'subtitle' => $empty, 'url' => null];
        }

        $data['home_sections'] = $saved->values()->all();

        return $data;
    }

    public static function sectionLabel(string $key): string
    {
        return match ($key) {
            'slider' => __('Photo slider'),
            'about' => __('About the journal'),
            'issues' => __('Journal issues'),
            'researchers' => __('For researchers'),
            'news' => __('News & events'),
            'videos' => __('Videos'),
            'board' => __('Editorial board'),
            'newsletter' => __('Mailing list and app'),
            default => $key,
        };
    }

    /** Info box for a section whose content lives on another admin screen or tab. */
    private static function managedElsewhere(string $key, string $text, ?string $url = null, ?string $label = null): Callout
    {
        return Callout::make($text)
            ->icon(Heroicon::OutlinedInformationCircle)
            ->color('info')
            ->footerActions($url ? [Action::make("manage_$key")->label($label)->url($url)->link()] : [])
            ->visible(fn (Get $get) => $get('key') === $key);
    }

    private static function uses(Get $get, string $field): bool
    {
        return in_array($field, JacSettings::HOME_SECTION_FIELDS[$get('key')] ?? [], true);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                    Tab::make(__('Sections'))->key('sections')->icon(Heroicon::OutlinedQueueList)->schema([
                        Repeater::make('home_sections')
                            ->hiddenLabel()
                            ->helperText(__('Drag to reorder. Turn a section off to hide it from the homepage.'))
                            ->addable(false)
                            ->deletable(false)
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->collapsed()
                            ->itemLabel(fn (array $state) => self::sectionLabel($state['key']).(($state['visible'] ?? true) ? '' : ' — '.__('hidden')))
                            ->schema([
                                Hidden::make('key'),
                                Toggle::make('visible')->label('Show on homepage')->live(),
                                self::managedElsewhere('slider', __('Slides are managed in Hero slides (site: Journal of Arab Children).'), HeroSlideResource::getUrl(), __('Manage hero slides')),
                                self::managedElsewhere('about', __('Text, aims and cover picture are in the “About block” tab.')),
                                self::managedElsewhere('researchers', __('Text and video link are in the “Researchers band” tab.')),
                                self::managedElsewhere('issues', __('Shows the 8 latest published issues with a cover.'), IssueResource::getUrl(), __('Manage issues')),
                                self::managedElsewhere('news', __('Shows the 5 latest published journal news items.'), JournalNewsResource::getUrl(), __('Manage news')),
                                self::managedElsewhere('videos', __('Shows the first 4 active videos.'), VideoResource::getUrl(), __('Manage videos')),
                                self::managedElsewhere('board', __('Shows active editorial board members.'), EditorialMemberResource::getUrl(), __('Manage board')),
                                self::managedElsewhere('newsletter', __('The app box shows when a Google Play link is set in Website settings → Mobile app.')),
                                Fields::translatable(TextInput::make('kicker')->label('Small heading')->maxLength(80))
                                    ->visible(fn (Get $get) => self::uses($get, 'kicker')),
                                Fields::translatable(TextInput::make('title')->label('Heading')->maxLength(160))
                                    ->visible(fn (Get $get) => self::uses($get, 'title')),
                                Fields::translatable(Textarea::make('subtitle')->label('Intro text')->rows(2)->maxLength(400))
                                    ->visible(fn (Get $get) => self::uses($get, 'subtitle')),
                                TextInput::make('url')->label('Channel link')->url()->maxLength(255)
                                    ->helperText(__('Empty hides the link.'))
                                    ->visible(fn (Get $get) => self::uses($get, 'url')),
                            ]),
                    ]),
                    Tab::make(__('About block'))->key('about')->icon(Heroicon::OutlinedInformationCircle)->columns(2)->schema([
                        Fields::translatable(TextInput::make('home_about_kicker')->label('Small heading')->maxLength(80)),
                        Fields::translatable(TextInput::make('home_about_title')->label('Title')->maxLength(160)),
                        Fields::translatable(Textarea::make('home_about_body')->label('Text')->rows(5)->maxLength(1500)),
                        Fields::translatable(Textarea::make('home_about_aims')->label('Aims')->rows(6)->maxLength(1500)->helperText(__('One aim per line.'))),
                        Fields::translatable(TextInput::make('home_about_badge')->label('Badge text')->maxLength(120)),
                        Fields::translatable(TextInput::make('home_about_sponsor')->label('Badge sponsor (bold)')->maxLength(120)),
                        FileUpload::make('home_about_image')->label('Cover picture')->image()->directory('settings')->helperText(__('Empty = the journal cover from the design.')),
                    ]),
                    Tab::make(__('Researchers band'))->key('researchers')->icon(Heroicon::OutlinedAcademicCap)->columns(2)->schema([
                        Fields::translatable(TextInput::make('home_researchers_kicker')->label('Small heading')->maxLength(80)),
                        Fields::translatable(TextInput::make('home_researchers_title')->label('Title')->maxLength(160)),
                        Fields::translatable(Textarea::make('home_researchers_body')->label('Text')->rows(3)->maxLength(600)),
                        TextInput::make('home_researchers_video_url')->label('“How to submit” video link')->url()->maxLength(255)->helperText(__('Empty hides the video button.')),
                    ]),
                ]),
            ]);
    }
}
