<?php

namespace Tests\Feature\Premium;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AdminAuditLog;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    public function test_only_admins_can_open_the_admin_area_or_change_premium(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();

        $this->get(route('admin.premium.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.premium.index'))->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.premium.grant', $target), ['days' => 30, 'reason' => 'Self-serve'])->assertForbidden();
        $this->actingAs($member)->postJson(route('admin.premium.revoke', $target), ['reason' => 'Nope'])->assertForbidden();

        $this->assertFalse($target->fresh()->isPremium());
        $this->assertSame(0, AdminAuditLog::count());
    }

    public function test_the_dashboard_shows_members_payments_and_revenue_from_real_records(): void
    {
        $subscriber = Subscription::factory()->create()->user;
        PaymentTransaction::factory()->for($subscriber)->create(['status' => PaymentStatus::Paid, 'paid_at' => now(), 'payment_reference' => 'DV-TEST-PAID']);
        PaymentTransaction::factory()->for($subscriber)->yearly()->create(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

        $this->actingAs($this->admin)
            ->get(route('admin.premium.index'))
            ->assertOk()
            ->assertSee('@'.$subscriber->username)
            ->assertViewHas('stats', fn (array $stats) => $stats['active'] === 1 && $stats['revenue_year'] === '₱1,098');

        $this->actingAs($this->admin)
            ->get(route('admin.premium.index', ['tab' => 'payments', 'q' => 'DV-TEST-PAID']))
            ->assertOk()
            ->assertSee('DV-TEST-PAID');
    }

    public function test_admins_can_grant_and_extend_premium_and_every_change_is_audited(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $member), ['days' => 30, 'reason' => 'Contest winner'])
            ->assertOk();

        $this->assertTrue($member->fresh()->isPremium());
        $this->assertTrue($member->fresh()->premium_expires_at->isSameDay(now()->addDays(30)));

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $member), ['days' => 10, 'reason' => 'Support goodwill'])
            ->assertOk();

        $this->assertTrue($member->fresh()->premium_expires_at->isSameDay(now()->addDays(40)));

        $logs = AdminAuditLog::query()->orderBy('id')->get();
        $this->assertSame(['premium.granted', 'premium.extended'], $logs->pluck('action')->all());
        $this->assertSame($this->admin->id, $logs->first()->admin_id);
        $this->assertSame($member->id, $logs->first()->target_user_id);
        $this->assertSame('Contest winner', $logs->first()->details['reason']);
    }

    public function test_admins_can_revoke_premium_immediately(): void
    {
        $subscription = Subscription::factory()->create();
        $member = $subscription->user;

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.revoke', $member), ['reason' => 'Chargeback'])
            ->assertOk();

        $this->assertFalse($member->fresh()->isPremium());
        $this->assertSame(SubscriptionStatus::Revoked, $subscription->fresh()->status);
        $this->assertSame('premium.revoked', AdminAuditLog::sole()->action);
    }

    public function test_changes_need_a_reason_and_a_sensible_number_of_days(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $member), ['days' => 30])
            ->assertJsonValidationErrors(['reason' => 'Add a short reason for the audit log.']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $member), ['days' => 0, 'reason' => 'Oops'])
            ->assertJsonValidationErrors('days');

        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $member), ['days' => 99999, 'reason' => 'Forever'])
            ->assertJsonValidationErrors('days');

        $this->assertFalse($member->fresh()->isPremium());
        $this->assertSame(0, AdminAuditLog::count());
    }

    public function test_admins_cannot_change_their_own_premium(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.premium.grant', $this->admin), ['days' => 365, 'reason' => 'Treat myself'])
            ->assertForbidden();

        $this->assertFalse($this->admin->fresh()->isPremium());
    }

    public function test_admin_access_is_granted_and_revoked_from_the_console_only(): void
    {
        $member = User::factory()->create(['username' => 'mod_jane']);

        $this->artisan('demoverse:admin', ['username' => 'MOD_JANE'])->assertSuccessful();
        $this->assertTrue($member->fresh()->isAdmin());

        $this->artisan('demoverse:admin', ['username' => 'mod_jane', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($member->fresh()->isAdmin());

        $this->artisan('demoverse:admin', ['username' => 'nobody_here'])->assertFailed();

        $this->assertSame(['admin.granted', 'admin.revoked'], AdminAuditLog::query()->orderBy('id')->pluck('action')->all());
    }
}
