<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPurchaseRequest extends ViewRecord
{
    protected static string $resource = PurchaseRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label(__('Reply by email'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->url(fn (PurchaseRequest $record) => 'mailto:'.$record->email.'?subject='.rawurlencode($record->book_title)),
            Action::make('markHandled')
                ->label(__('Mark as handled'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn (PurchaseRequest $record) => $record->handled_at === null)
                ->action(fn (PurchaseRequest $record) => $record->update(['handled_at' => now()])),
            Action::make('markOpen')
                ->label(__('Mark as not handled'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (PurchaseRequest $record) => $record->handled_at !== null)
                ->action(fn (PurchaseRequest $record) => $record->update(['handled_at' => null])),
            DeleteAction::make(),
        ];
    }
}
