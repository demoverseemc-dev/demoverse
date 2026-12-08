<?php

namespace App\Console\Commands;

use App\Enums\VerificationType;
use App\Models\User;
use App\Services\AdminAudit;
use App\Services\VerificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('demoverse:verify {username : The username of the account} {--organization : Give the gold organization badge instead of the blue creator badge} {--revoke : Remove the verification badge instead of granting it}')]
#[Description('Grant (or revoke) the staff verification badge for an account')]
class VerifyUser extends Command
{
    /**
     * Execute the console command. Besides the admin dashboard, this is the only way to set users.verified_at.
     */
    public function handle(VerificationService $verification, AdminAudit $audit): int
    {
        $username = Str::lower(trim((string) $this->argument('username')));
        $user = User::query()->whereRaw('lower(username) = ?', [$username])->first();

        if ($user === null) {
            $this->error("No account with the username \"{$username}\" was found.");

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            if ($user->isPlatformVerified()) {
                $verification->revoke($user);
                $audit->record(null, 'verification.revoked', $user, ['via' => 'console']);
            }

            $this->info("Verification removed from @{$user->username}.");

            return self::SUCCESS;
        }

        $type = $this->option('organization') ? VerificationType::Organization : VerificationType::Creator;

        if ($user->verificationBadge() === $type) {
            $this->info("@{$user->username} is already verified (since {$user->verified_at->toDateTimeString()}).");

            return self::SUCCESS;
        }

        $verification->grant($user, $type);
        $audit->record(null, 'verification.granted', $user, ['type' => $type->value, 'via' => 'console']);
        $this->info("@{$user->username} is now verified.");

        return self::SUCCESS;
    }
}
