<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Filament\Resources\Publications\PublicationResource;
use App\Models\PurchaseRequest;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(__('Order'))
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('book_title')->label('Book')->weight('bold')->columnSpanFull()
                            ->url(fn (PurchaseRequest $record) => $record->publication ? PublicationResource::getUrl('edit', ['record' => $record->publication]) : null),
                        TextEntry::make('quantity')->label('Quantity'),
                        TextEntry::make('publication.price')->label('Price (KD)')->placeholder('—'),
                        // Receipt is on the private disk: short-lived signed link, like journal submission files.
                        TextEntry::make('receipt')->label('Deposit receipt')->columnSpanFull()
                            ->state(fn (PurchaseRequest $record) => ($media = $record->getFirstMedia('receipt'))
                                ? '<a class="underline" target="_blank" href="'.e($media->getTemporaryUrl(now()->addMinutes(30))).'">'.e($media->file_name).'</a>'
                                : null)
                            ->html()
                            ->placeholder(__('No receipt uploaded')),
                        // dir=auto: requests arrive in Arabic or English regardless of the admin's language.
                        TextEntry::make('message')->columnSpanFull()->placeholder('—')->formatStateUsing(fn (string $state) => nl2br(e($state)))->html()->extraAttributes(['dir' => 'auto']),
                    ]),
                Section::make(__('Buyer'))
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('name')->extraAttributes(['dir' => 'auto']),
                        TextEntry::make('phone')->copyable()->url(fn (PurchaseRequest $record) => 'tel:'.$record->phone),
                        TextEntry::make('email')->copyable()->url(fn (PurchaseRequest $record) => 'mailto:'.$record->email),
                        TextEntry::make('address')->extraAttributes(['dir' => 'auto']),
                        TextEntry::make('locale')->label('Language')->formatStateUsing(fn (string $state) => $state === 'en' ? 'English' : 'العربية'),
                        TextEntry::make('created_at')->label('Received at')->dateTime(),
                        TextEntry::make('handled_at')->label('Handled at')->dateTime()->placeholder(__('Not handled yet')),
                    ]),
            ]);
    }
}
