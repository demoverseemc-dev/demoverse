<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_update_account_details(): void
    {
        $this->put(route('user-profile-information.update'), ['name' => 'X', 'email' => 'x@example.com'])
            ->assertRedirect(route('login'));
        $this->put(route('user-password.update'), [])
            ->assertRedirect(route('login'));
    }

    public function test_name_can_be_updated_via_ajax_and_returns_a_toast_message(): void
    {
        Notification::fake();
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'mika@example.com']);

        $this->actingAs($user)
            ->putJson(route('user-profile-information.update'), ['name' => 'Mika Tanaka', 'email' => 'mika@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Account details updated.', 'status' => 'profile-information-updated']);

        $user->refresh();
        $this->assertSame('Mika Tanaka', $user->name);
        $this->assertTrue($user->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_changing_email_requires_verifying_the_new_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('user-profile-information.update'), ['name' => $user->name, 'email' => 'Mika.New@Example.com'])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'profile-information-updated');

        $user->refresh();
        $this->assertSame('mika.new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_must_be_unique_when_updating(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->actingAs($user)
            ->put(route('user-profile-information.update'), ['name' => $user->name, 'email' => 'taken@example.com'])
            ->assertSessionHasErrorsIn('updateProfileInformation', 'email');

        $this->actingAs($user)
            ->putJson(route('user-profile-information.update'), ['name' => '', 'email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->assertSame('mika@example.com', $user->fresh()->email);
    }

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'NewSakuga2026',
                'password_confirmation' => 'NewSakuga2026',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Password updated.']);

        $this->assertTrue(Hash::check('NewSakuga2026', $user->fresh()->password));
    }

    public function test_password_update_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'NewSakuga2026',
                'password_confirmation' => 'NewSakuga2026',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_update_enforces_strength_and_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'weak',
                'password_confirmation' => 'different',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_confirm_password_page_renders_and_confirms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee("Confirm it's you")
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('Confirm Password');

        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_confirm_password_rejects_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'nope'])
            ->assertSessionHasErrors('password');
    }
}
