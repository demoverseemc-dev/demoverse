<?php

namespace App\Services;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\PremiumActivated;
use App\Notifications\PremiumEnded;
use App\Notifications\PremiumExpiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The only code that grants, extends, ends or revokes Premium.
 *
 * Callers: the PayMongo webhook / server-side payment check (activateFromPayment, refund), the member's
 * own settings (cancel, resume — never extend), admins (grant, revoke — audited by the caller) and the
 * scheduler (expireDue, sendReminders). users.premium_expires_at is kept in step on every change.
 */
class SubscriptionService
{
    /**
     * Apply a paid transaction exactly once: extend Premium by its interval from the later of now or the
     * current end date. Safe to call again for the same transaction (returns false the second time).
     */
    public function activateFromPayment(PaymentTransaction $transaction): bool
    {
        $activated = DB::transaction(function () use ($transaction): bool {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()->whereKey($transaction->getKey())->lockForUpdate()->firstOrFail();

            // Already applied (webhook redelivery, or webhook + return-page check racing each other).
            if ($locked->period_ends_at !== null) {
                return false;
            }

            $user = $locked->user()->firstOrFail();
            [$subscription, $startsAt, $endsAt] = $this->extend($user, $locked->interval->months(), $locked->interval);

            $subscription->forceFill(['payment_provider' => $locked->provider])->save();

            $locked->forceFill([
                'status' => PaymentStatus::Paid,
                'paid_at' => $locked->paid_at ?? now(),
                'subscription_id' => $subscription->id,
                'period_starts_at' => $startsAt,
                'period_ends_at' => $endsAt,
                'failure_reason' => null,
            ])->save();

            $transaction->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($activated) {
            $transaction->user->notify(new PremiumActivated($transaction->period_ends_at));
        }

        return $activated;
    }

    /**
     * Administrator grant or extension by a number of days (the caller writes the audit log).
     */
    public function grantDays(User $user, int $days): Subscription
    {
        return DB::transaction(function () use ($user, $days): Subscription {
            [$subscription] = $this->extend($user, null, null, $days);
            $subscription->forceFill(['payment_provider' => $subscription->payment_provider ?? 'admin'])->save();

            return $subscription;
        });
    }

    /**
     * Administrator removal of Premium, effective immediately.
     */
    public function revoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            $subscription = Subscription::query()->where('user_id', $user->id)->lockForUpdate()->first();

            $subscription?->forceFill([
                'status' => SubscriptionStatus::Revoked,
                'expires_at' => now(),
                'auto_renew' => false,
                'last_reminder_days' => null,
            ])->save();

            $user->forceFill(['premium_expires_at' => null])->save();
        });
    }

    /**
     * The member stops renewal. Premium stays until the paid period ends; nothing is refunded or removed.
     */
    public function cancel(User $user): ?Subscription
    {
        $subscription = $user->subscription;

        if ($subscription === null || $subscription->status !== SubscriptionStatus::Active || ! $subscription->isCurrent()) {
            return null;
        }

        $subscription->forceFill([
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => now(),
            'auto_renew' => false,
        ])->save();

        return $subscription;
    }

    /**
     * Undo a cancellation while the paid period is still running.
     */
    public function resume(User $user): ?Subscription
    {
        $subscription = $user->subscription;

        if ($subscription === null || $subscription->status !== SubscriptionStatus::Canceled || ! $subscription->isCurrent()) {
            return null;
        }

        $subscription->forceFill(['status' => SubscriptionStatus::Active, 'canceled_at' => null])->save();

        return $subscription;
    }

    /**
     * A paid transaction was refunded: mark it, and take back the period it bought.
     */
    public function refund(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()->whereKey($transaction->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === PaymentStatus::Refunded) {
                return;
            }

            $wasApplied = $locked->period_ends_at !== null;
            $locked->forceFill(['status' => PaymentStatus::Refunded, 'refunded_at' => now()])->save();

            if (! $wasApplied) {
                return;
            }

            $subscription = Subscription::query()->where('user_id', $locked->user_id)->lockForUpdate()->first();

            if ($subscription?->expires_at === null) {
                return;
            }

            $months = $locked->interval->months();
            $newEnd = $subscription->expires_at->copy()->subMonthsNoOverflow($months);
            $ended = $newEnd->isPast();

            $subscription->forceFill([
                'expires_at' => $ended ? now() : $newEnd,
                'status' => $ended ? SubscriptionStatus::Expired : $subscription->status,
            ])->save();

            $locked->user->forceFill(['premium_expires_at' => $ended ? null : $newEnd])->save();
        });
    }

    /**
     * Move every subscription whose period has ended to Expired and tell the member. Media, pinned
     * projects and settings are kept; Free limits apply again because isPremium() is now false.
     */
    public function expireDue(): int
    {
        $count = 0;

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::Canceled])
            ->where('expires_at', '<=', now())
            ->with('user')
            ->each(function (Subscription $subscription) use (&$count) {
                $subscription->forceFill([
                    'status' => SubscriptionStatus::Expired,
                    'auto_renew' => false,
                    'last_reminder_days' => null,
                ])->save();

                if ($subscription->user !== null) {
                    $subscription->user->forceFill(['premium_expires_at' => $subscription->expires_at])->save();
                    $subscription->user->notify(new PremiumEnded);
                }

                $count++;
            });

        return $count;
    }

    /**
     * In-app reminders 7, 3 and 1 day(s) before Premium ends (config premium.reminder_days). Each threshold
     * is sent once per period; renewing resets the counter.
     */
    public function sendReminders(): int
    {
        $thresholds = collect(config('premium.reminder_days', [7, 3, 1]))->map(fn ($days) => (int) $days)->sortDesc()->values();
        $largest = (int) $thresholds->first();
        $sent = 0;

        if ($largest <= 0) {
            return 0;
        }

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::Canceled])
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays($largest))
            ->with('user')
            ->each(function (Subscription $subscription) use ($thresholds, &$sent) {
                $daysLeft = $subscription->daysRemaining();
                // The smallest threshold that still covers the days left, e.g. 2 days left → the "3 days" notice.
                $due = $thresholds->filter(fn (int $days) => $daysLeft <= $days)->min();

                if ($due === null || ($subscription->last_reminder_days !== null && $subscription->last_reminder_days <= $due)) {
                    return;
                }

                $subscription->forceFill(['last_reminder_days' => $due])->save();
                $subscription->user?->notify(new PremiumExpiring($subscription->expires_at, $daysLeft, $subscription->status === SubscriptionStatus::Canceled));
                $sent++;
            });

        return $sent;
    }

    /**
     * Extend (or start) the member's Premium. Returns [subscription, period start, period end].
     *
     * @return array{0: Subscription, 1: Carbon, 2: Carbon}
     */
    private function extend(User $user, ?int $months, ?BillingInterval $interval, int $days = 0): array
    {
        $subscription = Subscription::query()->where('user_id', $user->id)->lockForUpdate()->first();
        $current = $subscription?->isCurrent() === true;

        $startsAt = $current ? $subscription->expires_at->copy() : now();
        $endsAt = $months !== null ? $startsAt->copy()->addMonthsNoOverflow($months) : $startsAt->copy()->addDays($days);

        $subscription ??= (new Subscription)->forceFill(['user_id' => $user->id]);

        $subscription->forceFill([
            'plan' => 'premium',
            'interval' => $interval ?? $subscription->interval,
            // Renewing keeps a cancellation's "no renewal" choice off again: paying means they want Premium.
            'status' => SubscriptionStatus::Active,
            'canceled_at' => null,
            'started_at' => $current ? $subscription->started_at : now(),
            'expires_at' => $endsAt,
            'last_reminder_days' => null,
        ])->save();

        $user->forceFill(['premium_expires_at' => $endsAt])->save();

        return [$subscription, $startsAt, $endsAt];
    }
}
