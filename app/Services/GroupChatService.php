<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\GroupMemberAdded;
use App\Notifications\GroupMemberRemoved;
use App\Notifications\NewMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Group conversation lifecycle: creating groups, adding/removing members, roles, leaving and ownership.
 *
 * Authorization happens in ConversationPolicy before these methods are called; this class enforces the
 * data rules (eligibility, duplicates, member limit, a group always having an owner while it has members)
 * and records a "system" message for every membership change so the history explains itself.
 */
class GroupChatService
{
    public function __construct(protected MessageAttachmentService $attachments) {}

    public function maxMembers(): int
    {
        return max(2, (int) config('demoverse.messaging.group_max_members', 32));
    }

    /**
     * Create a group owned by $owner with the given members.
     *
     * @param  array<int, int|string>  $memberIds
     */
    public function create(User $owner, string $name, ?string $description, array $memberIds, ?UploadedFile $avatar = null): Conversation
    {
        $members = $this->eligibleMembers($owner, $memberIds, 'member_ids');

        if ($members->count() + 1 > $this->maxMembers()) {
            throw ValidationException::withMessages(['member_ids' => 'Groups can have up to '.$this->maxMembers().' members, including you.']);
        }

        $avatarPath = null;

        $conversation = DB::transaction(function () use ($owner, $name, $description, $members) {
            $now = now();

            $conversation = Conversation::create([
                'type' => Conversation::TYPE_GROUP,
                'direct_key' => Conversation::groupKey(),
                'name' => $name,
                'description' => $description,
                'owner_id' => $owner->id,
                'last_message_at' => $now,
            ]);

            $conversation->participants()->attach($owner->id, [
                'role' => Conversation::ROLE_OWNER,
                'joined_at' => $now,
                'last_read_at' => $now,
            ]);

            foreach ($members as $member) {
                $conversation->participants()->attach($member->id, ['role' => Conversation::ROLE_MEMBER, 'joined_at' => $now]);
            }

            $this->systemMessage($conversation, $owner, $owner->name.' created the group');

            return $conversation;
        });

        if ($avatar !== null) {
            $avatarPath = $this->attachments->storeGroupAvatar($avatar, $conversation);
            $conversation->forceFill(['avatar_path' => $avatarPath])->save();
        }

        foreach ($members as $member) {
            $member->notify(new GroupMemberAdded($conversation, $owner));
        }

        return $conversation;
    }

    /**
     * Add members (or re-add former members, who then start a fresh history window).
     *
     * @param  array<int, int|string>  $memberIds
     * @return Collection<int, User> the users that were added
     */
    public function addMembers(Conversation $conversation, User $actor, array $memberIds): Collection
    {
        $current = $conversation->members()->pluck('users.id')->all();
        $candidates = $this->eligibleMembers($actor, $memberIds, 'member_ids');
        $alreadyIn = $candidates->filter(fn (User $user) => in_array($user->id, $current, true));

        if ($alreadyIn->isNotEmpty()) {
            throw ValidationException::withMessages(['member_ids' => $alreadyIn->first()->name.' is already in this group.']);
        }

        if (count($current) + $candidates->count() > $this->maxMembers()) {
            throw ValidationException::withMessages(['member_ids' => 'Groups can have up to '.$this->maxMembers().' members.']);
        }

        DB::transaction(function () use ($conversation, $actor, $candidates) {
            $now = now();
            $former = $conversation->participants()->whereIn('users.id', $candidates->pluck('id'))->pluck('users.id')->all();

            foreach ($candidates as $user) {
                $attributes = ['role' => Conversation::ROLE_MEMBER, 'joined_at' => $now, 'left_at' => null, 'last_read_at' => null];

                if (in_array($user->id, $former, true)) {
                    $conversation->participants()->updateExistingPivot($user->id, $attributes);
                } else {
                    $conversation->participants()->attach($user->id, $attributes);
                }
            }

            $this->systemMessage($conversation, $actor, $actor->name.' added '.$this->names($candidates));
        });

        foreach ($candidates as $user) {
            $user->notify(new GroupMemberAdded($conversation, $actor));
        }

        return $candidates;
    }

    /**
     * Remove a member. Their access ends immediately and their message notifications for the group are deleted.
     */
    public function removeMember(Conversation $conversation, User $actor, User $member): void
    {
        DB::transaction(function () use ($conversation, $actor, $member) {
            $this->endMembership($conversation, $member);
            $this->systemMessage($conversation, $actor, $actor->name.' removed '.$member->name);
        });

        $member->notify(new GroupMemberRemoved($conversation, $actor));
    }

