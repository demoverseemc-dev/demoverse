<?php

namespace App\Notifications;

use Carbon\CarbonInterface;

class PremiumActivated extends BillingNotification
{
    public function __construct(public CarbonInterface $endsAt) {}

    public function title(): string
    {
        return 'Welcome to '.config('demoverse.brand').' Premium';
    }

    public function body(): string
    {
        return 'Your payment was confirmed. Premium is active until '.$this->endsAt->format('F j, Y').'.';
    }
}
