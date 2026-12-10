<?php

namespace Tests\Feature;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CopyStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_files_are_copied_with_the_same_paths_and_the_source_is_kept(): void
    {
        Storage::fake('public');
        Storage::fake('r2');
        Storage::disk('public')->put('avatars/a.webp', 'avatar');
        Storage::disk('public')->put('projects/gallery/b.webp', 'gallery');
        Storage::disk('public')->put('.gitignore', '*');

        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'r2'])
            ->expectsOutputToContain('2 file(s) copied')
            ->assertSuccessful();

        $this->assertSame('avatar', Storage::disk('r2')->get('avatars/a.webp'));
        $this->assertSame('gallery', Storage::disk('r2')->get('projects/gallery/b.webp'));
        $this->assertFalse(Storage::disk('r2')->exists('.gitignore'));
        $this->assertTrue(Storage::disk('public')->exists('avatars/a.webp'));
    }

    public function test_private_files_skip_temporary_work_directories(): void
    {
        Storage::fake('local');
        Storage::fake('r2_private');
        Storage::disk('local')->put('messages/1/photo.webp', 'private');
        Storage::disk('local')->put('group-avatars/g.webp', 'group');
        Storage::disk('local')->put('video-chunks/partial.part', 'chunk');
        Storage::disk('local')->put('video-processing/x/in.mp4', 'work');

        $this->artisan('demoverse:copy-storage', ['from' => 'local', 'to' => 'r2_private'])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['messages/1/photo.webp', 'group-avatars/g.webp'], Storage::disk('r2_private')->allFiles());
    }

    public function test_files_already_on_the_target_are_skipped(): void
    {
        Storage::fake('public');
        Storage::fake('r2');
        Storage::disk('public')->put('covers/c.webp', 'cover');
        Storage::disk('r2')->put('covers/c.webp', 'cover');

        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'r2'])
            ->expectsOutputToContain('0 file(s) copied')
            ->expectsOutputToContain('1 already present')
            ->assertSuccessful();
    }

    public function test_a_dry_run_copies_nothing(): void
    {
        Storage::fake('public');
        Storage::fake('r2');
        Storage::disk('public')->put('avatars/a.webp', 'avatar');

        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'r2', '--dry-run' => true])
            ->expectsOutputToContain('would copy avatars/a.webp')
            ->assertSuccessful();

        $this->assertSame([], Storage::disk('r2')->allFiles());
    }

    public function test_records_are_only_repointed_when_asked(): void
    {
        Storage::fake('public');
        Storage::fake('r2');
        Storage::disk('public')->put('portfolio/p.webp', 'art');
        $upload = Upload::query()->create([
            'user_id' => User::factory()->create()->id,
            'kind' => 'portfolio',
            'disk' => 'public',
            'path' => 'portfolio/p.webp',
            'mime' => 'image/webp',
            'size' => 3,
        ]);

        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'r2'])->assertSuccessful();
        $this->assertSame('public', $upload->fresh()->disk);

        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'r2', '--update-records' => true, '--force' => true])
            ->assertSuccessful();
        $this->assertSame('r2', $upload->fresh()->disk);
        $this->assertTrue(Storage::disk('public')->exists('portfolio/p.webp'));
    }

    public function test_unknown_disks_are_refused(): void
    {
        $this->artisan('demoverse:copy-storage', ['from' => 'public', 'to' => 'nowhere'])
            ->expectsOutputToContain('Unknown disk "nowhere"')
            ->assertFailed();
    }
}
