<?php

namespace App\Notifications;

use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Str;

class NewMessage extends PlatformNotification
{
    public function __construct(public Message $message) {}

    public function preference(): string
    {
        return 'messages';
    }

    public function icon(): string
    {
        return $this->message->conversation?->isGroup() ? 'users' : 'message-square';
    }

    public function title(): string
    {
        $conversation = $this->message->conversation;

        if ($conversation?->isGroup()) {
            return 'New message in '.$conversation->name;
        }

        return 'New message from '.$this->message->user->name;
    }

    public function body(): string
    {
        $text = Str::of((string) $this->message->body)->squish()->limit(120)->toString();
        $photos = $this->message->relationLoaded('attachments') ? $this->message->attachments->count() : $this->message->attachments()->count();

        if ($text === '' && $photos > 0) {
            $text = $photos === 1 ? 'Sent a photo' : "Sent {$photos} photos";
        }

        return $this->message->conversation?->isGroup() ? $this->message->user->name.': '.$text : $text;
    }

    public function url(): string
    {
        return route('messages.show', $this->message->conversation_id);
    }

    public function actor(): ?User
    {
        return $this->message->user;
    }
}
