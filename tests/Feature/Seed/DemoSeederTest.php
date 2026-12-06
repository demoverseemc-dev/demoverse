<?php

namespace Tests\Feature\Seed;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CommissionRequestStatus;
use App\Models\ActivityEvent;
use App\Models\CollaborationRequest;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_user_has_a_profile_settings_and_is_a_verified_demo_account(): void
    {
        $this->seed(DemoSeeder::class);

        $users = User::query()->with(['profile', 'settings'])->get();

        $this->assertCount(count(DemoSeeder::USERS), $users);

        foreach ($users as $user) {
            $this->assertTrue($user->profile->exists, "@{$user->username} has no profile.");
            $this->assertTrue($user->settings->exists, "@{$user->username} has no settings.");
            $this->assertTrue($user->is_demo, "@{$user->username} is not flagged as demo.");
            $this->assertNotNull($user->email_verified_at);
            $this->assertLessThanOrEqual(280, mb_strlen((string) $user->profile->bio));
        }
    }

    public function test_exactly_one_account_is_staff_verified(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::query()->whereNotNull('verified_at')->count());
    }

    public function test_login_accounts_exist_with_the_documented_credentials(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertTrue(auth()->validate(['email' => 'artist@demoverse.test', 'password' => 'password']));
        $this->assertTrue(auth()->validate(['email' => 'client@demoverse.test', 'password' => 'password']));
        $this->assertSame('demo_artist', User::query()->where('email', 'artist@demoverse.test')->value('username'));
        $this->assertSame('demo_client', User::query()->where('email', 'client@demoverse.test')->value('username'));
    }

    public function test_artists_have_one_to_three_creative_roles_and_several_have_more_than_one(): void
    {
        $this->seed(DemoSeeder::class);

        $roleCounts = User::query()->with('profile.creativeRoles')->get()
            ->map(fn (User $user) => $user->profile->creativeRoles->count());

        $this->assertTrue($roleCounts->every(fn (int $count) => $count >= 1 && $count <= 3));
        $this->assertGreaterThanOrEqual(3, $roleCounts->filter(fn (int $count) => $count > 1)->count());

        $demoArtist = User::query()->where('username', 'demo_artist')->firstOrFail();
        $this->assertSame(['Animator', 'Game Developer', 'Illustrator'], $demoArtist->profile->roleNames());
    }

    public function test_featured_projects_are_published_public_and_owners_are_members(): void
    {
        $this->seed(DemoSeeder::class);

        $featured = Project::query()->where('is_featured', true)->discoverable()->withCount('members')->get()->keyBy('title');

        $this->assertEqualsCanonicalizing(['2D Animated Short Film', 'Indie Game Prototype', 'Character Illustration'], $featured->keys()->all());
        $this->assertSame(3, $featured['2D Animated Short Film']->members_count);
        $this->assertSame(5, $featured['2D Animated Short Film']->max_team_size);
        $this->assertSame(1, $featured['Indie Game Prototype']->members_count);
        $this->assertSame(3, $featured['Indie Game Prototype']->max_team_size);

        foreach (Project::query()->with('members')->get() as $project) {
            $owner = $project->members->firstWhere('id', $project->user_id);

            $this->assertNotNull($owner, "The owner of {$project->title} is not a member.");
            $this->assertSame('owner', $owner->pivot->role);
            $this->assertTrue((bool) $owner->pivot->can_edit);
        }
    }

    public function test_projects_cover_a_mix_of_states(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertGreaterThanOrEqual(12, Project::query()->count());
        $this->assertTrue(Project::query()->where('status', 'draft')->exists());
        $this->assertTrue(Project::query()->where('visibility', 'private')->exists());
        $this->assertTrue(Project::query()->where('visibility', 'unlisted')->exists());

        foreach ([CollaborationRequestStatus::Pending, CollaborationRequestStatus::Accepted, CollaborationRequestStatus::Rejected] as $status) {
            $this->assertTrue(CollaborationRequest::query()->where('status', $status)->exists(), "No {$status->value} collaboration request.");
        }
    }

    public function test_demo_artist_has_incoming_requests_unread_messages_and_notifications(): void
    {
        $this->seed(DemoSeeder::class);

        $artist = User::query()->where('username', 'demo_artist')->firstOrFail();

        $this->assertGreaterThan(0, CollaborationRequest::query()
            ->whereIn('project_id', $artist->projects()->pluck('id'))
            ->where('status', CollaborationRequestStatus::Pending)
            ->count());
        $this->assertGreaterThan(0, Conversation::unreadCountFor($artist));
        $this->assertGreaterThan(0, $artist->unreadNotifications()->count());
    }

    public function test_follows_commissions_and_conversations_are_consistent(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertGreaterThan(0, DB::table('follows')->count());
        $this->assertSame(0, DB::table('follows')->whereColumn('follower_id', 'following_id')->count());

        $this->assertGreaterThanOrEqual(8, CommissionOffering::query()->count());
        $completed = CommissionRequest::query()->where('status', CommissionRequestStatus::Completed)->get();
        $this->assertCount(1, $completed);
        $this->assertNotNull($completed->first()->client_rating);
        $this->assertSame(0, CommissionRequest::query()->whereColumn('client_id', 'artist_id')->count());

        $this->assertGreaterThanOrEqual(3, Conversation::query()->count());

        foreach (Conversation::query()->with('participants')->get() as $conversation) {
            $this->assertCount(2, $conversation->participants);
            $latest = Message::query()->where('conversation_id', $conversation->id)->latest('created_at')->first();
            $this->assertSame($latest->created_at->toDateTimeString(), $conversation->last_message_at?->toDateTimeString());
        }
    }

    public function test_activity_events_are_recorded_for_seeded_actions(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (['profile.joined', 'portfolio.created', 'project.published', 'project.joined', 'commission.opened', 'user.followed'] as $type) {
            $this->assertTrue(ActivityEvent::query()->where('type', $type)->exists(), "No {$type} activity.");
        }
    }

    public function test_every_referenced_image_exists_on_disk_with_matching_dimensions(): void
    {
        $this->seed(DemoSeeder::class);

        $paths = collect()
            ->merge(DB::table('profiles')->pluck('avatar_path'))
            ->merge(DB::table('profiles')->pluck('cover_path'))
            ->merge(DB::table('projects')->pluck('cover_path'))
            ->merge(DB::table('commission_offerings')->pluck('sample_image_path'))
            ->merge(DB::table('portfolio_items')->pluck('image_path'))
            ->filter()
            ->unique();

        $this->assertNotEmpty($paths);

        foreach ($paths as $path) {
            $this->assertStringStartsWith('images/', $path);
            $this->assertFileExists(public_path($path));
        }

        foreach (PortfolioItem::query()->get() as $item) {
            $this->assertSame(DemoSeeder::artworkSize($item->image_path), [$item->image_width, $item->image_height]);
        }

        $perArtist = PortfolioItem::query()->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total');
        $this->assertTrue($perArtist->every(fn (int $total) => $total >= 4 && $total <= 8));
    }

    public function test_running_the_seeder_twice_does_not_duplicate_anything(): void
    {
        $this->seed(DemoSeeder::class);

        $tables = ['users', 'profiles', 'creative_role_profile', 'projects', 'project_members', 'collaboration_requests', 'portfolio_items',
            'follows', 'saved_projects', 'commission_offerings', 'commission_requests', 'conversations', 'messages', 'activity_events', 'notifications'];
        $countRows = fn () => collect($tables)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();
        $before = $countRows();

        $this->seed(DemoSeeder::class);

        $this->assertSame($before, $countRows());
    }

    public function test_seeding_leaves_existing_real_accounts_untouched(): void
    {
        $real = User::factory()->create(['username' => 'real_person', 'name' => 'Real Person']);
        $real->profile->update(['bio' => 'My own bio.']);
        $snapshot = DB::table('users')->where('id', $real->id)->first();

        $this->seed(DemoSeeder::class);

        $this->assertEquals($snapshot, DB::table('users')->where('id', $real->id)->first());
        $this->assertSame('My own bio.', $real->profile()->value('bio'));
        $this->assertFalse($real->fresh()->is_demo);
    }

    public function test_the_database_seeder_runs_categories_and_demo_content_in_testing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, DB::table('categories')->count());
        $this->assertTrue(User::query()->where('username', 'demo_artist')->exists());
    }
}
