<?php

namespace App\Notifications;

class PremiumEnded extends BillingNotification
{
    public function title(): string
    {
        return 'Your Premium membership has ended';
    }

    public function body(): string
    {
        return 'You are now on the Free plan. All your projects and files are kept, and your Premium settings come back when you renew.';
    }
}
