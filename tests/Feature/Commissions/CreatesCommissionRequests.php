<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Models\User;

/**
 * CommissionRequest has no factory; this builds one between a client and an offering's artist.
 */
trait CreatesCommissionRequests
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createCommissionRequest(
        ?CommissionOffering $offering = null,
        ?User $client = null,
        CommissionRequestStatus $status = CommissionRequestStatus::Pending,
        array $attributes = [],
    ): CommissionRequest {
        $offering ??= CommissionOffering::factory()->create();
        $client ??= User::factory()->create();

        return CommissionRequest::create([
            'commission_offering_id' => $offering->id,
            'client_id' => $client->id,
            'artist_id' => $offering->user_id,
            'brief' => 'A detailed brief describing the requested commission work.',
            'status' => $status,
            ...$attributes,
        ]);
    }
}
