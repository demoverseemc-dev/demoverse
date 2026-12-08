<?php

namespace Tests\Feature\Premium;

use App\Models\Project;
use App\Models\Subscription;
use App\Models\Upload;
use App\Models\User;
use App\Support\Entitlements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PremiumLimitsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A real 1x1 PNG (GD is not available to build one with UploadedFile::fake()->image()).
     */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function fakeImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG_1X1));
    }

    private function fillStorage(User $user, int $bytes): void
    {
        Upload::create([
            'user_id' => $user->id,
            'kind' => 'project',
            'disk' => 'public',
            'path' => 'projects/existing.png',
            'original_name' => 'existing.png',
            'mime' => 'image/png',
            'size' => $bytes,
            'attached_at' => now(),
        ]);
    }

    private function premiumMember(): User
    {
        return Subscription::factory()->create()->user;
    }

    public function test_free_members_cannot_upload_past_their_storage_and_see_the_upgrade_prompt(): void
    {
        $member = User::factory()->create();
        $this->fillStorage($member, (int) config('premium.plans.free.storage_bytes'));

        $this->actingAs($member)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'storage')
            ->assertJsonPath('plan_limit.premium', false)
            ->assertJsonPath('plan_limit.upgrade_url', route('premium.show'))
            ->assertJsonPath('errors.file.0', 'Your storage is full (1 GB of 1 GB). Remove some files, or upgrade to Premium for 20 GB.');

        $this->assertSame(1, Upload::count());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_premium_members_get_the_larger_allowance(): void
    {
        $member = $this->premiumMember();
        $this->fillStorage($member, (int) config('premium.plans.free.storage_bytes'));

        $this->actingAs($member)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertCreated();

        $this->assertSame(20 * 1024 ** 3, Entitlements::for($member)->storageLimit());
    }

    public function test_after_premium_ends_files_stay_but_new_uploads_stop_until_under_the_free_allowance(): void
    {
        $member = Subscription::factory()->endingIn(1)->create()->user;
        $this->fillStorage($member, 2 * 1024 ** 3);

        $this->travel(2)->days();
        $member->refresh();

        $entitlements = Entitlements::for($member);
        $this->assertTrue($entitlements->isOverStorage());
        $this->assertSame(0, $entitlements->storageRemaining());

        $this->actingAs($member)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'storage');

        $this->assertSame(1, $member->uploads()->count(), 'Existing files are never removed on downgrade.');
    }

    public function test_free_members_can_pin_one_published_project(): void
    {
        $member = User::factory()->create();
        [$first, $second] = Project::factory()->published()->count(2)->create(['user_id' => $member->id]);

        $this->actingAs($member)->postJson(route('projects.pin', $first))->assertOk()->assertJsonPath('pinned', true);

        $this->actingAs($member)
            ->postJson(route('projects.pin', $second))
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'pinned_projects');

        $this->assertNotNull($first->fresh()->pinned_at);
        $this->assertNull($second->fresh()->pinned_at);

        // Toggling again unpins.
        $this->actingAs($member)->postJson(route('projects.pin', $first))->assertOk()->assertJsonPath('pinned', false);
        $this->assertNull($first->fresh()->pinned_at);
    }

    public function test_premium_members_can_pin_five_projects(): void
    {
        $member = $this->premiumMember();
        $projects = Project::factory()->published()->count(6)->create(['user_id' => $member->id]);

        foreach ($projects->take(5) as $project) {
            $this->actingAs($member)->postJson(route('projects.pin', $project))->assertOk();
        }

        $this->actingAs($member)
            ->postJson(route('projects.pin', $projects->last()))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You can pin up to 5 projects. Unpin one first.');

        $this->assertSame(5, $member->projects()->whereNotNull('pinned_at')->count());
    }

    public function test_drafts_and_other_peoples_projects_cannot_be_pinned(): void
    {
        $member = User::factory()->create();
        $draft = Project::factory()->create(['user_id' => $member->id]);
        $someoneElses = Project::factory()->published()->create();

        $this->actingAs($member)->postJson(route('projects.pin', $draft))->assertUnprocessable();
        $this->actingAs($member)->postJson(route('projects.pin', $someoneElses))->assertNotFound();

        $this->assertNull($draft->fresh()->pinned_at);
        $this->assertNull($someoneElses->fresh()->pinned_at);
    }

    public function test_after_a_downgrade_only_the_free_number_of_pins_shows_but_the_rest_are_kept(): void
    {
        $member = Subscription::factory()->endingIn(1)->create()->user;
        $projects = Project::factory()->published()->count(3)->create(['user_id' => $member->id]);
        $projects->each(fn (Project $project, int $index) => $project->forceFill(['pinned_at' => now()->subMinutes(10 - $index)])->save());

        $this->assertCount(3, Project::visiblePinIdsFor($member));

        $this->travel(2)->days();
        $member->refresh();

        $this->assertSame([$projects->first()->id], Project::visiblePinIdsFor($member));
        $this->assertSame(3, $member->projects()->whereNotNull('pinned_at')->count());

        $this->get(route('artists.show', $member))->assertOk()->assertViewHas('pinnedIds', [$projects->first()->id]);
    }
}
