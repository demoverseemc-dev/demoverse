<?php

namespace App\Models;

use App\Enums\ThemePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'email_notifications', 'notify_followers', 'notify_collaboration', 'notify_commissions',
    'notify_messages', 'allow_messages_from_anyone', 'show_activity', 'sidebar_collapsed', 'reduce_motion', 'theme',
])]
class UserSetting extends Model
{
    /** @var array<string, bool|string> */
    protected $attributes = [
        'email_notifications' => true,
        'notify_followers' => true,
        'notify_collaboration' => true,
        'notify_commissions' => true,
        'notify_messages' => true,
        'allow_messages_from_anyone' => true,
        'show_activity' => true,
        'sidebar_collapsed' => false,
        'reduce_motion' => false,
        'theme' => 'light',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_notifications' => 'boolean',
            'notify_followers' => 'boolean',
            'notify_collaboration' => 'boolean',
            'notify_commissions' => 'boolean',
            'notify_messages' => 'boolean',
            'allow_messages_from_anyone' => 'boolean',
            'show_activity' => 'boolean',
            'theme' => ThemePreference::class,
            'sidebar_collapsed' => 'boolean',
            'reduce_motion' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
