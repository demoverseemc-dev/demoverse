<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_sakuga_controls(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('<sakuga-input', false)
            ->assertSee('name="email"', false)
            ->assertSee('type="email"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('<sakuga-checkbox name="remember"', false)
            ->assertSee('<sakuga-button', false)
            ->assertSee('Sign In')
            ->assertSee(route('password.request'), false)
            ->assertSee(route('register'), false)
            ->assertSee('/sakuga/input.js', false)
            ->assertSee('/sakuga/checkbox.js', false);
    }

    public function test_signed_in_users_are_redirected_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_users_can_sign_in_and_land_on_the_dashboard(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $response = $this->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_matched_case_insensitively(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->post(route('login'), [
            'email' => 'Mika@Example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_are_sent_to_the_page_they_originally_requested(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        $this->get(route('saved.index'))->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'password',
        ])->assertRedirect(route('saved.index'));
    }

    public function test_wrong_password_shows_an_error_and_keeps_the_visitor_signed_out(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_failed_login_message_is_shown_on_the_form(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        $this->from(route('login'))->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'not-the-password',
        ]);

        $this->get(route('login'))
            ->assertSee('data-error-for="email" role="alert">'.e(__('auth.failed')), false)
            ->assertSee('value="mika@example.com"', false);
    }

    public function test_unknown_email_cannot_sign_in(): void
    {
        $this->post(route('login'), [
            'email' => 'nobody@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => 'mika@example.com', 'password' => 'wrong-'.$attempt]);
        }

        $this->post(route('login'), ['email' => 'mika@example.com', 'password' => 'password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_remember_me_sets_the_recaller_cookie(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com', 'remember_token' => null]);

        $response = $this->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertCookie(Auth::guard()->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_without_remember_me_no_recaller_cookie_is_set(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        $this->post(route('login'), [
            'email' => 'mika@example.com',
            'password' => 'password',
        ])->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_users_can_log_out_and_return_home(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
