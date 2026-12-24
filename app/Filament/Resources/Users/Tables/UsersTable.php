<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Exports\UserExporter;
use App\Filament\Support\Filters;
use App\Filament\Support\TableExports;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => $record->image_url),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('mobile')
                    ->searchable(),
                TextColumn::make('approved_at')
                    ->label('Account')
                    ->badge()
                    ->state(fn (User $record) => $record->approved_at ? __('Approved') : __('Awaiting approval'))
                    ->color(fn (User $record) => $record->approved_at ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('approved')
                    ->label('Account')
                    ->trueLabel(__('Approved'))
                    ->falseLabel(__('Awaiting approval'))
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('approved_at'),
                        false: fn (Builder $q) => $q->whereNull('approved_at'),
                    ),
                Filters::dateRange(),
            ])
            ->headerActions([
                TableExports::header(UserExporter::class),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(__('The researcher can then submit research and gets an email saying so.'))
                    ->visible(fn (User $record) => ! $record->approved_at)
                    ->action(fn (User $record) => $record->approve())
                    ->successNotificationTitle(__('Account approved')),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...TableExports::bulk(UserExporter::class),
                    BulkAction::make('approve')
                        ->label('Approve')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->approve())
                        ->deselectRecordsAfterCompletion()
                        ->successNotificationTitle(__('Accounts approved')),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
