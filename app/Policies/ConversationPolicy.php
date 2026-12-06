<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

/**
 * Server-side rules for conversations. Hidden buttons in the UI are never relied on.
 *
 * Group roles: the owner can do everything (including promoting/demoting admins); admins can edit
 * the group and add members, and remove ordinary members; every member can leave.
 */
class ConversationPolicy
{
    /**
     * Only current participants can read a conversation (and its images and reactions).
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    /**
     * Only current, verified participants can post into a conversation.
     */
    public function send(User $user, Conversation $conversation): bool
    {
        return $user->hasVerifiedEmail() && $conversation->hasParticipant($user);
    }

    /**
     * Reacting needs the same standing as sending.
     */
    public function react(User $user, Conversation $conversation): bool
    {
        return $this->send($user, $conversation);
    }

    /**
     * Any verified account can create a group.
     */
    public function createGroup(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    /**
     * Owners and admins can rename the group, change its description and avatar.
     */
    public function update(User $user, Conversation $conversation): bool
    {
        return $user->hasVerifiedEmail() && $conversation->isManagedBy($user);
    }

    /**
     * Owners and admins can add members.
     */
    public function addMembers(User $user, Conversation $conversation): bool
    {
        return $this->update($user, $conversation);
    }

    /**
     * The owner can remove anyone else; admins can remove ordinary members only.
     */
    public function removeMember(User $user, Conversation $conversation, User $member): bool
    {
        if (! $conversation->isGroup() || $user->is($member) || ! $user->hasVerifiedEmail()) {
            return false;
        }

        $actorRole = $conversation->roleOf($user);
        $memberRole = $conversation->roleOf($member);

        if ($memberRole === null) {
            return false;
        }

        return match ($actorRole) {
            Conversation::ROLE_OWNER => true,
            Conversation::ROLE_ADMIN => $memberRole === Conversation::ROLE_MEMBER,
            default => false,
        };
    }

    /**
     * Only the owner promotes members to admin or demotes admins.
     */
    public function changeRole(User $user, Conversation $conversation, User $member): bool
    {
        return $conversation->isGroup()
            && ! $user->is($member)
            && $conversation->roleOf($user) === Conversation::ROLE_OWNER
            && in_array($conversation->roleOf($member), [Conversation::ROLE_ADMIN, Conversation::ROLE_MEMBER], true);
    }

    /**
     * Every current group member can leave (direct conversations cannot be left).
     */
    public function leave(User $user, Conversation $conversation): bool
    {
        return $conversation->isGroup() && $conversation->hasParticipant($user);
    }
}
