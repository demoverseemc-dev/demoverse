<?php

namespace App\Policies;

use App\Models\PortfolioItem;
use App\Models\User;

class PortfolioItemPolicy
{
    public function view(?User $user, PortfolioItem $item): bool
    {
        if ($user !== null && $item->user_id === $user->id) {
            return true;
        }

        return $item->is_public && $item->user->profile->is_public;
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, PortfolioItem $item): bool
    {
        return $item->user_id === $user->id;
    }

    public function delete(User $user, PortfolioItem $item): bool
    {
        return $item->user_id === $user->id;
    }
}
