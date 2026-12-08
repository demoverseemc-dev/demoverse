<?php

namespace App\Console\Commands;

use App\Services\Payments\PremiumBillingService;
use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demoverse:premium-maintain')]
#[Description('Expire ended Premium memberships, send renewal reminders and close abandoned checkouts')]
class PremiumMaintain extends Command
{
    /**
     * Execute the console command (scheduled hourly in routes/console.php).
     */
    public function handle(SubscriptionService $subscriptions, PremiumBillingService $billing): int
    {
        $expired = $subscriptions->expireDue();
        $reminded = $subscriptions->sendReminders();
        $abandoned = $billing->expireStaleCheckouts();

        $this->info("Expired {$expired} membership(s), sent {$reminded} reminder(s), closed {$abandoned} abandoned checkout(s).");

        return self::SUCCESS;
    }
}
