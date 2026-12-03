<?php

namespace App\Filament\Resources\Downloads;

use App\Enums\NavigationGroup;
use App\Filament\Exports\DownloadExporter;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Downloads\Pages\ListDownloads;
use App\Filament\Support\TrackingTable;
use App\Models\Download;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Every file downloaded from the public websites; filterable and exportable. */
class DownloadResource extends BaseResource
{
    protected static ?string $model = Download::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Reports;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'reports/downloads';

    public static function getLabel(): string
    {
        return __('Download');
    }

    public static function getPluralLabel(): string
    {
        return __('Download log');
    }

    public static function table(Table $table): Table
    {
        return TrackingTable::configure($table, [
            TextColumn::make('file_name')->label(__('File'))->searchable()->limit(60),
            TextColumn::make('model_type')->label(__('Belongs to'))->formatStateUsing(fn ($state) => __(Str::headline((string) $state))),
        ], [
            Group::make('file_name')->label(__('File')),
        ], DownloadExporter::class);
    }

    public static function getPages(): array
    {
        return ['index' => ListDownloads::route('/')];
    }
}
