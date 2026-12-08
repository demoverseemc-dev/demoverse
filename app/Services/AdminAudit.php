<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Writes the append-only admin audit log. Every administrative change must call record().
 */
class AdminAudit
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $details
     */
    public function record(?User $admin, string $action, ?User $target = null, array $details = []): AdminAuditLog
    {
        $log = new AdminAuditLog;
        $log->forceFill([
            'admin_id' => $admin?->id,
            'target_user_id' => $target?->id,
            'action' => $action,
            'details' => $details ?: null,
            'ip_address' => $this->request->ip(),
            'created_at' => now(),
        ])->save();

        return $log;
    }
}
