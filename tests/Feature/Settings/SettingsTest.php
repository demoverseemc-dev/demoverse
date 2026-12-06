<?php

namespace Tests\Feature\Settings;

use App\Enums\CollaborationStatus;
use App\Enums\CommissionAvailability;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->put(route('settings.preferences'))->assertRedirect(route('login'));
        $this->put(route('settings.privacy'))->assertRedirect(route('login'));
        $this->put(route('settings.appearance'))->assertRedirect(route('login'));
        $this->delete(route('settings.account.destroy'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_are_sent_to_email_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_settings_page_renders_all_six_sections(): void
    {
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $response = $this->actingAs($user)->get(route('settings.edit'));

        $response->assertOk()->assertViewIs('settings.edit');

        foreach (['profile', 'account', 'privacy', 'notifications', 'appearance', 'security'] as $section) {
            $response->assertSee('id="'.$section.'"', false);
        }

        $response->assertSee(route('settings.preferences'), false)
            ->assertSee(route('settings.privacy'), false)
            ->assertSee(route('settings.appearance'), false)
            ->assertSee(route('settings.account.destroy'), false)
            ->assertSee(route('user-profile-information.update'), false)
            ->assertSee(route('user-password.update'), false)
            ->assertSee('mika@example.com');
    }

    public function test_notification_preferences_are_saved_and_missing_toggles_are_turned_off(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.preferences'), ['notify_messages' => '1', 'email_notifications' => '1'])
            ->assertOk()
            ->assertJson(['message' => 'Notification preferences saved']);

        $settings = $user->settings()->first();
        $this->assertTrue($settings->notify_messages);
        $this->assertTrue($settings->email_notifications);
        $this->assertFalse($settings->notify_followers);
        $this->assertFalse($settings->notify_collaboration);
        $this->assertFalse($settings->notify_commissions);
    }

    public function test_notification_preferences_form_post_redirects_back_with_a_flash_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.preferences'), ['notify_followers' => '1'])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('success', 'Notification preferences saved');

        $this->assertTrue($user->settings()->first()->notify_followers);
        $this->assertFalse($user->settings()->first()->notify_messages);
    }

    public function test_notification_preferences_reject_non_boolean_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.preferences'), ['notify_messages' => 'sometimes'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('notify_messages');

        $this->assertTrue($user->settings()->first()->notify_messages);
    }

    public function test_privacy_and_availability_settings_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.privacy'), [
                'show_activity' => '1',
                'commission_status' => 'waitlist',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Privacy settings saved']);

        $profile = $user->profile()->first();
        $settings = $user->settings()->first();
        $this->assertFalse($profile->is_public);
        $this->assertSame(CommissionAvailability::Waitlist, $profile->commission_status);
        $this->assertSame(CollaborationStatus::Closed, $profile->collaboration_status);
        $this->assertFalse($settings->allow_messages_from_anyone);
        $this->assertTrue($settings->show_activity);
    }

    public function test_privacy_settings_can_be_switched_back_on(): void
    {
        $user = User::factory()->privateProfile()->create();
        $user->settings->update(['allow_messages_from_anyone' => false]);

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.privacy'), [
                'is_public' => '1',
                'allow_messages_from_anyone' => '1',
                'open_to_collaboration' => '1',
                'commission_status' => 'open',
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('success', 'Privacy settings saved');

        $profile = $user->profile()->first();
        $this->assertTrue($profile->is_public);
        $this->assertSame(CommissionAvailability::Open, $profile->commission_status);
        $this->assertSame(CollaborationStatus::Open, $profile->collaboration_status);
        $this->assertTrue($user->settings()->first()->allow_messages_from_anyone);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidPrivacyPayloads')]
    public function test_privacy_settings_are_validated(array $payload, string $invalidField): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.privacy'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($invalidField);

        $this->assertTrue($user->profile()->first()->is_public);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPrivacyPayloads(): array
    {
        return [
            'missing commission status' => [['is_public' => '1'], 'commission_status'],
            'unknown commission status' => [['is_public' => '1', 'commission_status' => 'maybe'], 'commission_status'],
            'non boolean toggle' => [['is_public' => 'yes please', 'commission_status' => 'open'], 'is_public'],
        ];
    }

    public function test_appearance_settings_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.appearance'), ['sidebar_collapsed' => '1'])
            ->assertOk()
            ->assertJson([
                'message' => 'Appearance saved',
                'redirect' => route('settings.edit').'#appearance',
            ]);

        $settings = $user->settings()->first();
        $this->assertTrue($settings->sidebar_collapsed);
        $this->assertFalse($settings->reduce_motion);

        $this->actingAs($user)
            ->putJson(route('settings.appearance'), ['reduce_motion' => '1'])
            ->assertOk();

        $settings->refresh();
        $this->assertFalse($settings->sidebar_collapsed);
        $this->assertTrue($settings->reduce_motion);
    }

    public function test_appearance_settings_reject_non_boolean_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('settings.appearance'), ['reduce_motion' => 'fast'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reduce_motion');
    }

    public function test_account_name_can_be_changed_without_losing_email_verification(): void
    {
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'mika@example.com']);

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('user-profile-information.update'), ['name' => 'Mika Tanaka', 'email' => 'mika@example.com'])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Mika Tanaka', $user->name);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_changing_the_account_email_resets_its_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mika@example.com']);

        $this->actingAs($user)
            ->put(route('user-profile-information.update'), ['name' => $user->name, 'email' => 'mika.new@example.com'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('mika.new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_password_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-Secret-pass-42',
                'password_confirmation' => 'new-Secret-pass-42',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-Secret-pass-42', $user->fresh()->password));
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-Secret-pass-42',
                'password_confirmation' => 'new-Secret-pass-42',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
