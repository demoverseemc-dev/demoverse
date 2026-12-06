<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    protected function userWithTwoFactor(): User
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $user->forceFill([
            'two_factor_secret' => encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-one', 'recovery-code-two'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }

    protected function startLogin(): void
    {
        $this->post(route('login'), ['email' => 'mika@example.com', 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }

    public function test_challenge_view_renders_after_a_correct_password(): void
    {
        $this->userWithTwoFactor();
        $this->startLogin();

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Two-factor check')
            ->assertSee('name="code"', false)
            ->assertSee('name="recovery_code"', false)
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('Use a recovery code instead')
            ->assertSee('Verify &amp; Sign In', false);
    }

    public function test_challenge_view_requires_a_pending_login(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_a_valid_authenticator_code_completes_sign_in(): void
    {
        $user = $this->userWithTwoFactor();
        $this->startLogin();

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));

        $this->post(route('two-factor.login.store'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_completes_sign_in_once(): void
    {
        $user = $this->userWithTwoFactor();
        $this->startLogin();

        $this->post(route('two-factor.login.store'), ['code' => '', 'recovery_code' => 'recovery-code-one'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('recovery-code-one', $user->fresh()->recoveryCodes());
    }

    public function test_a_wrong_code_is_rejected(): void
    {
        $this->userWithTwoFactor();
        $this->startLogin();

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_wrong_recovery_code_reopens_the_recovery_field(): void
    {
        $this->userWithTwoFactor();
        $this->startLogin();

        $this->post(route('two-factor.login.store'), ['recovery_code' => 'not-a-real-code'])
            ->assertRedirect(route('two-factor.login'));

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('x-data="{ recovery: true }"', false)
            ->assertSee(__('The provided two factor recovery code was invalid.'));

        $this->assertGuest();
    }
}
