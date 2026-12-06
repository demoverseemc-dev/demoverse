<?php

namespace Tests\Feature\Seed;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifyUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_grants_the_verification_badge(): void
    {
        $user = User::factory()->create(['username' => 'lumen']);

        $this->artisan('demoverse:verify', ['username' => 'lumen'])
            ->expectsOutputToContain('@lumen is now verified.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isPlatformVerified());
    }

    public function test_it_matches_usernames_case_insensitively_and_keeps_the_original_date(): void
    {
        $user = User::factory()->platformVerified()->create(['username' => 'lumen', 'verified_at' => now()->subWeek()]);
        $verifiedAt = $user->verified_at->toDateTimeString();

        $this->artisan('demoverse:verify', ['username' => 'LUMEN'])
            ->expectsOutputToContain('already verified')
            ->assertSuccessful();

        $this->assertSame($verifiedAt, $user->fresh()->verified_at->toDateTimeString());
    }

    public function test_it_revokes_the_badge(): void
    {
        $user = User::factory()->platformVerified()->create(['username' => 'lumen']);

        $this->artisan('demoverse:verify', ['username' => 'lumen', '--revoke' => true])
            ->expectsOutputToContain('Verification removed')
            ->assertSuccessful();

        $this->assertNull($user->fresh()->verified_at);
    }

    public function test_it_fails_for_an_unknown_username(): void
    {
        $this->artisan('demoverse:verify', ['username' => 'nobody_here'])
            ->expectsOutputToContain('No account')
            ->assertFailed();
    }
}
