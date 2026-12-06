<?php

namespace App\Notifications;

use App\Models\User;

class NewFollower extends PlatformNotification
{
    public function __construct(public User $follower) {}

    public function preference(): string
    {
        return 'followers';
    }

    public function icon(): string
    {
        return 'user-plus';
    }

    public function title(): string
    {
        return $this->follower->name.' started following you';
    }

    public function body(): string
    {
        return '@'.$this->follower->username.' is now following your work.';
    }

    public function url(): string
    {
        return $this->follower->profileUrl();
    }

    public function actor(): ?User
    {
        return $this->follower;
    }
}
