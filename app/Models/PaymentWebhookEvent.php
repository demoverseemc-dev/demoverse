<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Every verified webhook delivery, keyed by the provider's event id so a redelivered event is processed once.
 */
class PaymentWebhookEvent extends Model
{
    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
