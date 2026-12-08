<?php

/*
|--------------------------------------------------------------------------
| Premium plans, prices and limits
|--------------------------------------------------------------------------
|
| The single source of truth for what each plan costs and allows. Read it
| through App\Support\Entitlements (limits) and App\Support\PremiumPricing
| (prices); never hard-code a limit or price elsewhere. Amounts are in
| centavos (PHP minor units): 9900 = ₱99.00. Sizes are in bytes.
|
*/

return [

    'currency' => 'PHP',

    'prices' => [
        'monthly' => ['amount' => (int) env('PREMIUM_PRICE_MONTHLY', 9900), 'months' => 1, 'label' => 'Monthly'],
        'yearly' => ['amount' => (int) env('PREMIUM_PRICE_YEARLY', 99900), 'months' => 12, 'label' => 'Yearly'],
    ],

    'plans' => [
        'free' => [
            'label' => 'Free',
            'storage_bytes' => 1 * 1024 ** 3,
            'pinned_projects' => 1,
            'photos_per_project' => 10,
            'video_max_seconds' => 3 * 60,
            'video_max_bytes' => 100 * 1024 ** 2,
            'analytics' => 'basic',
        ],
        'premium' => [
            'label' => 'Premium',
            'storage_bytes' => 20 * 1024 ** 3,
            'pinned_projects' => 5,
            'photos_per_project' => 30,
            'video_max_seconds' => 15 * 60,
            'video_max_bytes' => 500 * 1024 ** 2,
            'analytics' => 'advanced',
        ],
    ],

    /*
    | Comparison rows for the Premium page. "available" => false marks features
    | that are announced but not live yet: they are shown as "Coming soon" and
    | never sold as if they worked.
    */
    'features' => [
        ['label' => 'Project posts', 'free' => 'Unlimited*', 'premium' => 'Unlimited*', 'available' => true],
        ['label' => 'Total storage', 'free' => '1 GB', 'premium' => '20 GB', 'available' => true],
        ['label' => 'Pinned projects', 'free' => '1', 'premium' => '5', 'available' => true],
        ['label' => 'Project analytics', 'free' => 'Totals', 'premium' => 'Daily trends, visitors & growth', 'available' => true],
        ['label' => 'Premium diamond badge', 'free' => false, 'premium' => true, 'available' => true],
        ['label' => 'Photos per project gallery', 'free' => '10', 'premium' => '30', 'available' => false],
        ['label' => 'Video length / file size', 'free' => '3 min · 100 MB', 'premium' => '15 min · 500 MB', 'available' => false],
        ['label' => 'Animated profile picture', 'free' => false, 'premium' => true, 'available' => false],
        ['label' => 'Exclusive profile themes', 'free' => false, 'premium' => true, 'available' => false],
        ['label' => 'Custom portfolio layout', 'free' => false, 'premium' => true, 'available' => false],
        ['label' => 'Early access to new features', 'free' => false, 'premium' => true, 'available' => true],
    ],

    // In-app reminders are sent this many days before Premium ends (largest first).
    'reminder_days' => [7, 3, 1],

    // Checkouts that were never paid are marked expired after this many hours.
    'checkout_expires_hours' => 24,

    // Admin grants/extensions are limited to this many days at a time.
    'admin_max_grant_days' => 3650,

];
