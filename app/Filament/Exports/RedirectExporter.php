<?php

namespace App\Filament\Exports;

use App\Models\Redirect;
use Filament\Actions\Exports\ExportColumn;

class RedirectExporter extends BaseExporter
{
    protected static ?string $model = Redirect::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('from_path')->label(__('From path')),
            ExportColumn::make('to_url')->label(__('To')),
            ExportColumn::make('status_code')->label(__('Type')),
            ExportColumn::make('site')->label(__('Website'))->formatStateUsing(fn ($state) => $state?->getLabel() ?? __('Both websites')),
            ExportColumn::make('hits')->label(__('Hits')),
            ExportColumn::make('last_hit_at')->label(__('Last hit')),
            self::yesNo('is_active', 'Active'),
        ];
    }
}
