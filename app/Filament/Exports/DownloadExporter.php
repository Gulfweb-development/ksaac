<?php

namespace App\Filament\Exports;

use App\Models\Download;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Support\Str;

class DownloadExporter extends BaseExporter
{
    protected static ?string $model = Download::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label(__('Date')),
            ExportColumn::make('site')->label(__('Website'))->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('file_name')->label(__('File')),
            ExportColumn::make('model_type')->label(__('Belongs to'))->formatStateUsing(fn ($state) => __(Str::headline((string) $state))),
            ExportColumn::make('device')->label(__('Device'))->formatStateUsing(fn ($state) => __(ucfirst((string) $state))),
        ];
    }
}
