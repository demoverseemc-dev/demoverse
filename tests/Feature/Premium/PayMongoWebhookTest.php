<?php

namespace Tests\Feature\Premium;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Notifications\PremiumActivated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PayMongoWebhookTest extends TestCase
{
    use FakesPayMongo, RefreshDatabase;

    private User $member;

    private PaymentTransaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePayMongo();
        $this->member = User::factory()->create();
        $this->transaction = PaymentTransaction::factory()->for($this->member)->create();
    }

    private function paidEvent(?int $amount = null, ?string $eventId = null, string $method = 'gcash'): array
    {
        $payment = $this->payment($this->transaction, amount: $amount, method: $method, id: 'pay_fixed_1');

        return $this->event('checkout_session.payment.paid', $this->checkoutSession($this->transaction, [$payment]), id: $eventId);
    }

    public function test_a_signed_paid_event_activates_premium_and_records_the_payment(): void
    {
        Notification::fake();

        $this->deliver($this->paidEvent())->assertOk()->assertJsonPath('outcome', 'activated');

        $this->transaction->refresh();
        $this->assertSame(PaymentStatus::Paid, $this->transaction->status);
        $this->assertSame('pay_fixed_1', $this->transaction->provider_payment_id);
        $this->assertSame('gcash', $this->transaction->payment_method);
        $this->assertNotNull($this->transaction->paid_at);

        $member = $this->member->fresh();
        $this->assertTrue($member->isPremium());
        $this->assertTrue($member->premium_expires_at->isSameDay(now()->addMonthNoOverflow()));
        $this->assertSame(SubscriptionStatus::Active, $member->subscription->status);
        $this->assertSame($member->subscription->id, $this->transaction->subscription_id);
        $this->assertNotNull(PaymentWebhookEvent::sole()->processed_at);

        Notification::assertSentTo($member, PremiumActivated::class);
    }

    public function test_events_with_a_bad_or_missing_signature_are_rejected(): void
    {
        $this->deliver($this->paidEvent(), secret: 'whsk_attacker_guess')->assertUnauthorized();

        $this->call('POST', route('webhooks.paymongo'), [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($this->paidEvent()))
            ->assertUnauthorized();

        $this->assertSame(PaymentStatus::Pending, $this->transaction->fresh()->status);
        $this->assertFalse($this->member->fresh()->isPremium());
        $this->assertSame(0, PaymentWebhookEvent::count());
    }

    public function test_a_redelivered_event_is_processed_only_once(): void
    {
        $event = $this->paidEvent(eventId: 'evt_same');

        $this->deliver($event)->assertOk();
        $expiresAfterFirst = $this->member->fresh()->premium_expires_at;

        $this->travel(1)->minutes();
        $this->deliver($event)->assertOk()->assertJsonPath('message', 'Already processed.');

        $this->assertEquals($expiresAfterFirst, $this->member->fresh()->premium_expires_at);
        $this->assertSame(1, PaymentWebhookEvent::count());
    }

    public function test_different_events_for_the_same_payment_never_extend_premium_twice(): void
    {
        $this->deliver($this->paidEvent())->assertOk();
        $expires = $this->member->fresh()->premium_expires_at;

        // PayMongo also sends payment.paid for the same payment, with its own event id.
        $this->deliver($this->event('payment.paid', $this->payment($this->transaction, id: 'pay_fixed_1')))
            ->assertOk()
            ->assertJsonPath('outcome', 'already applied');

        $this->assertEquals($expires, $this->member->fresh()->premium_expires_at);
    }

    public function test_a_payment_for_the_wrong_amount_does_not_activate_premium(): void
    {
        $this->deliver($this->paidEvent(amount: 100))->assertOk()->assertJsonPath('outcome', 'amount mismatch');

        $this->assertFalse($this->member->fresh()->isPremium());
        $this->assertSame(PaymentStatus::Pending, $this->transaction->fresh()->status);
        $this->assertStringContainsString('did not match', $this->transaction->fresh()->failure_reason);
    }

    public function test_events_for_unknown_checkouts_change_nothing(): void
    {
        $stranger = PaymentTransaction::factory()->make(['provider_checkout_id' => 'cs_not_ours']);
        $event = $this->event('checkout_session.payment.paid', $this->checkoutSession($stranger, [$this->payment($stranger)]));

        $this->deliver($event)->assertOk()->assertJsonPath('outcome', 'unknown checkout session');

        $this->assertSame(0, User::query()->where('premium_expires_at', '>', now())->count());
    }

    public function test_live_mode_events_are_ignored_while_live_payments_are_disabled(): void
    {
        $event = $this->paidEvent();
        $event['data']['attributes']['livemode'] = true;

        $this->deliver($event)->assertOk()->assertJsonPath('message', 'Live events are not processed in this environment.');

        $this->assertFalse($this->member->fresh()->isPremium());
    }

    public function test_a_failed_payment_is_recorded_and_a_later_successful_payment_still_counts(): void
    {
        $this->deliver($this->event('payment.failed', $this->payment($this->transaction, status: 'failed')))
            ->assertOk()
            ->assertJsonPath('outcome', 'marked failed');

        $this->transaction->refresh();
        $this->assertSame(PaymentStatus::Failed, $this->transaction->status);
        $this->assertSame('Insufficient balance.', $this->transaction->failure_reason);
        $this->assertFalse($this->member->fresh()->isPremium());

        $this->deliver($this->paidEvent())->assertOk()->assertJsonPath('outcome', 'activated');
        $this->assertTrue($this->member->fresh()->isPremium());
    }

    public function test_a_full_refund_takes_back_the_period_it_paid_for(): void
    {
        $this->deliver($this->paidEvent())->assertOk();
        $this->assertTrue($this->member->fresh()->isPremium());

        $refunded = $this->payment($this->transaction, status: 'refunded', id: 'pay_fixed_1');
        $this->deliver($this->event('payment.refunded', $refunded))->assertOk()->assertJsonPath('outcome', 'refunded');

        $this->assertSame(PaymentStatus::Refunded, $this->transaction->fresh()->status);
        $this->assertFalse($this->member->fresh()->isPremium());
        $this->assertSame(SubscriptionStatus::Expired, $this->member->fresh()->subscription->status);
    }

    public function test_refunding_one_of_two_payments_keeps_the_other_period(): void
    {
        $this->deliver($this->paidEvent())->assertOk();
        $second = PaymentTransaction::factory()->for($this->member)->create();
        $this->deliver($this->event('checkout_session.payment.paid', $this->checkoutSession($second, [$this->payment($second, id: 'pay_second')])))->assertOk();

        $this->assertTrue($this->member->fresh()->premium_expires_at->isSameDay(now()->addMonthsNoOverflow(2)));

        $this->deliver($this->event('payment.refunded', $this->payment($second, status: 'refunded', id: 'pay_second')))->assertOk();

        $member = $this->member->fresh();
        $this->assertTrue($member->isPremium());
        $this->assertTrue($member->premium_expires_at->isSameDay(now()->addMonthNoOverflow()));
    }
}
