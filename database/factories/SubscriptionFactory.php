<?php

namespace Database\Factories;

use App\Enums\BillingInterval;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * An active monthly membership. Use ->forMember() to keep users.premium_expires_at in step.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'plan' => 'premium',
            'interval' => BillingInterval::Monthly,
            'status' => SubscriptionStatus::Active,
            'started_at' => now()->subDays(5),
            'expires_at' => now()->addDays(25),
            'auto_renew' => false,
            'payment_provider' => 'paymongo',
        ];
    }

    public function endingIn(int $days): static
    {
        return $this->state(fn () => ['expires_at' => now()->addDays($days)]);
    }

    public function canceled(): static
    {
        return $this->state(fn () => ['status' => SubscriptionStatus::Canceled, 'canceled_at' => now()]);
    }

    /**
     * Mirror the membership onto the user, as SubscriptionService does.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Subscription $subscription) {
            if (in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Canceled], true)) {
                $subscription->user->forceFill(['premium_expires_at' => $subscription->expires_at])->save();
            }
        });
    }
}
