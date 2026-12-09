<?php

namespace App\Filament\Support;

use Amzad\FilamentTranslatableGroup\TranslatableGroup;
use App\Settings\SeoSettings;
use App\Support\Seo\Seo;
use App\Support\Seo\SeoAnalyzer;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Form building blocks reused across content resources. */
class Fields
{
    /** Arabic + English copies of one field, side by side (or stacked with $columns = 1). */
    public static function translatable(Field $field, int $columns = 2): TranslatableGroup
    {
        return TranslatableGroup::make()->columns($columns)->schema([$field]);
    }

    /** Bilingual title plus a slug that fills from the English title while empty. */
    public static function titleAndSlug(string $title = 'title'): array
    {
        return [
            TranslatableGroup::make()
                ->modifyFieldsUsing(fn (Field $field, string $locale) => $locale !== 'en' ? $field : $field
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => blank($get('slug')) && $set('slug', Str::slug((string) $state))))
                ->schema([TextInput::make($title)->required()->maxLength(255)]),
            TextInput::make('slug')
                ->required()
                ->maxLength(255)
                ->alphaDash()
                ->unique(ignoreRecord: true)
                ->helperText(__('Used in the page address.')),
        ];
    }

    /** Bilingual rich-text body with image/file attachments. */
    public static function richText(string $name = 'body', string $directory = 'content'): TranslatableGroup
    {
        return self::translatable(
            RichEditor::make($name)
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsDirectory($directory)
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'link'],
                    ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList'],
                    ['table', 'attachFiles', 'horizontalRule'],
                    ['alignStart', 'alignCenter', 'alignEnd'],
                    ['undo', 'redo'],
                ]),
            columns: 1,
        );
    }

    public static function image(string $collection = 'image', ?string $label = null): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($collection)
            ->label($label ?? __('Image'))
            ->collection($collection)
            ->image()
            ->imageEditor()
            ->maxSize(5120);
    }

    public static function pdf(string $collection = 'file', ?string $label = null, bool $private = false): SpatieMediaLibraryFileUpload
    {
        $field = SpatieMediaLibraryFileUpload::make($collection)
            ->label($label ?? __('PDF file'))
            ->collection($collection)
            ->acceptedFileTypes(['application/pdf'])
            ->maxSize(51200)
            ->downloadable();

        return $private ? self::private($field) : $field;
    }

    /** Splits a resource form into a "Content" tab (the given components) and an "SEO" tab. */
    public static function withSeo(string $model, array $content, int $columns = 2): Tabs
    {
        return Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
            Tab::make(__('Content'))->key('content')->icon(Heroicon::OutlinedDocumentText)->columns($columns)->schema($content),
            Tab::make(__('SEO'))->key('seo')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([self::seo($model)]),
        ]);
    }

    /**
     * SEO section stored in the record's `seo` relation (seo_meta row): Google preview with length bars,
     * bilingual title / description / focus keyword, share image, advanced flags and the live checklist score.
     */
    public static function seo(string $model): Section
    {
        return Section::make(__('Search appearance'))
            ->description(__('How this page appears in Google and when shared. Empty fields fall back to the Content tab.'))
            ->relationship('seo')
            ->columnSpanFull()
            ->afterHeader([
                Text::make(fn (Get $get) => __('SEO score: :score', ['score' => SeoAnalyzer::forForm($get, $model)->score()]))
                    ->badge()
                    ->color(fn (Get $get) => SeoAnalyzer::color(SeoAnalyzer::forForm($get, $model)->score())),
            ])
            ->schema([
                View::make('filament.seo.preview')->viewData(fn (Get $get) => [
                    'model' => $model,
                    'url' => Seo::baseUrl(SeoAnalyzer::formSite($get, $model)).'/'.ltrim(Seo::config($model)['path'].'/', '/'),
                    'template' => app(SeoSettings::class)->for('title_template', SeoAnalyzer::formSite($get, $model)) ?: '%title%',
                    'config' => Seo::config($model),
                    'limits' => [SeoAnalyzer::TITLE_MIN, SeoAnalyzer::TITLE_MAX, SeoAnalyzer::DESCRIPTION_MIN, SeoAnalyzer::DESCRIPTION_MAX],
                ]),
                self::translatable(TextInput::make('focus_keyword')->label(__('Focus keyword'))->maxLength(100)->live(onBlur: true)
                    ->helperText(__('The main phrase people would search to find this page.'))),
                self::translatable(TextInput::make('title')->label(__('SEO title'))->maxLength(120)->live(onBlur: true)
                    ->helperText(__('Leave empty to use the title with the site template.'))),
                self::translatable(Textarea::make('description')->label(__('Meta description'))->rows(2)->maxLength(320)->live(onBlur: true)),
                Grid::make(2)->schema([
                    FileUpload::make('image')
                        ->label(__('Share image'))
                        ->helperText(__('Shown on Facebook, X and WhatsApp. 1200×630 works best. Empty = the content image.'))
                        ->image()
                        ->directory('seo')
                        ->maxSize(5120)
                        ->live(),
                    self::translatable(TextInput::make('image_alt')->label(__('Image alt text'))->maxLength(150)->live(onBlur: true), columns: 1),
                ]),
                Fieldset::make(__('Advanced'))->columns(2)->schema([
                    ...(Seo::hasOwnSlug($model) ? [] : [
                        TextInput::make('slug')->label(__('Slug'))->alphaDash()->maxLength(150)->live(onBlur: true)
                            ->helperText(__('Page address. Empty = the record number.')),
                    ]),
                    TextInput::make('canonical_url')->label(__('Canonical URL'))->url()->maxLength(255)
                        ->helperText(__('Only when this content is published at another address first.')),
                    Select::make('schema_type')->label(__('Schema type'))
                        ->options(array_combine(Seo::SCHEMA_TYPES, Seo::SCHEMA_TYPES))
                        ->placeholder(__('Default: :type', ['type' => Seo::config($model)['schema']])),
                    Toggle::make('noindex')->label(__('Hide from search engines (noindex)')),
                    Toggle::make('nofollow')->label(__('Do not follow links (nofollow)')),
                ]),
                View::make('filament.seo.checklist')->viewData(fn (Get $get) => ['checks' => SeoAnalyzer::forForm($get, $model)->checks()]),
            ]);
    }

    /** Store on the private disk (no public URL); admins download through short-lived signed links. */
    public static function private(SpatieMediaLibraryFileUpload $field): SpatieMediaLibraryFileUpload
    {
        return $field->disk('local')->visibility('private');
    }
}
