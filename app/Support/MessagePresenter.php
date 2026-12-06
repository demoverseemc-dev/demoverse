<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns messaging models into the plain arrays shared by the Blade views and the JSON endpoints.
 *
 * Every string in these arrays is plain text. The browser writes them with textContent / x-text,
 * never as HTML; Blade escapes them on the server.
 */
class MessagePresenter
{
    /**
     * @return array{id: int, kind: string, body: string, mine: bool, time_iso: string, time_human: string, day_key: string, day_label: string, sender: array{id: int, name: string, username: ?string, avatar: ?string, initials: string}|null, attachments: list<array{id: int, url: string, download_url: string, width: ?int, height: ?int, name: string}>, reactions: list<array{emoji: string, count: int, mine: bool, names: list<string>}>, reactions_url: ?string}
     */
    public static function message(Message $message, User $viewer, Conversation $conversation): array
    {
        $time = $message->created_at ?? now();
        $sender = $message->relationLoaded('user') ? $message->user : null;

        return [
            'id' => $message->id,
            'kind' => $message->kind ?? Message::KIND_TEXT,
            'body' => (string) $message->body,
            'mine' => (int) $message->user_id === (int) $viewer->id,
            'time_iso' => $time->toIso8601String(),
            'time_human' => $time->format('g:i A'),
            'day_key' => $time->toDateString(),
            'day_label' => self::dayLabel($time),
            'sender' => $sender ? self::person($sender) : null,
            'attachments' => $message->relationLoaded('attachments')
                ? $message->attachments->map(fn (MessageAttachment $attachment) => self::attachment($attachment))->values()->all()
                : [],
            'reactions' => $message->relationLoaded('reactions') ? self::reactions($message->reactions, $viewer) : [],
            'reactions_url' => $message->isSystem() ? null : route('messages.reactions.toggle', [$conversation, $message]),
        ];
    }

    /**
     * @return array{id: int, name: string, username: ?string, avatar: ?string, initials: string}
     */
    public static function person(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'avatar' => $user->avatarUrl(),
            'initials' => $user->initials(),
        ];
    }

    /**
     * @return array{id: int, url: string, download_url: string, width: ?int, height: ?int, name: string}
     */
    public static function attachment(MessageAttachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'url' => $attachment->url(),
            'download_url' => $attachment->downloadUrl(),
            'width' => $attachment->width,
            'height' => $attachment->height,
            'name' => $attachment->original_filename,
        ];
    }

    /**
     * Reactions grouped by emoji, in the configured quick-reaction order.
     *
     * @param  Collection<int, MessageReaction>  $reactions
     * @return list<array{emoji: string, count: int, mine: bool, names: list<string>}>
     */
    public static function reactions(Collection $reactions, User $viewer): array
    {
        $order = array_flip(config('demoverse.messaging.reactions', []));

        return $reactions
            ->groupBy('emoji')
            ->map(function (Collection $group, string $emoji) use ($viewer) {
                $mine = $group->contains(fn (MessageReaction $reaction) => (int) $reaction->user_id === (int) $viewer->id);
                $names = $group->sortBy('id')
                    ->map(fn (MessageReaction $reaction) => (int) $reaction->user_id === (int) $viewer->id ? 'You' : ($reaction->user?->name ?? 'Someone'))
                    ->take(12)
                    ->values()
                    ->all();

                return ['emoji' => $emoji, 'count' => $group->count(), 'mine' => $mine, 'names' => $names];
            })
            ->sortBy(fn (array $summary) => $order[$summary['emoji']] ?? 99)
            ->values()
            ->all();
    }

    /**
     * One inbox row (used by the inbox poll to refresh the list without reloading the page).
     *
     * @return array{id: int, type: string, title: string, preview: string, unread: int, time_iso: ?string, time_short: ?string}
     */
    public static function conversationRow(Conversation $conversation, User $viewer): array
    {
        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $conversation->titleFor($viewer),
            'preview' => self::preview($conversation->latestMessage, $viewer, $conversation),
            'unread' => (int) ($conversation->unread_count ?? 0),
            'time_iso' => $conversation->last_message_at?->toIso8601String(),
            'time_short' => $conversation->last_message_at?->diffForHumans(short: true),
        ];
    }

    /**
     * Last-message preview for the conversation list.
     */
    public static function preview(?Message $latest, User $viewer, Conversation $conversation): string
    {
        if ($latest === null) {
            return $conversation->isGroup() ? 'No messages yet' : 'No messages yet — say hello';
        }

        $text = Str::of((string) $latest->body)->squish()->limit(70)->toString();

        if ($latest->isSystem()) {
            return $text;
        }

        if ($text === '') {
            $text = '📷 Photo';
        }

        if ((int) $latest->user_id === (int) $viewer->id) {
            return 'You: '.$text;
        }

        if ($conversation->isGroup() && $latest->relationLoaded('user') && $latest->user) {
            return Str::before($latest->user->name, ' ').': '.$text;
        }

        return $text;
    }

    /**
     * A group member as shown in the group panel, with the actions the viewer is allowed to take.
     *
     * @return array{id: int, name: string, username: ?string, avatar: ?string, initials: string, role: string, is_me: bool, profile_url: ?string, remove_url: ?string, role_url: ?string}
     */
    public static function member(User $member, Conversation $conversation, User $viewer): array
    {
        $role = (string) ($member->pivot->role ?? Conversation::ROLE_MEMBER);

        return self::person($member) + [
            'role' => $role,
            'is_me' => $member->is($viewer),
            'profile_url' => $viewer->can('view', $member) ? $member->profileUrl() : null,
            'remove_url' => $viewer->can('removeMember', [$conversation, $member])
                ? route('messages.groups.members.remove', [$conversation, $member]) : null,
            'role_url' => $viewer->can('changeRole', [$conversation, $member])
                ? route('messages.groups.members.role', [$conversation, $member]) : null,
        ];
    }

    /**
     * Members sorted owner → admins → members, then by name.
     *
     * @return list<array<string, mixed>>
     */
    public static function members(Conversation $conversation, User $viewer): array
    {
        $rank = [Conversation::ROLE_OWNER => 0, Conversation::ROLE_ADMIN => 1, Conversation::ROLE_MEMBER => 2];

        return $conversation->members()
            ->with('profile')
            ->get()
            ->sortBy(fn (User $member) => [$rank[$member->pivot->role] ?? 3, Str::lower($member->name)])
            ->map(fn (User $member) => self::member($member, $conversation, $viewer))
            ->values()
            ->all();
    }

    /**
     * Fingerprint of the member list (ids + roles) so polls only resend it when it changed.
     */
    public static function membersVersion(Conversation $conversation): string
    {
        $rows = $conversation->members()->orderBy('users.id')->get(['users.id'])
            ->map(fn (User $member) => $member->id.':'.$member->pivot->role)
            ->implode(',');

        return substr(md5($rows.'|'.$conversation->name.'|'.$conversation->description.'|'.$conversation->avatar_path), 0, 12);
    }

    public static function dayLabel(Carbon $time): string
    {
        return match (true) {
            $time->isToday() => 'Today',
            $time->isYesterday() => 'Yesterday',
            $time->isCurrentYear() => $time->format('l, F j'),
            default => $time->format('F j, Y'),
        };
    }
}
