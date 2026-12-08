<?php

namespace Tests\Feature\Premium;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentTransaction;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Upload;
use App\Models\User;
use App\Notifications\PremiumEnded;
use App\Notifications\PremiumExpiring;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function subscriptions(): SubscriptionService
    {
        return app(SubscriptionService::class);
    }

    private function paidTransaction(User $user, BillingInterval $interval = BillingInterval::Monthly): PaymentTransaction
    {
        $transaction = PaymentTransaction::factory()->for($user)->create([
            'interval' => $interval,
            'amount' => $interval->amount(),
        ]);
        $this->subscriptions()->activateFromPayment($transaction);

        return $transaction->fresh();
    }

    public function test_renewing_early_adds_the_new_period_after_the_current_one(): void
    {
        Notification::fake();
        $member = User::factory()->create();

        $this->paidTransaction($member);
        $renewal = $this->paidTransaction($member, BillingInterval::Yearly);

        $member->refresh();
        $this->assertTrue($member->premium_expires_at->isSameDay(now()->addMonthNoOverflow()->addMonthsNoOverflow(12)));
        $this->assertTrue($renewal->period_starts_at->isSameDay(now()->addMonthNoOverflow()));
        $this->assertSame(BillingInterval::Yearly, $member->subscription->interval);
        $this->assertSame(1, Subscription::count());
    }

    public function test_applying_the_same_payment_twice_does_nothing_the_second_time(): void
    {
        Notification::fake();
        $transaction = $this->paidTransaction($member = User::factory()->create());
        $expires = $member->fresh()->premium_expires_at;

        $this->assertFalse($this->subscriptions()->activateFromPayment($transaction));
        $this->assertEquals($expires, $member->fresh()->premium_expires_at);
    }

    public function test_canceling_keeps_every_benefit_until_the_period_ends_and_can_be_undone(): void
    {
        $subscription = Subscription::factory()->endingIn(10)->create();
        $member = $subscription->user;

        $this->actingAs($member)
            ->postJson(route('settings.premium.cancel'))
            ->assertOk()
            ->assertJsonPath('message', 'Premium canceled. You keep every benefit until '.$subscription->expires_at->format('F j, Y').'.');

        $this->assertSame(SubscriptionStatus::Canceled, $subscription->fresh()->status);
        $this->assertNotNull($subscription->fresh()->canceled_at);
        $this->assertTrue($member->fresh()->isPremium());

        $this->actingAs($member)->postJson(route('settings.premium.resume'))->assertOk()->assertJsonPath('message', 'Premium resumed');

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertNull($subscription->fresh()->canceled_at);
    }

    public function test_free_members_have_nothing_to_cancel_or_resume(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->postJson(route('settings.premium.cancel'))->assertUnprocessable();
        $this->actingAs($member)->postJson(route('settings.premium.resume'))->assertUnprocessable();

        $this->assertSame(0, Subscription::count());
    }

    public function test_the_badge_and_limits_end_on_time_even_before_the_maintenance_job_runs(): void
    {
        $member = Subscription::factory()->endingIn(1)->create()->user;
        $this->assertTrue($member->isPremium());

        $this->travel(2)->days();

        $this->assertFalse($member->fresh()->isPremium());
    }

    public function test_expiry_downgrades_to_free_without_deleting_any_projects_or_files(): void
    {
        Notification::fake();
        $subscription = Subscription::factory()->endingIn(1)->create();
        $member = $subscription->user;
        Project::factory()->published()->count(3)->create(['user_id' => $member->id, 'pinned_at' => now()]);
        Upload::create(['user_id' => $member->id, 'kind' => 'project', 'disk' => 'public', 'path' => 'projects/keep.png', 'original_name' => 'keep.png', 'mime' => 'image/png', 'size' => 5_000]);

        $this->travel(2)->days();
        $this->artisan('demoverse:premium-maintain')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        $this->assertFalse($member->fresh()->isPremium());
        $this->assertSame(3, $member->projects()->count());
        $this->assertSame(3, $member->projects()->whereNotNull('pinned_at')->count(), 'Extra pins are kept for when Premium returns.');
        $this->assertSame(1, $member->uploads()->count());
        Notification::assertSentTo($member, PremiumEnded::class);

        // Running the job again does not notify twice.
        $this->artisan('demoverse:premium-maintain')->assertSuccessful();
        Notification::assertSentToTimes($member, PremiumEnded::class, 1);
    }

    public function test_renewing_after_expiry_restores_premium_from_today(): void
    {
        Notification::fake();
        $subscription = Subscription::factory()->endingIn(1)->create();
        $member = $subscription->user;

        $this->travel(5)->days();
        $this->subscriptions()->expireDue();
        $this->paidTransaction($member);

        $this->assertTrue($member->fresh()->isPremium());
        $this->assertTrue($member->fresh()->premium_expires_at->isSameDay(now()->addMonthNoOverflow()));
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_reminders_are_sent_seven_three_and_one_day_before_expiry_once_each(): void
    {
        Notification::fake();
        $member = Subscription::factory()->endingIn(7)->create()->user;

        $this->assertSame(1, $this->subscriptions()->sendReminders());
        $this->assertSame(0, $this->subscriptions()->sendReminders(), 'The 7-day reminder is sent only once.');

        $this->travel(4)->days();
        $this->assertSame(1, $this->subscriptions()->sendReminders());

        $this->travel(2)->days();
        $this->assertSame(1, $this->subscriptions()->sendReminders());
        $this->assertSame(0, $this->subscriptions()->sendReminders());

        Notification::assertSentToTimes($member, PremiumExpiring::class, 3);
        Notification::assertSentTo($member, PremiumExpiring::class, fn (PremiumExpiring $notice) => $notice->title() === 'Your Premium ends tomorrow');
    }

    public function test_members_far_from_expiry_get_no_reminder(): void
    {
        Notification::fake();
        Subscription::factory()->endingIn(20)->create();

        $this->assertSame(0, $this->subscriptions()->sendReminders());
        Notification::assertNothingSent();
    }

    public function test_abandoned_checkouts_are_closed_after_a_day(): void
    {
        $stale = PaymentTransaction::factory()->create(['created_at' => now()->subHours(30)]);
        $fresh = PaymentTransaction::factory()->create();

        $this->artisan('demoverse:premium-maintain')->assertSuccessful();

        $this->assertSame(PaymentStatus::Expired, $stale->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $fresh->fresh()->status);
    }

    public function test_members_cannot_give_themselves_premium_or_admin_access(): void
    {
        $member = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($member)->put(route('user-profile-information.update'), [
            'name' => 'Still Free',
            'email' => 'member@example.com',
            'is_admin' => true,
            'premium_expires_at' => now()->addYears(10)->toDateTimeString(),
        ]);

        $member->refresh();
        $this->assertSame('Still Free', $member->name);
        $this->assertFalse($member->isAdmin());
        $this->assertFalse($member->isPremium());

        $this->assertFalse((new User)->isFillable('is_admin'));
        $this->assertFalse((new User)->isFillable('premium_expires_at'));
        $this->assertTrue((new Subscription)->isGuarded('expires_at'));
        $this->assertTrue((new PaymentTransaction)->isGuarded('status'));
    }
}
