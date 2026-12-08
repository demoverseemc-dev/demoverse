<?php

namespace App\Notifications;

use App\Support\Entitlements;
use Carbon\CarbonInterface;

class PremiumExpiring extends BillingNotification
{
    public function __construct(public CarbonInterface $endsAt, public int $daysLeft, public bool $canceled = false) {}

    public function icon(): string
    {
        return 'calendar-clock';
    }

    public function title(): string
    {
        return $this->daysLeft <= 1
            ? 'Your Premium ends tomorrow'
            : "Your Premium ends in {$this->daysLeft} days";
    }

    public function body(): string
    {
        return 'Premium ends on '.$this->endsAt->format('F j, Y').'. Renew to keep your badge, '
            .Entitlements::premiumStorageLabel().' of storage and advanced analytics. Your projects and files are never deleted.';
    }
}
