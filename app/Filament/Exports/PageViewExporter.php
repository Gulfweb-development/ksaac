<?php

namespace App\Filament\Exports;

use App\Models\PageView;
use Filament\Actions\Exports\ExportColumn;

class PageViewExporter extends BaseExporter
{
    protected static ?string $model = PageView::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label(__('Date')),
            ExportColumn::make('site')->label(__('Website'))->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('path')->label(__('Page')),
            ExportColumn::make('referrer_host')->label(__('Source'))->formatStateUsing(fn ($state) => $state ?: __('Direct')),
            ExportColumn::make('device')->label(__('Device'))->formatStateUsing(fn ($state) => __(ucfirst((string) $state))),
        ];
    }
}
