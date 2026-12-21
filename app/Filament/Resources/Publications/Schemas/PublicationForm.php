<?php

namespace App\Filament\Resources\Publications\Schemas;

use App\Filament\Support\Fields;
use App\Models\Publication;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PublicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fields::withSeo(Publication::class, columns: 3, content: [
                    Group::make()->columnSpan(2)->schema([
                        Section::make(__('Content'))->schema([
                            ...Fields::titleAndSlug(),
                            TextInput::make('author')->label('Author or editor')->maxLength(255)->translatableGroup(),
                            Fields::richText('description', 'publications'),
                        ]),
                    ]),
                    Group::make()->columnSpan(1)->schema([
                        Section::make(__('Publishing'))->schema([
                            Select::make('publication_category_id')->label('Category')->relationship('category', 'slug')->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->preload(),
                            TextInput::make('year')->numeric()->minValue(1980)->maxValue(now()->year + 1),
                            TextInput::make('pages')->numeric()->minValue(1)->maxValue(65535),
                            TextInput::make('purchase_url')->label('Purchase link')->helperText(__('Optional external shop link. Empty = the website purchase form.'))->url()->maxLength(255),
                            TextInput::make('price')->label('Price (KD)')->numeric()->minValue(0)->maxValue(99999)->step(0.001)->helperText(__('Optional. Shown on the book page and the purchase form.')),
                            Toggle::make('is_published')->label('Published'),
                            Toggle::make('is_featured')->label('Feature on homepage'),
                            Toggle::make('requires_login')->label('Private')->helperText(__('Marked private on the old site. Not enforced yet.')),
                            Fields::image('cover', __('Cover')),
                            ColorPicker::make('cover_color')->label('Cover background')->helperText(__('Shown behind the cover. Empty = automatic.')),
                            Fields::pdf(),
                        ]),
                    ]),
                ]),
            ]);
    }
}
