<?php

namespace App\Notifications;

use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the society (KSAAC website settings email) that a book purchase request arrived. */
class PurchaseRequested extends Notification
{
    use Queueable;

    public function __construct(public PurchaseRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request;

        return (new MailMessage)
            ->subject(__('New book purchase request: :book', ['book' => $r->book_title]))
            ->replyTo($r->email, $r->name)
            ->line(__('Book: :book (quantity :qty)', ['book' => $r->book_title, 'qty' => $r->quantity]))
            ->line(__('From: :name, :phone, :email', ['name' => $r->name, 'phone' => $r->phone, 'email' => $r->email]))
            ->line(__('Address: :address', ['address' => $r->address]))
            ->when(filled($r->message), fn (MailMessage $mail) => $mail->line(__('Message: :message', ['message' => $r->message])))
            ->line($r->hasMedia('receipt') ? __('A deposit receipt is attached to the request in the admin.') : __('No deposit receipt was uploaded.'))
            ->action(__('Open the request'), PurchaseRequestResource::getUrl('view', ['record' => $r], panel: 'admin'));
    }
}
