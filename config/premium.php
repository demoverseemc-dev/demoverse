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
            'animated_avatar' => false,
            'profile_customization' => false,
        ],
        'premium' => [
            'label' => 'Premium',
            'storage_bytes' => 20 * 1024 ** 3,
            'pinned_projects' => 5,
            'photos_per_project' => 30,
            'video_max_seconds' => 15 * 60,
            'video_max_bytes' => 500 * 1024 ** 2,
            'analytics' => 'advanced',
            'animated_avatar' => true,
            'profile_customization' => true,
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
        ['label' => 'Photos per project gallery', 'free' => '10', 'premium' => '30', 'available' => true],
        ['label' => 'Video length / file size', 'free' => '3 min · 100 MB', 'premium' => '15 min · 500 MB', 'available' => true],
        ['label' => 'Animated profile picture', 'free' => false, 'premium' => true, 'available' => true],
        ['label' => 'Exclusive profile themes', 'free' => false, 'premium' => true, 'available' => true],
        ['label' => 'Profile accent color & custom banner', 'free' => false, 'premium' => true, 'available' => true],
        ['label' => 'Custom portfolio layout', 'free' => false, 'premium' => true, 'available' => true],
        ['label' => 'Early access to new features', 'free' => false, 'premium' => true, 'available' => true],
    ],

    /*
    | Premium profile customization. Every accent keeps at least 4.5:1 contrast
    | against white (hex, used for buttons and links on light surfaces) and
    | against the dark surfaces (on_dark, used in dark mode and dark themes).
    | Saved choices are kept when Premium ends and applied again on renewal.
    */
    'customization' => [
        'accents' => [
            'violet' => ['label' => 'Violet', 'hex' => '#7c3aed', 'on_dark' => '#c4b5fd'],
            'indigo' => ['label' => 'Indigo', 'hex' => '#4f46e5', 'on_dark' => '#a5b4fc'],
            'blue' => ['label' => 'Blue', 'hex' => '#1d4ed8', 'on_dark' => '#93c5fd'],
            'teal' => ['label' => 'Teal', 'hex' => '#0f766e', 'on_dark' => '#5eead4'],
            'emerald' => ['label' => 'Emerald', 'hex' => '#047857', 'on_dark' => '#6ee7b7'],
            'amber' => ['label' => 'Amber', 'hex' => '#b45309', 'on_dark' => '#fcd34d'],
            'rose' => ['label' => 'Rose', 'hex' => '#be123c', 'on_dark' => '#fda4af'],
            'fuchsia' => ['label' => 'Fuchsia', 'hex' => '#a21caf', 'on_dark' => '#f0abfc'],
            'slate' => ['label' => 'Slate', 'hex' => '#334155', 'on_dark' => '#cbd5e1'],
        ],
        'themes' => [
            'studio' => ['label' => 'Studio', 'description' => 'The classic bright DemoVerse look.', 'dark' => false],
            'aurora' => ['label' => 'Aurora', 'description' => 'Soft color glow behind your profile.', 'dark' => false],
            'paper' => ['label' => 'Paper', 'description' => 'Warm, print-like cream tones.', 'dark' => false],
            'midnight' => ['label' => 'Midnight', 'description' => 'Deep navy, always dark.', 'dark' => true],
            'neon' => ['label' => 'Neon', 'description' => 'Near-black with glowing edges.', 'dark' => true],
        ],
        'layouts' => [
            'grid' => ['label' => 'Grid', 'description' => 'Even three-column tiles.'],
            'showcase' => ['label' => 'Showcase', 'description' => 'Your newest piece large, the rest below.'],
            'masonry' => ['label' => 'Masonry', 'description' => 'Staggered columns that keep each image’s shape.'],
            'compact' => ['label' => 'Compact', 'description' => 'Smaller tiles, more work on screen.'],
        ],
        'banner_presets' => [
            'brand' => ['label' => 'DemoVerse', 'css' => 'linear-gradient(135deg, #5b21b6 0%, #7c3aed 45%, #a78bfa 100%)'],
            'sunset' => ['label' => 'Sunset', 'css' => 'linear-gradient(135deg, #9d174d 0%, #ea580c 55%, #fbbf24 100%)'],
            'ocean' => ['label' => 'Ocean', 'css' => 'linear-gradient(135deg, #1e3a8a 0%, #0369a1 50%, #2dd4bf 100%)'],
            'aurora' => ['label' => 'Aurora', 'css' => 'linear-gradient(120deg, #312e81 0%, #7c3aed 40%, #14b8a6 100%)'],
            'ember' => ['label' => 'Ember', 'css' => 'linear-gradient(135deg, #450a0a 0%, #b91c1c 50%, #f97316 100%)'],
            'mono' => ['label' => 'Graphite', 'css' => 'linear-gradient(135deg, #0f172a 0%, #334155 60%, #64748b 100%)'],
        ],
    ],

    // In-app reminders are sent this many days before Premium ends (largest first).
    'reminder_days' => [7, 3, 1],

    // Checkouts that were never paid are marked expired after this many hours.
    'checkout_expires_hours' => 24,

    // Admin grants/extensions are limited to this many days at a time.
    'admin_max_grant_days' => 3650,

];
