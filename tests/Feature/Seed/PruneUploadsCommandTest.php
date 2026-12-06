<?php

namespace Tests\Feature\Seed;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneUploadsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function makeUpload(User $user, string $path, int $hoursOld, bool $attached): Upload
    {
        Storage::disk('public')->put($path, 'image-bytes');

        $upload = Upload::create([
            'user_id' => $user->id,
            'kind' => 'portfolio',
            'disk' => 'public',
            'path' => $path,
            'original_name' => basename($path),
            'mime' => 'image/png',
            'size' => 11,
            'attached_at' => $attached ? now()->subHours($hoursOld) : null,
        ]);
        $upload->forceFill(['created_at' => now()->subHours($hoursOld)])->save();

        return $upload;
    }

    public function test_it_deletes_only_old_unattached_uploads_and_their_files(): void
    {
        $user = User::factory()->create();
        $stale = $this->makeUpload($user, 'portfolio/stale.png', 30, false);
        $fresh = $this->makeUpload($user, 'portfolio/fresh.png', 2, false);
        $attached = $this->makeUpload($user, 'portfolio/attached.png', 30, true);

        $this->artisan('demoverse:prune-uploads')
            ->expectsOutputToContain('Deleted 1 unattached upload(s)')
            ->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($fresh);
        $this->assertModelExists($attached);
        Storage::disk('public')->assertMissing('portfolio/stale.png');
        Storage::disk('public')->assertExists('portfolio/fresh.png');
        Storage::disk('public')->assertExists('portfolio/attached.png');
    }

    public function test_the_hours_option_changes_the_cutoff(): void
    {
        $user = User::factory()->create();
        $upload = $this->makeUpload($user, 'portfolio/recent.png', 2, false);

        $this->artisan('demoverse:prune-uploads', ['--hours' => 1])->assertSuccessful();

        $this->assertModelMissing($upload);
    }

    public function test_it_rejects_an_invalid_hours_value(): void
    {
        $this->artisan('demoverse:prune-uploads', ['--hours' => 'soon'])->assertFailed();
    }

    public function test_pruning_is_scheduled_daily(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'demoverse:prune-uploads'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
