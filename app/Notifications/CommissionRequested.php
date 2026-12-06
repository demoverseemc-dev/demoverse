<?php

namespace App\Notifications;

use App\Models\CommissionRequest;
use App\Models\User;

class CommissionRequested extends PlatformNotification
{
    public function __construct(public CommissionRequest $commissionRequest) {}

    public function preference(): string
    {
        return 'commissions';
    }

    public function icon(): string
    {
        return 'palette';
    }

    public function title(): string
    {
        return 'New commission request';
    }

    public function body(): string
    {
        return $this->commissionRequest->client->name.' requested '.$this->commissionRequest->offering->title.'.';
    }

    public function url(): string
    {
        return route('commission-requests.show', $this->commissionRequest);
    }

    public function actor(): ?User
    {
        return $this->commissionRequest->client;
    }
}
