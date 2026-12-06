<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;

/**
 * Tells a removed member they lost access. It links to the inbox, never to the group, and carries no message content.
 */
class GroupMemberRemoved extends PlatformNotification
{
    public function __construct(public Conversation $conversation, public User $removedBy) {}

    public function preference(): string
    {
        return 'messages';
    }

    public function icon(): string
    {
        return 'user-minus';
    }

    public function title(): string
    {
        return 'You were removed from '.$this->conversation->name;
    }

    public function body(): string
    {
        return 'You no longer have access to this group’s messages.';
    }

    public function url(): string
    {
        return route('messages.index');
    }

    public function actor(): ?User
    {
        return $this->removedBy;
    }
}
