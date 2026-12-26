<?php

namespace App\Filament\Resources\HeroSlides\Schemas;

use App\Enums\Site;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HeroSlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->columnSpanFull()->columns(2)->schema([
                    Select::make('site')->options(Site::class)->default(Site::Ksaac)->required(),
                    Fields::image(label: __('Cover image'))->required()
                        ->helperText(__('Shown on its own, or before the video loads.')),
                    Fields::image('image_en', __('English image (optional)'))
                        ->helperText(__('Only for images with text in them; empty = the cover image in both languages.')),
                    SpatieMediaLibraryFileUpload::make('video')
                        ->label(__('Background video (optional)'))
                        ->collection('video')
                        ->acceptedFileTypes(['video/mp4', 'video/webm'])
                        ->maxSize(51200)
                        ->helperText(__('MP4 or WebM, up to 50 MB. Plays muted on a loop.')),
                    TextInput::make('kicker')->label('Small heading')->maxLength(120)->translatableGroup(),
                    TextInput::make('title')->required()->maxLength(160)->translatableGroup(),
                    TextInput::make('highlight')->label('Highlighted line')->helperText(__('Optional second title line, shown in the accent colour.'))->maxLength(160)->translatableGroup(),
                    Textarea::make('subtitle')->rows(2)->maxLength(300)->translatableGroup(),
                    TextInput::make('button_label')->maxLength(40)->translatableGroup(),
                    TextInput::make('button_url')->label('Button link')->maxLength(255),
                    TextInput::make('secondary_button_label')->label('Second button label')->maxLength(40)->translatableGroup(),
                    TextInput::make('secondary_button_url')->label('Second button link')->maxLength(255),
                    TextInput::make('image_position')
                        ->label('Image focus')
                        ->helperText(__('Which part of the photo stays visible when it is cropped, e.g. center, left center, 30% center.'))
                        ->datalist(['center', 'top', 'bottom', 'left center', 'right center', '30% center', '70% center'])
                        ->regex('/^[a-z0-9%. ]+$/')
                        ->maxLength(40),
                    Toggle::make('is_active')->label('Visible on website')->default(true),
                ]),
            ]);
    }
}
