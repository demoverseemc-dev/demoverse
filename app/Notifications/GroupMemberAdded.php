<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Str;

class GroupMemberAdded extends PlatformNotification
{
    public function __construct(public Conversation $conversation, public User $addedBy) {}

    public function preference(): string
    {
        return 'messages';
    }

    public function icon(): string
    {
        return 'users';
    }

    public function title(): string
    {
        return $this->addedBy->name.' added you to '.$this->conversation->name;
    }

    public function body(): string
    {
        return filled($this->conversation->description)
            ? Str::limit((string) $this->conversation->description, 120)
            : 'Open the group to say hello to everyone.';
    }

    public function url(): string
    {
        return route('messages.show', $this->conversation);
    }

    public function actor(): ?User
    {
        return $this->addedBy;
    }
}
