<?php

namespace App\Filament\Support;

use App\Enums\Site;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\Exports\Exporter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Shared table for the read-only tracking logs (visits, downloads): date, website, device + export. */
class TrackingTable
{
    /** @param class-string<Exporter> $exporter */
    public static function configure(Table $table, array $columns, array $groups, string $exporter): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('site')->label(__('Website'))->badge(),
                ...$columns,
                TextColumn::make('device')->label(__('Device'))->formatStateUsing(fn ($state) => __(ucfirst((string) $state)))->toggleable(),
            ])
            ->groups($groups)
            ->filters([
                SelectFilter::make('site')->label(__('Website'))->options(Site::class),
                SelectFilter::make('device')->label(__('Device'))->options(['mobile' => __('Mobile'), 'desktop' => __('Desktop'), 'tablet' => __('Tablet')]),
                Filter::make('created_at')
                    ->label(__('Date'))
                    ->schema([
                        DatePicker::make('from')->label(__('From')),
                        DatePicker::make('until')->label(__('Until')),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(fn (array $data) => array_values(array_filter([
                        ($data['from'] ?? null) ? __('From').' '.$data['from'] : null,
                        ($data['until'] ?? null) ? __('Until').' '.$data['until'] : null,
                    ]))),
            ])
            ->headerActions([
                TableExports::header($exporter),
            ])
            ->toolbarActions([
                BulkActionGroup::make(TableExports::bulk($exporter)),
            ]);
    }
}