    /**
     * Leave a group. An owner who leaves hands the group to the longest-standing admin, or else the
     * longest-standing member.
     */
    public function leave(Conversation $conversation, User $member): void
    {
        DB::transaction(function () use ($conversation, $member) {
            $wasOwner = $conversation->roleOf($member) === Conversation::ROLE_OWNER;

            $this->endMembership($conversation, $member);
            $this->systemMessage($conversation, $member, $member->name.' left the group');

            if ($wasOwner) {
                $this->ensureOwner($conversation->refresh());
            }
        });
    }

    /**
     * Promote a member to admin or demote an admin to member.
     */
    public function changeRole(Conversation $conversation, User $actor, User $member, string $role): void
    {
        abort_unless(in_array($role, [Conversation::ROLE_ADMIN, Conversation::ROLE_MEMBER], true), 422);

        if ($conversation->roleOf($member) === $role) {
            return;
        }

        DB::transaction(function () use ($conversation, $actor, $member, $role) {
            $conversation->participants()->updateExistingPivot($member->id, ['role' => $role]);
            $this->systemMessage($conversation, $actor, $role === Conversation::ROLE_ADMIN
                ? $actor->name.' made '.$member->name.' an admin'
                : $member->name.' is no longer an admin');
        });
    }

    /**
     * Make sure a group with members has exactly one active owner (e.g. after the owner left or deleted
     * their account). Returns the owner, or null when nobody is left.
     */
    public function ensureOwner(Conversation $conversation): ?User
    {
        if (! $conversation->isGroup()) {
            return null;
        }

        $members = $conversation->members()->get();
        $owner = $members->firstWhere('pivot.role', Conversation::ROLE_OWNER);

        if ($owner !== null && (int) $conversation->owner_id === (int) $owner->id) {
            return $owner;
        }

        $successor = $owner
            ?? $members->where('pivot.role', Conversation::ROLE_ADMIN)->sortBy(fn (User $user) => [(string) $user->pivot->joined_at, $user->id])->first()
            ?? $members->sortBy(fn (User $user) => [(string) $user->pivot->joined_at, $user->id])->first();

        if ($successor === null) {
            $conversation->forceFill(['owner_id' => null])->save();

            return null;
        }

        DB::transaction(function () use ($conversation, $successor, $owner) {
            $conversation->participants()->updateExistingPivot($successor->id, ['role' => Conversation::ROLE_OWNER]);
            $conversation->forceFill(['owner_id' => $successor->id])->save();

            if ($owner === null) {
                $this->systemMessage($conversation, $successor, $successor->name.' is now the group owner');
            }
        });

        return $successor;
    }

    /**
     * Resolve ids to users the actor may bring into a conversation: existing, verified, not the actor,
     * no duplicates, and willing to receive messages from the actor (same rule as starting a DM).
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, User>
     */
    public function eligibleMembers(User $actor, array $ids, string $field): Collection
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages([$field => 'Choose at least one person.']);
        }

        if ($ids->contains($actor->id)) {
            throw ValidationException::withMessages([$field => 'You are added to the group automatically.']);
        }

        $users = User::query()->with(['settings', 'profile'])->whereKey($ids)->get()->keyBy('id');

        if ($users->count() !== $ids->count()) {
            throw ValidationException::withMessages([$field => 'One of the selected people no longer exists.']);
        }

        foreach ($ids as $id) {
            $user = $users[$id];

            if (! $user->hasVerifiedEmail() || $actor->cannot('message', $user)) {
                throw ValidationException::withMessages([$field => $user->name.' can’t be added to groups by you.']);
            }
        }

        return $ids->map(fn (int $id) => $users[$id])->values();
    }

    /**
     * Post a membership notice into the group's history.
     */
    public function systemMessage(Conversation $conversation, User $actor, string $body): Message
    {
        $message = $conversation->messages()->create([
            'user_id' => $actor->id,
            'body' => $body,
            'kind' => Message::KIND_SYSTEM,
        ]);

        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    /**
     * End a membership and delete the member's notifications that would still show this group's messages.
     */
    protected function endMembership(Conversation $conversation, User $member): void
    {
        $conversation->participants()->updateExistingPivot($member->id, [
            'left_at' => now(),
            'role' => Conversation::ROLE_MEMBER,
        ]);

        $member->notifications()
            ->whereIn('type', [NewMessage::class, GroupMemberAdded::class])
            ->whereIn('data->url', [route('messages.show', $conversation, false), route('messages.show', $conversation)])
            ->delete();
    }

    /**
     * "Rin", "Rin and Ken", "Rin, Ken and Mika".
     *
     * @param  Collection<int, User>  $users
     */
    protected function names(Collection $users): string
    {
        $names = $users->pluck('name')->values();

        return $names->count() <= 1 ? (string) $names->first() : $names->slice(0, -1)->implode(', ').' and '.$names->last();
    }
}
