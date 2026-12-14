<?php

namespace App\Filament\Resources\PurchaseRequests\Tables;

use App\Filament\Support\Filters;
use App\Models\PurchaseRequest;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PurchaseRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('handled_at')
                    ->label('')
                    ->state(fn (PurchaseRequest $record) => $record->handled_at !== null)
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::Clock)
                    ->trueColor('gray')
                    ->falseColor('warning')
                    ->tooltip(fn (PurchaseRequest $record) => $record->handled_at ? __('Handled') : __('Not handled yet')),
                TextColumn::make('book_title')->label('Book')->searchable()->limit(50),
                TextColumn::make('quantity')->label('Qty')->numeric(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Received at')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('handled')
                    ->label('Status')
                    ->trueLabel(__('Handled'))
                    ->falseLabel(__('Not handled yet'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('handled_at'),
                        false: fn (Builder $query) => $query->whereNull('handled_at'),
                    ),
                Filters::dateRange('created_at', __('Received at')),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markHandled')
                        ->label(__('Mark as handled'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => PurchaseRequest::whereKey($records->modelKeys())->whereNull('handled_at')->update(['handled_at' => now()])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
