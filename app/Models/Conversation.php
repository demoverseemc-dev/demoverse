<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A direct (1:1) or group conversation.
 *
 * Membership rules (enforced by ConversationPolicy and the controllers):
 *  - Only *active* participants (left_at = null) can open a conversation, read or send messages,
 *    react, or load its images. Leaving or being removed ends access to the whole conversation.
 *  - Group members only see messages created from their joined_at onwards; re-joining starts a
 *    fresh window. Direct conversations have no joined_at, so both people see the full history.
 */
#[Fillable(['direct_key', 'last_message_at', 'type', 'name', 'description', 'avatar_path', 'owner_id'])]
class Conversation extends Model
{
    public const TYPE_DIRECT = 'direct';

    public const TYPE_GROUP = 'group';

    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * Everyone who was ever in the conversation, including people who left.
     *
     * @return BelongsToMany<User, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot('last_read_at', 'role', 'joined_at', 'left_at')
            ->withTimestamps();
    }

    /**
     * Current participants only.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->participants()->wherePivotNull('left_at');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return HasOne<Message, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function isGroup(): bool
    {
        return $this->type === self::TYPE_GROUP;
    }

    public function isDirect(): bool
    {
        return ! $this->isGroup();
    }

    public static function directKey(User $a, User $b): string
    {
        return min($a->id, $b->id).':'.max($a->id, $b->id);
    }

    /**
     * Groups keep the (unique, required) direct_key column filled with a unique value of their own.
     */
    public static function groupKey(): string
    {
        return 'group:'.Str::uuid()->toString();
    }

    /**
     * Find or create the 1:1 conversation between two users.
     */
    public static function between(User $a, User $b): self
    {
        return DB::transaction(function () use ($a, $b) {
            $conversation = static::firstOrCreate(['direct_key' => static::directKey($a, $b)]);

            if ($conversation->wasRecentlyCreated) {
                $conversation->participants()->attach([$a->id, $b->id]);
            }

            return $conversation;
        });
    }

    /**
     * Number of conversations with messages from others that the user has not read yet.
     *
     * Only active memberships count, only messages the user is allowed to see, and group
     * membership notices (system messages) never make a conversation unread.
     */
    public static function unreadCountFor(User $user): int
    {
        return DB::table('conversation_participants as cp')
            ->join('messages as m', 'm.conversation_id', '=', 'cp.conversation_id')
            ->where('cp.user_id', $user->id)
            ->whereNull('cp.left_at')
            ->where('m.user_id', '!=', $user->id)
            ->where('m.kind', '!=', Message::KIND_SYSTEM)
            ->where(function ($query) {
                $query->whereNull('cp.joined_at')->orWhereColumn('m.created_at', '>=', 'cp.joined_at');
            })
            ->where(function ($query) {
                $query->whereNull('cp.last_read_at')->orWhereColumn('m.created_at', '>', 'cp.last_read_at');
            })
            ->distinct()
            ->count('cp.conversation_id');
    }

    /**
     * Whether the user currently belongs to the conversation.
     */
    public function hasParticipant(?User $user): bool
    {
        return $user !== null && $this->membershipOf($user) !== null;
    }

    /**
     * The user's active membership row (role, joined_at, last_read_at), or null.
     *
     * @return object{role: string, joined_at: ?string, last_read_at: ?string}|null
     */
    public function membershipOf(User $user): ?object
    {
        return DB::table('conversation_participants')
            ->where('conversation_id', $this->id)
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first(['role', 'joined_at', 'last_read_at']);
    }

    public function roleOf(User $user): ?string
    {
        return $this->membershipOf($user)?->role;
    }

    /**
     * Owners and admins manage a group's members and details.
     */
    public function isManagedBy(User $user): bool
    {
        return $this->isGroup() && in_array($this->roleOf($user), [self::ROLE_OWNER, self::ROLE_ADMIN], true);
    }

    /**
     * Messages the user is allowed to see: everything in a direct conversation, and in a group only
     * what was sent since they (last) joined.
     *
     * @return HasMany<Message, $this>
     */
    public function visibleMessagesFor(User $user): HasMany
    {
        $joinedAt = $this->membershipOf($user)?->joined_at;
        $query = $this->messages();

        if ($joinedAt !== null) {
            $query->where('messages.created_at', '>=', Carbon::parse($joinedAt));
        }

        return $query;
    }

    /**
     * The other participant in a 1:1 conversation.
     */
    public function otherParticipant(User $me): ?User
    {
        return $this->participants->firstWhere('id', '!=', $me->id);
    }

    /**
     * Title shown in the list and header: the group name, or the other person's name.
     */
    public function titleFor(User $viewer): string
    {
        if ($this->isGroup()) {
            return (string) $this->name;
        }

        return $this->otherParticipant($viewer)?->name ?? 'Deleted account';
    }

    /**
     * Authorized URL of the group's private avatar (cache-busted by its path), or null.
     */
    public function avatarUrl(): ?string
    {
        if (! $this->isGroup() || blank($this->avatar_path)) {
            return null;
        }

        return route('messages.groups.avatar', ['conversation' => $this, 'v' => substr(md5((string) $this->avatar_path), 0, 8)]);
    }

    /**
     * Two-letter fallback for groups without an avatar.
     */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1);

        return mb_strtoupper($initials !== '' ? $initials : 'G');
    }

    /**
     * @param  Builder<Conversation>  $query
     */
    public function scopeGroups(Builder $query): void
    {
        $query->where('type', self::TYPE_GROUP);
    }
}
