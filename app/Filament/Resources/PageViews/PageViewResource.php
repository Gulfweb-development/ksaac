<?php

namespace App\Filament\Resources\PageViews;

use App\Enums\NavigationGroup;
use App\Filament\Exports\PageViewExporter;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\PageViews\Pages\ListPageViews;
use App\Filament\Support\TrackingTable;
use App\Models\PageView;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use UnitEnum;

/** Every counted page view on the public websites; filterable and exportable. */
class PageViewResource extends BaseResource
{
    protected static ?string $model = PageView::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEye;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Reports;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'reports/visits';

    public static function getLabel(): string
    {
        return __('Visit');
    }

    public static function getPluralLabel(): string
    {
        return __('Visit log');
    }

    public static function table(Table $table): Table
    {
        return TrackingTable::configure($table, [
            TextColumn::make('path')->label(__('Page'))->searchable()->limit(60),
            TextColumn::make('referrer_host')->label(__('Source'))->placeholder(__('Direct'))->searchable(),
        ], [
            Group::make('path')->label(__('Page')),
            Group::make('referrer_host')->label(__('Source')),
        ], PageViewExporter::class);
    }

    public static function getPages(): array
    {
        return ['index' => ListPageViews::route('/')];
    }
}
