<?php

namespace Tests\Feature\Premium;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\AdminAuditLog;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\VerificationDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function application(array $overrides = []): array
    {
        return array_merge([
            'type' => 'creator',
            'display_name' => 'Mika Hart',
            'category' => '2D animation',
            'reason' => 'I publish hand-drawn shorts and teach animation; my channel and store link back here.',
            'links' => ['https://example.com/mika', ''],
            'confirm' => '1',
        ], $overrides);
    }

    public function test_members_request_verification_from_settings(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('settings.verification.store'), $this->application())
            ->assertOk();

        $request = VerificationRequest::sole();
        $this->assertSame($member->id, $request->user_id);
        $this->assertSame(VerificationStatus::Pending, $request->status);
        $this->assertSame(VerificationType::Creator, $request->type);
        $this->assertSame(['https://example.com/mika'], $request->links);
        $this->assertFalse($member->fresh()->isPlatformVerified());

        $this->actingAs($member)
            ->get(route('settings.edit'))
            ->assertSee('Request in review')
            ->assertSee('data-verification-status="pending"', false);
    }

    public function test_the_request_form_is_validated(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('settings.verification.store'), [
                'type' => 'celebrity',
                'display_name' => 'M',
                'category' => '',
                'reason' => 'Too short',
                'links' => ['not a link'],
                'contact_email' => 'nope',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'display_name', 'category', 'reason', 'links.0', 'contact_email', 'confirm']);

        $this->actingAs($member)
            ->postJson(route('settings.verification.store'), $this->application(['links' => ['', '']]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.links.0', 'Add at least one link to your work or official website.');

        $this->assertSame(0, VerificationRequest::count());
    }

    public function test_only_one_request_can_be_in_review_and_verified_accounts_cannot_apply(): void
    {
        $member = User::factory()->create();
        VerificationRequest::factory()->create(['user_id' => $member->id]);

        $this->actingAs($member)
            ->postJson(route('settings.verification.store'), $this->application())
            ->assertUnprocessable();

        $verified = User::factory()->platformVerified()->create();

        $this->actingAs($verified)
            ->postJson(route('settings.verification.store'), $this->application())
            ->assertUnprocessable();

        $this->assertSame(1, VerificationRequest::count());
    }

    public function test_members_can_withdraw_their_own_request_only(): void
    {
        $member = User::factory()->create();
        $request = VerificationRequest::factory()->create(['user_id' => $member->id]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('settings.verification.cancel', $request))
            ->assertNotFound();

        $this->actingAs($member)->postJson(route('settings.verification.cancel', $request))->assertOk();

        $this->assertSame(VerificationStatus::Canceled, $request->fresh()->status);
    }

    public function test_premium_never_grants_verification(): void
    {
        $member = Subscription::factory()->create()->user;

        $this->assertTrue($member->isPremium());
        $this->assertFalse($member->isPlatformVerified());
        $this->assertNull($member->verificationBadge());

        $this->get($member->profileUrl())
            ->assertOk()
            ->assertSee('dv-premium-badge', false)
            ->assertDontSee('dv-verified-badge', false);
    }

    public function test_only_admins_can_open_the_dashboard_or_decide(): void
    {
        $member = User::factory()->create();
        $request = VerificationRequest::factory()->create();
        $target = User::factory()->create();

        $this->get(route('admin.verification.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.verification.index'))->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.verification.approve', $request))->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.verification.reject', $request), ['note' => 'No'])->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.verification.grant', $target), ['type' => 'creator', 'reason' => 'Me'])->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.verification.revoke', $target), ['reason' => 'Me'])->assertForbidden();

        $this->assertSame(VerificationStatus::Pending, $request->fresh()->status);
        $this->assertFalse($target->fresh()->isPlatformVerified());
        $this->assertSame(0, AdminAuditLog::count());
    }

    public function test_admins_see_requests_waiting_for_review(): void
    {
        $request = VerificationRequest::factory()->organization()->create(['display_name' => 'Northlight Studio']);

        $this->actingAs($this->admin)
            ->get(route('admin.verification.index'))
            ->assertOk()
            ->assertSee('Northlight Studio')
            ->assertSee(route('admin.verification.approve', $request), false)
            ->assertSee(route('admin.verification.reject', $request), false);
    }

    public function test_approving_a_creator_gives_the_blue_badge_and_is_audited(): void
    {
        Notification::fake();
        $request = VerificationRequest::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.approve', $request), ['note' => 'Welcome!'])
            ->assertOk();

        $member = $request->user->fresh();
        $this->assertTrue($member->isPlatformVerified());
        $this->assertSame(VerificationType::Creator, $member->verificationBadge());

        $request->refresh();
        $this->assertSame(VerificationStatus::Approved, $request->status);
        $this->assertSame($this->admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);

        $log = AdminAuditLog::sole();
        $this->assertSame('verification.approved', $log->action);
        $this->assertSame($member->id, $log->target_user_id);
        Notification::assertSentTo($member, VerificationDecided::class);

        $this->get($member->profileUrl())
            ->assertSee('dv-verified-badge', false)
            ->assertDontSee('dv-verified-badge--organization', false)
            ->assertSee('Verified creator');
    }

    public function test_approving_an_organization_gives_the_gold_badge(): void
    {
        $request = VerificationRequest::factory()->organization()->create();

        $this->actingAs($this->admin)->postJson(route('admin.verification.approve', $request))->assertOk();

        $member = $request->user->fresh();
        $this->assertSame(VerificationType::Organization, $member->verificationBadge());

        $this->get($member->profileUrl())
            ->assertSee('dv-verified-badge--organization', false)
            ->assertSee('Verified organization');
    }

    public function test_declining_needs_a_note_and_the_member_can_apply_again(): void
    {
        Notification::fake();
        $request = VerificationRequest::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.reject', $request))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('note');

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.reject', $request), ['note' => 'Please add links to published work.'])
            ->assertOk();

        $this->assertSame(VerificationStatus::Rejected, $request->fresh()->status);
        $this->assertFalse($request->user->fresh()->isPlatformVerified());
        $this->assertSame('verification.rejected', AdminAuditLog::sole()->action);
        Notification::assertSentTo($request->user, VerificationDecided::class);

        $this->actingAs($request->user)
            ->get(route('settings.edit'))
            ->assertSee('Please add links to published work.');

        $this->actingAs($request->user)
            ->postJson(route('settings.verification.store'), $this->application())
            ->assertOk();
    }

    public function test_a_request_cannot_be_decided_twice(): void
    {
        $request = VerificationRequest::factory()->rejected()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.approve', $request))
            ->assertUnprocessable();

        $this->assertFalse($request->user->fresh()->isPlatformVerified());
    }

    public function test_admins_cannot_review_or_change_their_own_verification(): void
    {
        $request = VerificationRequest::factory()->create(['user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->postJson(route('admin.verification.approve', $request))->assertForbidden();
        $this->actingAs($this->admin)->postJson(route('admin.verification.grant', $this->admin), ['type' => 'creator', 'reason' => 'Me'])->assertForbidden();

        $this->assertFalse($this->admin->fresh()->isPlatformVerified());
        $this->assertSame(0, AdminAuditLog::count());
    }

    public function test_admins_grant_change_and_revoke_badges_directly(): void
    {
        Notification::fake();
        $member = User::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.grant', $member), ['type' => 'organization', 'reason' => 'Official studio account'])
            ->assertOk();
        $this->assertSame(VerificationType::Organization, $member->fresh()->verificationBadge());
        $verifiedAt = $member->fresh()->verified_at->toDateTimeString();

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.grant', $member), ['type' => 'creator', 'reason' => 'Solo artist after all'])
            ->assertOk();
        $this->assertSame(VerificationType::Creator, $member->fresh()->verificationBadge());
        $this->assertSame($verifiedAt, $member->fresh()->verified_at->toDateTimeString());

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.revoke', $member))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.revoke', $member), ['reason' => 'Account sold'])
            ->assertOk();

        $member->refresh();
        $this->assertNull($member->verified_at);
        $this->assertNull($member->verification_type);
        Notification::assertSentTo($member, VerificationDecided::class);
        $this->assertSame(
            ['verification.granted', 'verification.granted', 'verification.revoked'],
            AdminAuditLog::orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_revoking_verification_keeps_premium_and_both_badges_can_show_together(): void
    {
        $member = Subscription::factory()->create()->user;

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.grant', $member), ['type' => 'creator', 'reason' => 'Known creator'])
            ->assertOk();

        $this->get($member->profileUrl())
            ->assertSee('dv-verified-badge', false)
            ->assertSee('dv-premium-badge', false);

        $this->actingAs($this->admin)
            ->postJson(route('admin.verification.revoke', $member), ['reason' => 'Test'])
            ->assertOk();

        $this->assertTrue($member->fresh()->isPremium());
    }

    public function test_the_console_command_can_give_the_gold_organization_badge(): void
    {
        $member = User::factory()->create(['username' => 'northlight']);

        $this->artisan('demoverse:verify', ['username' => 'northlight', '--organization' => true])
            ->expectsOutputToContain('@northlight is now verified.')
            ->assertSuccessful();

        $this->assertSame(VerificationType::Organization, $member->fresh()->verificationBadge());
        $this->assertSame('verification.granted', AdminAuditLog::sole()->action);
    }

    public function test_existing_verified_accounts_keep_the_blue_badge(): void
    {
        $member = User::factory()->create();
        $member->forceFill(['verified_at' => now()->subYear(), 'verification_type' => null])->save();

        $this->assertSame(VerificationType::Creator, $member->fresh()->verificationBadge());
    }
}
