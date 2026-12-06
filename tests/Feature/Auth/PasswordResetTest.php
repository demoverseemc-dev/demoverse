<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('name="email"', false)
            ->assertSee('Email Reset Link')
            ->assertSee(route('login'), false);
    }

    public function test_a_reset_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'mika@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);

        $this->get(route('password.request'))->assertSee(__(Password::RESET_LINK_SENT));
    }

    public function test_requesting_a_link_requires_a_valid_email(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_reset_page_prefills_the_email_and_carries_the_token(): void
    {
        $this->get(route('password.reset', ['token' => 'reset-token-123', 'email' => 'mika@example.com']))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('name="token" value="reset-token-123"', false)
            ->assertSee('value="mika@example.com"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->post(route('password.email'), ['email' => 'mika@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => 'mika@example.com',
                'password' => 'NewSakuga2026',
                'password_confirmation' => 'NewSakuga2026',
            ]);

            $response->assertSessionHasNoErrors()->assertRedirect(route('login'));
            $this->assertTrue(Hash::check('NewSakuga2026', $user->fresh()->password));

            return true;
        });

        $this->get(route('login'))->assertSee(__(Password::PASSWORD_RESET));
    }

    public function test_reset_rejects_weak_passwords(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'mika@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_rejects_an_invalid_token(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->post(route('password.update'), [
            'token' => 'forged-token',
            'email' => 'mika@example.com',
            'password' => 'NewSakuga2026',
            'password_confirmation' => 'NewSakuga2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
