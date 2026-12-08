<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Premium membership notices. Unlike social notifications they cannot be switched off (they are about
 * the member's own purchase), but they are only emailed when the member has email notifications on.
 */
abstract class BillingNotification extends PlatformNotification
{
    public function preference(): string
    {
        return 'billing';
    }

    public function icon(): string
    {
        return 'gem';
    }

    public function url(): string
    {
        return route('settings.edit').'#premium';
    }

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->settings->email_notifications && $notifiable->hasVerifiedEmail()) {
            $channels[] = 'mail';
        }

        return $channels;
    }
}
