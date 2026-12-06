<?php

namespace App\Notifications;

use App\Models\CommissionRequest;
use App\Models\User;

class CommissionStatusUpdated extends PlatformNotification
{
    public function __construct(public CommissionRequest $commissionRequest, public User $changedBy) {}

    public function preference(): string
    {
        return 'commissions';
    }

    public function icon(): string
    {
        return 'refresh-cw';
    }

    public function title(): string
    {
        return 'Commission '.strtolower($this->commissionRequest->status->label());
    }

    public function body(): string
    {
        return $this->changedBy->name.' marked '.$this->commissionRequest->offering->title.' as '.strtolower($this->commissionRequest->status->label()).'.';
    }

    public function url(): string
    {
        return route('commission-requests.show', $this->commissionRequest);
    }

    public function actor(): ?User
    {
        return $this->changedBy;
    }
}
