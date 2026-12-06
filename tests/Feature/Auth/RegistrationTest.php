<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityEvent;
use App\Models\CreativeRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mika Tanaka',
            'username' => 'mika_draws',
            'email' => 'mika@example.com',
            'password' => 'Sakuga2026',
            'password_confirmation' => 'Sakuga2026',
            'creative_roles' => [self::roleId('animator')],
            'terms' => '1',
        ], $overrides);
    }

    protected static function roleId(string $slug): int
    {
        return (int) CreativeRole::query()->where('slug', $slug)->value('id');
    }

    public function test_registration_page_renders_every_field(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('<sakuga-checkbox name="terms" value="1"', false)
            ->assertSee(route('terms'), false)
            ->assertSee(route('privacy'), false)
            ->assertSee('Sign Up')
            ->assertDontSee('<sakuga-radio name="creative_role', false);

        // Multi-select: one checkbox chip per role, none pre-selected.
        foreach (CreativeRole::all() as $role) {
            $response->assertSee('<sakuga-checkbox name="creative_roles[]" value="'.$role->id.'"  class="dv-role-chip">'.e($role->name), false);
        }
    }

    public function test_users_can_register_with_several_creative_roles(): void
    {
        Notification::fake();

        $roles = [self::roleId('animator'), self::roleId('illustrator'), self::roleId('game_developer')];

        $this->post(route('register'), $this->validPayload(['creative_roles' => $roles]))
            ->assertRedirect(route('verification.notice'));

        $profile = User::query()->where('username', 'mika_draws')->firstOrFail()->profile;

        $this->assertEqualsCanonicalizing($roles, $profile->creativeRoles->pluck('id')->all());
        $this->assertSame(['Animator', 'Game Developer', 'Illustrator'], $profile->roleNames());
        $this->assertSame(\App\Enums\CreativeRole::Animator, $profile->fresh()->creative_role);
    }

    public function test_new_users_get_an_account_profile_and_join_activity(): void
    {
        Notification::fake();

        $response = $this->post(route('register'), $this->validPayload([
            'username' => 'Mika_Draws',
            'email' => 'Mika@Example.com',
            'creative_roles' => [self::roleId('game_developer')],
        ]));

        $response->assertRedirect(route('verification.notice'));

        $user = User::query()->where('username', 'mika_draws')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('mika@example.com', $user->email);
        $this->assertSame('Mika Tanaka', $user->name);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->verified_at);
        $this->assertNotSame('Sakuga2026', $user->getAuthPassword());
        $this->assertTrue(Hash::check('Sakuga2026', $user->getAuthPassword()));
        $this->assertSame(['Game Developer'], $user->profile->roleNames());
        $this->assertTrue($user->settings->exists);

        $this->assertDatabaseHas(ActivityEvent::class, [
            'user_id' => $user->id,
            'type' => 'profile.joined',
        ]);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registered_users_cannot_reach_the_dashboard_until_verified(): void
    {
        Notification::fake();

        $this->post(route('register'), $this->validPayload());

        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('mika@example.com');
    }

    public function test_usernames_are_unique_regardless_of_case(): void
    {
        User::factory()->create(['username' => 'mika_draws']);

        $this->post(route('register'), $this->validPayload(['username' => 'MIKA_Draws']))
            ->assertSessionHasErrors(['username' => 'That username is already taken.']);

        $this->assertGuest();
        $this->assertSame(1, User::query()->count());
    }

    public function test_emails_are_unique_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'mika@example.com']);

        $this->post(route('register'), $this->validPayload(['email' => 'MIKA@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function reservedUsernames(): array
    {
        return [
            'admin' => ['admin'],
            'mixed case support' => ['Support'],
            'brand name' => ['demoverse'],
            'app section' => ['settings'],
        ];
    }

    #[DataProvider('reservedUsernames')]
    public function test_reserved_usernames_are_rejected(string $username): void
    {
        $this->post(route('register'), $this->validPayload(['username' => $username]))
            ->assertSessionHasErrors(['username' => 'That username is reserved. Please choose another.']);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'username with spaces' => [['username' => 'mika draws'], 'username'],
            'username with symbols' => [['username' => 'mika-draws!'], 'username'],
            'username too short' => [['username' => 'mk'], 'username'],
            'username too long' => [['username' => str_repeat('a', 31)], 'username'],
            'missing username' => [['username' => ''], 'username'],
            'name too short' => [['name' => 'M'], 'name'],
            'name too long' => [['name' => str_repeat('a', 61)], 'name'],
            'malformed email' => [['email' => 'not-an-email'], 'email'],
            'missing email' => [['email' => ''], 'email'],
            'short password' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password'],
            'password without numbers' => [['password' => 'OnlyLetters', 'password_confirmation' => 'OnlyLetters'], 'password'],
            'password without letters' => [['password' => '1234567890', 'password_confirmation' => '1234567890'], 'password'],
            'mismatched confirmation' => [['password_confirmation' => 'Different2026'], 'password'],
            'missing creative roles' => [['creative_roles' => null], 'creative_roles'],
            'empty creative roles' => [['creative_roles' => []], 'creative_roles'],
            'unknown creative role id' => [['creative_roles' => [99999]], 'creative_roles.0'],
            'non-numeric creative role' => [['creative_roles' => ['wizard']], 'creative_roles.0'],
            'duplicate creative roles' => [['creative_roles' => [1, 1]], 'creative_roles.0'],
            'terms not accepted' => [['terms' => null], 'terms'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_registrations_are_rejected(array $overrides, string $field): void
    {
        $payload = array_filter($this->validPayload($overrides), fn (mixed $value) => $value !== null);

        $this->from(route('register'))
            ->post(route('register'), $payload)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
    }

    public function test_failed_registration_keeps_input_but_never_the_password(): void
    {
        $animator = self::roleId('animator');
        $illustrator = self::roleId('illustrator');

        $this->from(route('register'))->post(route('register'), $this->validPayload([
            'terms' => null,
            'username' => 'Mika_Draws',
            'creative_roles' => [$animator, $illustrator],
        ]));

        $html = $this->get(route('register'))
            ->assertSee('value="Mika Tanaka"', false)
            ->assertSee('value="mika@example.com"', false)
            ->assertDontSee('Sakuga2026')
            ->assertSee('Please accept the Terms of Service and Privacy Policy to continue.')
            ->getContent();

        $checked = fn (int $id): bool => (bool) preg_match('/name="creative_roles\[\]" value="'.$id.'"\s+checked/', $html);
        $this->assertTrue($checked($animator), 'Animator should stay selected after a failed submit.');
        $this->assertTrue($checked($illustrator), 'Illustrator should stay selected after a failed submit.');
        $this->assertFalse($checked(self::roleId('3d_artist')));
    }
}
