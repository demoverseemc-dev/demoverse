<?php

namespace Database\Factories;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    /**
     * A pending monthly checkout.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'payment_reference' => 'DV-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'provider' => 'paymongo',
            'provider_checkout_id' => 'cs_'.Str::lower(Str::random(24)),
            'provider_intent_id' => 'pi_'.Str::lower(Str::random(24)),
            'plan' => 'premium',
            'interval' => BillingInterval::Monthly,
            'amount' => BillingInterval::Monthly->amount(),
            'currency' => 'PHP',
            'status' => PaymentStatus::Pending,
        ];
    }

    public function yearly(): static
    {
        return $this->state(fn () => ['interval' => BillingInterval::Yearly, 'amount' => BillingInterval::Yearly->amount()]);
    }
}
