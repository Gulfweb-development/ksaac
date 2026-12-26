<?php

namespace App\Filament\Resources\KidsStories\Schemas;

use App\Filament\Support\Fields;
use App\Models\KidsStory;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KidsStoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fields::withSeo(KidsStory::class, [
                    Section::make()->columnSpanFull()->columns(2)->schema([
                        ...Fields::titleAndSlug(),
                        Textarea::make('description')->rows(2)->maxLength(300)->translatableGroup(),
                        Fields::image('cover', __('Cover'))->required(),
                        ColorPicker::make('cover_color')->label('Cover background')->helperText(__('Shown behind the cover. Empty = automatic.')),
                        Fields::image('pages', __('Story pages'))->multiple()->reorderable()->helperText(__('The illustrated pages in reading order.'))->columnSpanFull(),
                        Fields::pdf(),
                        Toggle::make('is_published')->label('Published')->default(true),
                    ]),
                ]),
            ]);
    }
}
