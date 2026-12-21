<?php

namespace App\Filament\Resources\LibraryItems;

use App\Enums\NavigationGroup;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\LibraryItems\Pages\ManageLibraryItems;
use App\Filament\Support\Columns;
use App\Models\LibraryItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Information center catalogue (the old ksaac.org library list). */
class LibraryItemResource extends BaseResource
{
    protected static ?string $model = LibraryItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Ksaac;

    protected static ?int $navigationSort = 12;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(500)->translatableGroup()->columnSpanFull(),
            TextInput::make('author')->maxLength(255)->translatableGroup()->columnSpanFull(),
            TextInput::make('subject')->maxLength(255)->translatableGroup()->columnSpanFull(),
            Select::make('library_publisher_id')->label('Publisher')->relationship('publisher', 'name')->searchable()->preload()
                ->createOptionForm([TextInput::make('name')->required()->maxLength(255)]),
            TextInput::make('year')->numeric()->minValue(1800)->maxValue(now()->year + 1),
            TextInput::make('isbn')->label('ISBN')->maxLength(32),
            TextInput::make('catalogue_number')->label('Catalogue number')->maxLength(64),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                Columns::translatable('title'),
                Columns::translatable('author'),
                Columns::translatable('subject'),
                TextColumn::make('publisher.name')->label('Publisher')->toggleable(),
                TextColumn::make('year')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('library_publisher_id')->label('Publisher')->relationship('publisher', 'name')->searchable()->preload(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageLibraryItems::route('/')];
    }
}
