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

    public function test_a_vps_with_local_storage_needs_no_cloud_settings(): void
    {
        $this->productionSettings();

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('public/storage link')
            ->expectsOutputToContain('Private files outside the web root')
            ->doesntExpectOutputToContain('R2_')
            ->doesntExpectOutputToContain('missing')
            ->assertSuccessful();
    }

    public function test_a_missing_public_storage_link_fails_in_production(): void
    {
        $this->productionSettings();
        config(['filesystems.links' => [base_path('does-not-exist/storage') => storage_path('app/public')]]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('run php artisan storage:link')
            ->assertFailed();
    }

    public function test_private_files_inside_the_web_root_are_refused(): void
    {
        config([
            'demoverse.messaging.attachments.disk' => 'local',
            'filesystems.disks.local.root' => public_path('private-uploads'),
            'services.paymongo.secret_key' => null,
        ]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('would be downloadable')
            ->assertFailed();
    }

    public function test_postgresql_on_the_same_server_does_not_need_ssl(): void
    {
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => 1,
            'database.connections.pgsql.sslmode' => 'prefer',
            'services.paymongo.secret_key' => null,
        ]);

        // Nothing listens on port 1, so only the connection itself fails; SSL is not demanded.
        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('not needed (local connection to 127.0.0.1)')
            ->doesntExpectOutputToContain('use DB_SSLMODE=require')
            ->assertFailed();
    }

    public function test_a_remote_postgresql_without_ssl_fails_in_production(): void
    {
        $this->productionSettings();
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.host' => 'db.invalid',
            'database.connections.pgsql.sslmode' => 'prefer',
        ]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('use DB_SSLMODE=require for the remote host db.invalid')
            ->assertFailed();
    }

    /**
     * A safe production configuration on one VPS: public artwork on the "public" disk, chat images on "local".
     */
    private function productionSettings(): void
    {
        $this->app['env'] = 'production';
        $link = sys_get_temp_dir().'/dv-storage-link-'.getmypid();
        @mkdir($link);

        config([
            'app.debug' => false,
            'app.url' => 'https://demoverse.test',
            'session.secure' => true,
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.resend.com',
            'mail.mailers.smtp.password' => 're_test_value',
            'mail.from.address' => 'no-reply@demoverse.test',
            'demoverse.uploads.disk' => 'public',
            'demoverse.messaging.attachments.disk' => 'local',
            'filesystems.links' => [$link => storage_path('app/public')],
            'services.paymongo.secret_key' => null,
            'demoverse.videos.ffmpeg.binary' => null,
        ]);
    }
}
