<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewFollower;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_in_app_notifications_are_stored_immediately_and_emails_are_queued(): void
    {
        config(['queue.default' => 'database']);
        $artist = User::factory()->create();
        $artist->settings()->update(['email_notifications' => true]);
        $fan = User::factory()->create();

        $artist->refresh()->notify(new NewFollower($fan));

        $this->assertSame(1, $artist->notifications()->count());
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertStringContainsString('mail', DB::table('jobs')->value('payload'));
    }

    public function test_a_failing_mail_provider_does_not_break_the_request(): void
    {
        config([
            'queue.default' => 'database',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'mail.invalid',
            'mail.mailers.smtp.port' => 1,
        ]);
        $artist = User::factory()->create();
        $artist->settings()->update(['email_notifications' => true]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('artists.follow', $artist))
            ->assertOk();

        $this->assertSame(1, $artist->notifications()->count());
    }

    public function test_private_files_are_not_exposed_through_the_signed_storage_route(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
    }

    public function test_hsts_is_only_sent_on_https_in_production(): void
    {
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';

        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_the_scheduler_can_run_a_short_lived_queue_worker(): void
    {
        config(['demoverse.queue.work_via_scheduler' => true, 'demoverse.queue.max_seconds' => 50]);

        require base_path('routes/console.php');

        $worker = collect(app(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'queue:work'));

        $this->assertNotNull($worker);
        $this->assertStringContainsString('--stop-when-empty', $worker->command);
        $this->assertStringContainsString('--max-time=50', $worker->command);
        $this->assertSame('* * * * *', $worker->expression);
    }

    public function test_no_queue_worker_is_scheduled_by_default(): void
    {
        require base_path('routes/console.php');

        $this->assertFalse(collect(app(Schedule::class)->events())
            ->contains(fn (Event $event) => str_contains((string) $event->command, 'queue:work')));
    }

    public function test_check_services_fails_an_unsafe_production_configuration(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => true,
            'app.url' => 'http://demoverse.test',
            'session.secure' => false,
            'mail.default' => 'log',
            'mail.from.address' => 'hello@example.com',
            'services.paymongo.secret_key' => null,
        ]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('stack traces would be shown')
            ->expectsOutputToContain('must be https')
            ->expectsOutputToContain('emails are not delivered')
            ->assertFailed();
    }

    public function test_check_services_rejects_a_private_bucket_shared_with_the_public_one(): void
    {
        config([
            'demoverse.messaging.attachments.disk' => 'r2_private',
            'filesystems.disks.r2.bucket' => 'demoverse',
            'filesystems.disks.r2_private.bucket' => 'demoverse',
            'filesystems.disks.r2_private.key' => 'key',
            'filesystems.disks.r2_private.secret' => 'r2-secret-value',
            'filesystems.disks.r2_private.endpoint' => 'https://example.r2.cloudflarestorage.com',
            'services.paymongo.secret_key' => null,
        ]);

        $this->artisan('demoverse:check-services')
            ->expectsOutputToContain('private images would be publicly reachable')
            ->doesntExpectOutputToContain('r2-secret-value')
            ->assertFailed();
    }
}
