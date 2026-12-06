<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('demoverse:verify {username : The username of the account} {--revoke : Remove the verification badge instead of granting it}')]
#[Description('Grant (or revoke) the staff verification badge for an account')]
class VerifyUser extends Command
{
    /**
     * Execute the console command. This is the only way to set users.verified_at.
     */
    public function handle(): int
    {
        $username = Str::lower(trim((string) $this->argument('username')));
        $user = User::query()->whereRaw('lower(username) = ?', [$username])->first();

        if ($user === null) {
            $this->error("No account with the username \"{$username}\" was found.");

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $user->forceFill(['verified_at' => null])->save();
            $this->info("Verification removed from @{$user->username}.");

            return self::SUCCESS;
        }

        if ($user->isPlatformVerified()) {
            $this->info("@{$user->username} is already verified (since {$user->verified_at->toDateTimeString()}).");

            return self::SUCCESS;
        }

        $user->forceFill(['verified_at' => now()])->save();
        $this->info("@{$user->username} is now verified.");

        return self::SUCCESS;
    }
}
