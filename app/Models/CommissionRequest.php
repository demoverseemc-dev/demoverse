<?php

namespace App\Models;

use App\Enums\CommissionRequestStatus as Status;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'commission_offering_id', 'client_id', 'artist_id', 'brief', 'budget_cents', 'deadline',
    'options', 'status', 'artist_note', 'client_rating', 'client_feedback', 'status_changed_at',
])]
class CommissionRequest extends Model
{
    /**
     * Commission add-on options a client can tick when requesting.
     *
     * @var array<string, string>
     */
    public const OPTIONS = [
        'commercial_use' => 'Commercial use license',
        'source_files' => 'Include source files',
        'progress_updates' => 'Work-in-progress updates',
        'rush' => 'Rush delivery (if available)',
    ];

    /**
     * Allowed status transitions per actor.
     *
     * @var array<string, array<string, array<int, string>>>
     */
    public const TRANSITIONS = [
        'artist' => [
            'pending' => ['accepted', 'rejected'],
            'accepted' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed', 'cancelled'],
        ],
        'client' => [
            'pending' => ['cancelled'],
            'accepted' => ['cancelled'],
        ],
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'options' => 'array',
            'deadline' => 'date',
            'budget_cents' => 'integer',
            'client_rating' => 'integer',
            'status_changed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CommissionOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(CommissionOffering::class, 'commission_offering_id');
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** @return BelongsTo<User, $this> */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    public function involves(?User $user): bool
    {
        return $user !== null && in_array($user->id, [$this->client_id, $this->artist_id], true);
    }

    /**
     * Statuses the given user may move this request to.
     *
     * @return array<int, Status>
     */
    public function allowedTransitionsFor(User $user): array
    {
        $actor = match ($user->id) {
            $this->artist_id => 'artist',
            $this->client_id => 'client',
            default => null,
        };

        if ($actor === null) {
            return [];
        }

        return array_map(
            fn (string $value) => Status::from($value),
            self::TRANSITIONS[$actor][$this->status->value] ?? [],
        );
    }

    public function canTransitionTo(User $user, Status $status): bool
    {
        return in_array($status, $this->allowedTransitionsFor($user), true);
    }

    /**
     * Requests that are still in play (pending, accepted or in progress).
     *
     * @param  Builder<CommissionRequest>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [Status::Pending, Status::Accepted, Status::InProgress]);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [Status::Completed, Status::Cancelled, Status::Rejected], true);
    }
}
