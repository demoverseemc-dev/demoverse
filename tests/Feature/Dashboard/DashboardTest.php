<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CollaborationRequestStatus;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\CreativeRole;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_are_redirected_to_email_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_a_fresh_account_sees_zero_stats_empty_states_and_an_incomplete_checklist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('stats', ['portfolio' => 0, 'activeProjects' => 0, 'followers' => 0, 'following' => 0])
            ->assertViewHas('incomingRequestCount', 0)
            ->assertViewHas('pendingCommissionCount', 0)
            ->assertViewHas('incomingRequests', fn ($requests) => $requests->isEmpty())
            ->assertViewHas('activity', fn ($activity) => $activity->isEmpty())
            ->assertViewHas('recommendedProjects', fn ($projects) => $projects->isEmpty())
            ->assertViewHas('suggestedArtists', fn ($artists) => $artists->isEmpty())
            ->assertViewHas('checklist', fn (array $checklist) => count($checklist) === 6
                && collect($checklist)->every(fn (array $step) => $step['done'] === false))
            ->assertSee('Complete your creator profile')
            ->assertSee('0 of 6')
            ->assertSee('No pending requests')
            ->assertSee('Your feed is quiet')
            ->assertSee('No open projects to recommend yet')
            ->assertSee('No new artists to suggest');
    }

    public function test_onboarding_checklist_marks_each_completed_step(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['bio' => 'I animate tiny dragons.']);
        PortfolioItem::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('2 of 6')
            ->assertViewHas('checklist', function (array $checklist) {
                $done = collect($checklist)->pluck('done', 'label');

                return $done['Write a short bio'] === true
                    && $done['Upload your first artwork'] === true
                    && $done['Add a profile picture'] === false
                    && $done['List at least 3 skills'] === false
                    && $done['Start your first project'] === false
                    && $done['Follow an artist'] === false;
            });
    }

    public function test_onboarding_checklist_is_hidden_once_every_step_is_complete(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['bio' => 'Bio', 'avatar_path' => 'avatars/me.png']);
        $user->skills()->attach(collect(['Rigging', 'Lighting', 'Storyboarding'])
            ->map(fn (string $name) => Skill::create(['name' => $name, 'slug' => strtolower($name)])->id));
        PortfolioItem::factory()->for($user)->create();
        Project::factory()->for($user, 'owner')->create();
        $user->following()->attach(User::factory()->create()->id, ['created_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('checklist', fn (array $checklist) => collect($checklist)->every(fn (array $step) => $step['done']))
            ->assertDontSee('Complete your creator profile');
    }

    public function test_stats_count_only_the_signed_in_users_own_data(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();

        PortfolioItem::factory()->for($user)->count(2)->create();
        PortfolioItem::factory()->for($stranger)->count(3)->create();

        Project::factory()->published()->for($user, 'owner')->create();
        Project::factory()->for($user, 'owner')->create();
        Project::factory()->published()->for($stranger, 'owner')->create()
            ->members()->attach($user->id, ['role' => 'member', 'joined_at' => now()]);
        Project::factory()->published()->for($stranger, 'owner')->create();

        User::factory()->count(3)->create()->each(fn (User $follower) => $follower->following()->attach($user->id, ['created_at' => now()]));
        $user->following()->attach($stranger->id, ['created_at' => now()]);
        $stranger->following()->attach(User::factory()->create()->id, ['created_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', ['portfolio' => 2, 'activeProjects' => 2, 'followers' => 3, 'following' => 1]);
    }

    public function test_only_pending_requests_to_join_projects_the_user_owns_are_listed(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $project = Project::factory()->published()->for($owner, 'owner')->create();
        $othersProject = Project::factory()->published()->for($otherOwner, 'owner')->create();

        $applicant = User::factory()->create(['name' => 'Pending Applicant']);
        $accepted = User::factory()->create(['name' => 'Accepted Applicant']);
        $elsewhere = User::factory()->create(['name' => 'Elsewhere Applicant']);

        $pending = $project->collaborationRequests()->create(['user_id' => $applicant->id, 'message' => 'Let me help']);
        $project->collaborationRequests()->create(['user_id' => $accepted->id, 'status' => CollaborationRequestStatus::Accepted]);
        $othersProject->collaborationRequests()->create(['user_id' => $elsewhere->id]);
        $othersProject->collaborationRequests()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('incomingRequestCount', 1)
            ->assertViewHas('incomingRequests', fn ($requests) => $requests->modelKeys() === [$pending->id])
            ->assertSee('1 collaboration request waiting for a reply')
            ->assertSee('Let me help');
    }

    public function test_recommended_projects_exclude_own_member_private_draft_closed_full_and_already_requested_projects(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();

        $eligible = Project::factory()->published()->for($owner, 'owner')->create();

        Project::factory()->published()->for($user, 'owner')->create();
        Project::factory()->published()->for($owner, 'owner')->create()
            ->members()->attach($user->id, ['role' => 'member', 'joined_at' => now()]);
        Project::factory()->published()->private()->for($owner, 'owner')->create();
        Project::factory()->for($owner, 'owner')->create();
        Project::factory()->published()->for($owner, 'owner')->create(['collaboration_status' => 'closed']);
        Project::factory()->published()->for($owner, 'owner')->create(['max_team_size' => 2])
            ->members()->attach(User::factory()->create()->id, ['role' => 'member', 'joined_at' => now()]);
        Project::factory()->published()->for($owner, 'owner')->create()
            ->collaborationRequests()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recommendedProjects', fn ($projects) => $projects->modelKeys() === [$eligible->id]);
    }

    public function test_recommended_projects_prefer_categories_matching_any_of_the_users_creative_roles(): void
    {
        $user = User::factory()->create();
        $user->profile->syncCreativeRoles(CreativeRole::whereIn('slug', ['animator', '3d_artist'])->pluck('id')->all());

        $animation = Category::factory()->create(['name' => 'Animation', 'slug' => 'animation']);
        $threeD = Category::factory()->create(['name' => '3D Art', 'slug' => '3d-art']);
        $illustration = Category::factory()->create(['name' => 'Illustration', 'slug' => 'illustration']);

        $newestIllustration = Project::factory()->published()->for($illustration)->create(['published_at' => now()]);
        Project::factory()->published()->for($illustration)->create(['published_at' => now()->subHour()]);
        $threeDProject = Project::factory()->published()->for($threeD)->create(['published_at' => now()->subDays(2)]);
        $animationProject = Project::factory()->published()->for($animation)->create(['published_at' => now()->subDays(3)]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recommendedProjects', fn ($projects) => $projects->modelKeys() === [
                $threeDProject->id,
                $animationProject->id,
                $newestIllustration->id,
            ]);
    }

    public function test_suggested_artists_exclude_self_followed_private_and_unverified_accounts(): void
    {
        $user = User::factory()->create();
        $suggested = User::factory()->create(['name' => 'Suggested Artist']);
        $followed = User::factory()->create(['name' => 'Followed Artist']);
        User::factory()->privateProfile()->create(['name' => 'Private Artist']);
        User::factory()->unverified()->create(['name' => 'Unverified Artist']);
        $user->following()->attach($followed->id, ['created_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('suggestedArtists', fn ($artists) => $artists->modelKeys() === [$suggested->id])
            ->assertSee('Suggested Artist')
            ->assertDontSee('Private Artist')
            ->assertDontSee('Unverified Artist');
    }

    public function test_activity_feed_shows_only_public_activity_from_followed_discoverable_artists(): void
    {
        $user = User::factory()->create();
        $followed = User::factory()->create();
        $followedPrivate = User::factory()->privateProfile()->create();
        $stranger = User::factory()->create();
        $user->following()->attach([$followed->id, $followedPrivate->id], ['created_at' => now()]);

        $visible = $this->activityFor($followed, 'Followed Public Artwork');
        $this->activityFor($followed, 'Followed Hidden Artwork', isPublic: false);
        $this->activityFor($followedPrivate, 'Private Profile Artwork');
        $this->activityFor($stranger, 'Stranger Artwork');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activity', fn ($activity) => $activity->modelKeys() === [$visible->id])
            ->assertSee('Followed Public Artwork')
            ->assertDontSee('Followed Hidden Artwork')
            ->assertDontSee('Private Profile Artwork')
            ->assertDontSee('Stranger Artwork');
    }

    private function activityFor(User $user, string $title, bool $isPublic = true): ActivityEvent
    {
        return ActivityEvent::create([
            'user_id' => $user->id,
            'type' => 'portfolio.created',
            'data' => ['title' => $title, 'url' => $user->profileUrl()],
            'is_public' => $isPublic,
            'created_at' => now(),
        ]);
    }
}
