<?php

namespace App\Notifications;

use App\Enums\Site;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the society (KSAAC website settings email) that a contact form message arrived. */
class ContactMessageReceived extends Notification
{
    use Queueable;

    public function __construct(public ContactMessage $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->message;

        return (new MailMessage)->markdown('notifications::email', ['brand' => $m->site === Site::Jac ? MailBrand::JAC : null])
            ->subject(__('New message from the website: :subject', ['subject' => $m->subject]))
            ->replyTo($m->email, $m->name)
            ->line(__('From: :name, :email', ['name' => $m->name, 'email' => $m->email]).($m->phone ? ', '.$m->phone : ''))
            ->line($m->message)
            ->action(__('Open the message'), ContactMessageResource::getUrl('view', ['record' => $m], panel: 'admin'));
    }
}
