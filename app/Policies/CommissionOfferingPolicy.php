<?php

namespace App\Policies;

use App\Enums\OfferingStatus;
use App\Models\CommissionOffering;
use App\Models\User;

class CommissionOfferingPolicy
{
    public function view(?User $user, CommissionOffering $offering): bool
    {
        if ($user !== null && $offering->user_id === $user->id) {
            return true;
        }

        return $offering->status !== OfferingStatus::Closed;
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, CommissionOffering $offering): bool
    {
        return $offering->user_id === $user->id;
    }

    public function delete(User $user, CommissionOffering $offering): bool
    {
        return $offering->user_id === $user->id;
    }

    /**
     * Clients can request open offerings that are not their own.
     */
    public function request(User $user, CommissionOffering $offering): bool
    {
        return $user->hasVerifiedEmail()
            && $offering->user_id !== $user->id
            && $offering->isOpen();
    }
}
