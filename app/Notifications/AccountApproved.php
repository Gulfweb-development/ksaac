<?php

namespace App\Notifications;

use App\Settings\JacSettings;
use App\Support\MailBrand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a researcher an editor approved their JAC account, so they can now submit research. */
class AccountApproved extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return (new MailMessage)->markdown('notifications::email', ['brand' => MailBrand::JAC])
            ->subject(__('Your Journal of Arab Children account is approved'))
            ->greeting(__('Dear :name,', ['name' => $notifiable->name]))
            ->line(__('The journal has approved your researcher account. You can now submit research for publication and follow its review.'))
            ->action(__('Submit your research'), app(JacSettings::class)->websiteUrl().$prefix.'/submit')
            ->salutation(__('Journal of Arab Children'));
    }
}
