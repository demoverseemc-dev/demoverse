<?php

namespace Tests\Feature\Premium;

use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PremiumCheckoutTest extends TestCase
{
    use FakesPayMongo, RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePayMongo();
        $this->member = User::factory()->create();
    }

    private function fakeCheckoutCreation(): void
    {
        Http::fake([
            'api.paymongo.test/v1/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_created_123',
                    'type' => 'checkout_session',
                    'attributes' => [
                        'checkout_url' => 'https://checkout.paymongo.test/cs_created_123',
                        'payment_intent' => ['id' => 'pi_created_123'],
                        'payments' => [],
                    ],
                ],
            ]),
        ]);
    }

    public function test_starting_checkout_creates_a_pending_payment_and_a_server_side_paymongo_session(): void
    {
        $this->fakeCheckoutCreation();

        $this->actingAs($this->member)
            ->postJson(route('premium.checkout'), ['interval' => 'yearly'])
            ->assertOk()
            ->assertJsonPath('redirect', 'https://checkout.paymongo.test/cs_created_123');

        $transaction = PaymentTransaction::sole();
        $this->assertSame(PaymentStatus::Pending, $transaction->status);
        $this->assertSame(99900, $transaction->amount);
        $this->assertSame('cs_created_123', $transaction->provider_checkout_id);
        $this->assertSame('pi_created_123', $transaction->provider_intent_id);
        $this->assertFalse($this->member->fresh()->isPremium(), 'Starting a checkout must never grant Premium.');

        Http::assertSent(function (HttpRequest $request) use ($transaction) {
            return $request->url() === 'https://api.paymongo.test/v1/checkout_sessions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_fake_key:'))
                && $request['data']['attributes']['line_items'][0]['amount'] === 99900
                && $request['data']['attributes']['line_items'][0]['currency'] === 'PHP'
                && $request['data']['attributes']['payment_method_types'] === ['gcash', 'paymaya', 'card']
                && $request['data']['attributes']['reference_number'] === $transaction->payment_reference
                && str_contains($request['data']['attributes']['success_url'], $transaction->payment_reference);
        });
    }

    public function test_the_price_comes_from_config_and_cannot_be_chosen_by_the_browser(): void
    {
        $this->fakeCheckoutCreation();

        $this->actingAs($this->member)
            ->postJson(route('premium.checkout'), ['interval' => 'monthly', 'amount' => 1])
            ->assertOk();

        $this->assertSame(9900, PaymentTransaction::sole()->amount);
    }

    public function test_an_unknown_billing_period_is_rejected(): void
    {
        Http::fake();

        $this->actingAs($this->member)
            ->postJson(route('premium.checkout'), ['interval' => 'lifetime'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['interval' => 'Choose monthly or yearly billing.']);

        Http::assertNothingSent();
        $this->assertSame(0, PaymentTransaction::count());
    }

    public function test_checkout_is_unavailable_until_payments_are_configured(): void
    {
        config(['services.paymongo.secret_key' => null]);
        Http::fake();

        $this->actingAs($this->member)
            ->postJson(route('premium.checkout'), ['interval' => 'monthly'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Online payments are not set up yet. Please try again later.');

        Http::assertNothingSent();
        $this->assertSame(0, PaymentTransaction::count());
    }

    public function test_live_keys_are_refused_in_development(): void
    {
        config(['services.paymongo.secret_key' => 'sk_live_real_money']);
        Http::fake();

        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('Refusing to use a live PayMongo key');

        try {
            $this->actingAs($this->member)->postJson(route('premium.checkout'), ['interval' => 'monthly']);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_provider_errors_are_reported_and_the_attempt_is_marked_failed(): void
    {
        Http::fake(['api.paymongo.test/*' => Http::response(['errors' => [['detail' => 'gcash is not enabled']]], 400)]);

        $this->actingAs($this->member)
            ->postJson(route('premium.checkout'), ['interval' => 'monthly'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'PayMongo could not start the checkout: gcash is not enabled');

        $this->assertSame(PaymentStatus::Failed, PaymentTransaction::sole()->status);
        $this->assertFalse($this->member->fresh()->isPremium());
    }

    public function test_guests_must_sign_in_before_checkout(): void
    {
        $this->post(route('premium.checkout'), ['interval' => 'monthly'])->assertRedirect(route('login'));
    }

    public function test_returning_from_checkout_does_not_activate_premium_without_a_confirmed_payment(): void
    {
        $transaction = PaymentTransaction::factory()->for($this->member)->create();
        Http::fake(['api.paymongo.test/v1/checkout_sessions/*' => Http::response(['data' => $this->checkoutSession($transaction)])]);

        $this->actingAs($this->member)
            ->get(route('premium.checkout.return', $transaction))
            ->assertOk()
            ->assertSee('Confirming your payment');

        $this->assertSame(PaymentStatus::Pending, $transaction->fresh()->status);
        $this->assertFalse($this->member->fresh()->isPremium());
    }

    public function test_the_status_check_activates_premium_once_paymongo_confirms_the_payment(): void
    {
        $transaction = PaymentTransaction::factory()->for($this->member)->create();
        Http::fake(['api.paymongo.test/v1/checkout_sessions/*' => Http::response([
            'data' => $this->checkoutSession($transaction, [$this->payment($transaction, method: 'paymaya')]),
        ])]);

        $this->actingAs($this->member)
            ->getJson(route('premium.checkout.status', $transaction))
            ->assertOk()
            ->assertJson(['status' => 'paid', 'premium' => true, 'final' => true]);

        $transaction->refresh();
        $this->assertSame('paymaya', $transaction->payment_method);
        $this->assertTrue($this->member->fresh()->isPremium());
        $this->assertTrue($this->member->fresh()->premium_expires_at->isSameDay(now()->addMonthNoOverflow()));
    }

    public function test_members_cannot_see_or_confirm_someone_elses_checkout(): void
    {
        $transaction = PaymentTransaction::factory()->create();
        Http::fake();

        $this->actingAs($this->member)->get(route('premium.checkout.return', $transaction))->assertNotFound();
        $this->actingAs($this->member)->getJson(route('premium.checkout.status', $transaction))->assertNotFound();
        $this->actingAs($this->member)->get(route('premium.checkout.cancel', $transaction))->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_leaving_checkout_marks_it_canceled_without_granting_anything(): void
    {
        $transaction = PaymentTransaction::factory()->for($this->member)->create();

        $this->actingAs($this->member)
            ->get(route('premium.checkout.cancel', $transaction))
            ->assertRedirect(route('premium.show'))
            ->assertSessionHas('error', 'Checkout canceled — you were not charged.');

        $this->assertSame(PaymentStatus::Canceled, $transaction->fresh()->status);
        $this->assertFalse($this->member->fresh()->isPremium());
    }
}
