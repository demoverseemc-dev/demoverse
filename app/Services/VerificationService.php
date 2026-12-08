<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\VerificationDecided;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only code that grants or removes verification badges (besides the `demoverse:verify` console command).
 *
 * Members apply; administrators approve, reject or revoke, and every decision is audited by the caller.
 * Premium membership never grants verification: nothing in the Premium code path calls this service.
 */
class VerificationService
{
    /**
     * @param  array{type: string, display_name: string, category: string, reason: string, links: array<int, string>, contact_email?: string|null}  $data
     */
    public function submit(User $user, array $data): VerificationRequest
    {
        return DB::transaction(function () use ($user, $data) {
            // Lock the member's row so two quick submissions cannot both create a pending request.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($user->isPlatformVerified()) {
                throw ValidationException::withMessages(['type' => 'Your account is already verified.']);
            }

            if ($user->verificationRequests()->where('status', VerificationStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['type' => 'You already have a request in review.']);
            }

            $request = new VerificationRequest;
            $request->forceFill([
                'user_id' => $user->id,
                'type' => VerificationType::from($data['type']),
                'status' => VerificationStatus::Pending,
                'display_name' => $data['display_name'],
                'category' => $data['category'],
                'reason' => $data['reason'],
                'links' => array_values($data['links']),
                'contact_email' => $data['contact_email'] ?? null,
            ])->save();

            return $request;
        });
    }

    public function cancel(VerificationRequest $request): void
    {
        $this->decide($request, VerificationStatus::Canceled, null, null);
    }

    public function approve(VerificationRequest $request, User $admin, ?string $note = null): void
    {
        DB::transaction(function () use ($request, $admin, $note) {
            $this->decide($request, VerificationStatus::Approved, $admin, $note);
            $this->grant($request->user, $request->type);
        });

        $request->user->notify(new VerificationDecided('approved', $request->type, $note));
    }

    public function reject(VerificationRequest $request, User $admin, string $note): void
    {
        $this->decide($request, VerificationStatus::Rejected, $admin, $note);

        $request->user->notify(new VerificationDecided('rejected', $request->type, $note));
    }

    /**
     * Verify an account directly (admin console/dashboard), or change its badge type.
     */
    public function grant(User $user, VerificationType $type): void
    {
        $user->forceFill([
            'verified_at' => $user->verified_at ?? now(),
            'verification_type' => $type,
        ])->save();
    }

    /**
     * Remove a verification badge.
     */
    public function revoke(User $user, ?string $note = null): void
    {
        $type = $user->verificationBadge() ?? VerificationType::Creator;

        $user->forceFill(['verified_at' => null, 'verification_type' => null])->save();
        $user->notify(new VerificationDecided('revoked', $type, $note));
    }

    private function decide(VerificationRequest $request, VerificationStatus $status, ?User $admin, ?string $note): void
    {
        $updated = VerificationRequest::query()
            ->whereKey($request->id)
            ->where('status', VerificationStatus::Pending)
            ->update([
                'status' => $status,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => $admin ? now() : null,
                'decision_note' => $note,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw ValidationException::withMessages(['request' => 'This request was already decided.']);
        }

        $request->refresh();
    }
}
