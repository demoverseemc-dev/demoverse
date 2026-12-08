<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminAudit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('demoverse:admin {username : The username of the account} {--revoke : Remove admin access instead of granting it}')]
#[Description('Grant (or revoke) access to the admin area')]
class GrantAdminAccess extends Command
{
    /**
     * Execute the console command. This is the only way to set users.is_admin.
     */
    public function handle(AdminAudit $audit): int
    {
        $username = Str::lower(trim((string) $this->argument('username')));
        $user = User::query()->whereRaw('lower(username) = ?', [$username])->first();

        if ($user === null) {
            $this->error("No account with the username \"{$username}\" was found.");

            return self::FAILURE;
        }

        $grant = ! $this->option('revoke');

        if ($user->isAdmin() === $grant) {
            $this->info($grant ? "@{$user->username} is already an admin." : "@{$user->username} is not an admin.");

            return self::SUCCESS;
        }

        $user->forceFill(['is_admin' => $grant])->save();
        $audit->record(null, $grant ? 'admin.granted' : 'admin.revoked', $user, ['via' => 'console']);

        $this->info($grant ? "@{$user->username} can now open the admin area." : "Admin access removed from @{$user->username}.");

        return self::SUCCESS;
    }
}
