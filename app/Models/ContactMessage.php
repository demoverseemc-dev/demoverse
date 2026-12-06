<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'email', 'topic', 'message'])]
class ContactMessage extends Model
{
    /**
     * @var array<string, string>
     */
    public const TOPICS = [
        'general' => 'General question',
        'account' => 'Account help',
        'report' => 'Report content or a user',
        'partnership' => 'Partnerships',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
