<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckServicesTest extends TestCase
{
    public function test_test_mode_payments_and_a_writable_disk_pass(): void
    {
        Storage::fake('public');
        config([
            'demoverse.uploads.disk' => 'public',
            'services.paymongo.secret_key' => 'sk_test_example',
            'services.paymongo.webhook_secret' => 'whsk_example',
            'services.paymongo.allow_live' => false,
        ]);

        $this->artisan('demoverse:check-services', ['--write' => true])
            ->expectsOutputToContain('test key')
            ->doesntExpectOutputToContain('sk_test_example')
            ->assertSuccessful();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_live_key_without_explicit_permission_fails(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_live_example',
            'services.paymongo.webhook_secret' => 'whsk_example',
            'services.paymongo.allow_live' => false,
        ]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('refused')
            ->doesntExpectOutputToContain('sk_live_example')
            ->assertFailed();
    }

    public function test_missing_r2_settings_are_reported(): void
    {
        config(['demoverse.uploads.disk' => 'r2', 'filesystems.disks.r2.bucket' => null, 'services.paymongo.secret_key' => null]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('R2_BUCKET')
            ->assertFailed();
    }
}
