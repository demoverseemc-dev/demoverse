<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function verificationUrl(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_verification_notice_explains_the_next_step(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'mika@example.com']);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Check your inbox')
            ->assertSee('mika@example.com')
            ->assertSee(route('verification.send'), false)
            ->assertSee('Resend Verification Email')
            ->assertSee(route('logout'), false);
    }

    public function test_unverified_users_are_kept_out_of_verified_areas(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('settings.edit'))->assertRedirect(route('verification.notice'));
    }

    public function test_verified_users_pass_the_verified_middleware(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $this->assertFalse($response->isRedirect(route('verification.notice')));
    }

    public function test_verified_users_skip_the_notice(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('verification.notice'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_the_verification_link_verifies_the_email(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get($this->verificationUrl($user));

        $response->assertRedirect(route('dashboard').'?verified=1')
            ->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_a_tampered_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get($this->verificationUrl($user, sha1('someone-else@example.com')))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_another_users_verification_link_cannot_be_used(): void
    {
        $owner = User::factory()->unverified()->create();
        $intruder = User::factory()->unverified()->create();

        $this->actingAs($intruder)->get($this->verificationUrl($owner))->assertForbidden();

        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
        $this->assertFalse($intruder->fresh()->hasVerifiedEmail());
    }

    public function test_users_can_request_a_new_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertSee('A fresh verification link is on its way to your inbox.');
    }
}
