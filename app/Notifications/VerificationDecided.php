<?php

namespace App\Notifications;

use App\Enums\VerificationType;

/**
 * Tells a member the outcome of their verification request (or that an admin removed their badge).
 * Like billing notices it is about the member's own account, so it cannot be switched off.
 */
class VerificationDecided extends BillingNotification
{
    /**
     * @param  'approved'|'rejected'|'revoked'  $outcome
     */
    public function __construct(public string $outcome, public VerificationType $type, public ?string $note = null) {}

    public function preference(): string
    {
        return 'verification';
    }

    public function icon(): string
    {
        return $this->outcome === 'approved' ? 'badge-check' : 'circle-x';
    }

    public function url(): string
    {
        return route('settings.edit').'#verification';
    }

    public function title(): string
    {
        return match ($this->outcome) {
            'approved' => 'You’re verified',
            'rejected' => 'Your verification request wasn’t approved',
            default => 'Your verification badge was removed',
        };
    }

    public function body(): string
    {
        $base = match ($this->outcome) {
            'approved' => "Your profile now shows the {$this->type->badgeLabel()} badge.",
            'rejected' => 'You can apply again with more details about your work.',
            default => 'An administrator removed your verification badge.',
        };

        return filled($this->note) ? $base.' Note from the team: '.$this->note : $base;
    }
}
