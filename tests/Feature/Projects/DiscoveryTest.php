<?php

namespace Tests\Feature\Projects;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    /**
     * Titles of the projects in the paginated "projects" view variable, in order.
     *
     * @param  array<string, mixed>  $query
     * @return array<int, string>
     */
    private function listedTitles(array $query = [], ?User $viewer = null): array
    {
        $response = ($viewer ? $this->actingAs($viewer) : $this)->get(route('projects.index', $query));

        $response->assertOk();

        /** @var LengthAwarePaginator $projects */
        $projects = $response->viewData('projects');

        return collect($projects->items())->pluck('title')->all();
    }

    public function test_guests_see_only_published_public_projects(): void
    {
        Project::factory()->published()->create(['title' => 'Public Published']);
        Project::factory()->create(['title' => 'Public Draft']);
        Project::factory()->published()->private()->create(['title' => 'Private Published']);
        Project::factory()->published()->create(['title' => 'Unlisted Published', 'visibility' => 'unlisted']);

        $this->assertSame(['Public Published'], $this->listedTitles());

        $this->get(route('projects.index'))
            ->assertSee('Public Published')
            ->assertDontSee('Public Draft')
            ->assertDontSee('Private Published')
            ->assertDontSee('Unlisted Published');
    }

    public function test_members_do_not_see_their_own_private_projects_in_discovery(): void
    {
        $owner = User::factory()->create();
        Project::factory()->published()->private()->for($owner, 'owner')->create(['title' => 'My Secret Project']);

        $this->assertSame([], $this->listedTitles([], $owner));
    }

    public function test_search_matches_title_summary_and_description(): void
    {
        Project::factory()->published()->create(['title' => 'Kitsune Tales', 'summary' => 'x', 'description' => str_repeat('a', 40)]);
        Project::factory()->published()->create(['title' => 'Other One', 'summary' => 'A kitsune adventure', 'description' => str_repeat('b', 40)]);
        Project::factory()->published()->create(['title' => 'Other Two', 'summary' => 'y', 'description' => 'A long tale about a KITSUNE and the moon.']);
        Project::factory()->published()->create(['title' => 'Unrelated', 'summary' => 'z', 'description' => str_repeat('c', 40)]);

        $titles = $this->listedTitles(['q' => 'kitsune']);

        $this->assertEqualsCanonicalizing(['Kitsune Tales', 'Other One', 'Other Two'], $titles);
    }

    public function test_search_treats_like_wildcards_literally(): void
    {

        Project::factory()->published()->create(['title' => '100% Hand Drawn']);
        Project::factory()->published()->create(['title' => '100 Frames']);

        $this->assertSame(['100% Hand Drawn'], $this->listedTitles(['q' => '100%']));
    }

    public function test_category_filter_uses_the_category_slug_and_ignores_unknown_slugs(): void
    {
        $animation = Category::factory()->create(['name' => 'Animation', 'slug' => 'animation']);
        $games = Category::factory()->create(['name' => 'Games', 'slug' => 'games']);

        Project::factory()->published()->for($animation)->create(['title' => 'Animated Short']);
        Project::factory()->published()->for($games)->create(['title' => 'Pixel Platformer']);

        $this->assertSame(['Animated Short'], $this->listedTitles(['category' => 'animation']));

        $response = $this->get(route('projects.index', ['category' => 'does-not-exist']))->assertOk();
        $this->assertCount(2, $response->viewData('projects')->items());
        $this->assertSame('', $response->viewData('filters')['category']);
        $this->assertNull($response->viewData('activeCategory'));
    }

    public function test_skills_filter_matches_projects_with_any_selected_skill(): void
    {
        $rigging = Project::factory()->published()->create(['title' => 'Needs Rigging']);
        $this->attachSkills($rigging, ['Rigging']);

        $music = Project::factory()->published()->create(['title' => 'Needs Music']);
        $this->attachSkills($music, ['Music']);

        $writing = Project::factory()->published()->create(['title' => 'Needs Writing']);
        $this->attachSkills($writing, ['Writing']);

        $this->assertEqualsCanonicalizing(
            ['Needs Rigging', 'Needs Music'],
            $this->listedTitles(['skills' => ['rigging', 'music']]),
        );
    }

    public function test_roles_filter_matches_projects_whose_creator_has_any_selected_creative_role(): void
    {
        $animator = User::factory()->create();
        $this->giveCreativeRoles($animator, ['animator', '3d_artist']);

        $illustrator = User::factory()->create();
        $this->giveCreativeRoles($illustrator, ['illustrator']);

        $developer = User::factory()->create();
        $this->giveCreativeRoles($developer, ['game_developer']);

        Project::factory()->published()->for($animator, 'owner')->create(['title' => 'By Animator']);
        Project::factory()->published()->for($illustrator, 'owner')->create(['title' => 'By Illustrator']);
        Project::factory()->published()->for($developer, 'owner')->create(['title' => 'By Developer']);

        $this->assertSame(['By Animator'], $this->listedTitles(['roles' => ['3d_artist']]));

        $this->assertEqualsCanonicalizing(
            ['By Animator', 'By Illustrator'],
            $this->listedTitles(['roles' => ['animator', 'illustrator']]),
        );
    }

    public function test_roles_filter_considers_the_creator_and_not_other_team_members(): void
    {
        $owner = User::factory()->create();
        $this->giveCreativeRoles($owner, ['ui_ux_designer']);

        $project = Project::factory()->published()->for($owner, 'owner')->create(['title' => 'Designer Project']);

        $animatorMember = User::factory()->create();
        $this->giveCreativeRoles($animatorMember, ['animator']);
        $this->addMember($project, $animatorMember);

        $this->assertSame([], $this->listedTitles(['roles' => ['animator']]));
    }

    public function test_unknown_role_slugs_are_ignored(): void
    {
        Project::factory()->published()->create(['title' => 'Anything']);

        $response = $this->get(route('projects.index', ['roles' => ['wizard']]))->assertOk();

        $this->assertSame([], $response->viewData('filters')['roles']);
        $this->assertSame(['Anything'], collect($response->viewData('projects')->items())->pluck('title')->all());
    }

    public function test_open_filter_hides_closed_and_full_projects(): void
    {
        Project::factory()->published()->create(['title' => 'Open With Room', 'max_team_size' => 3]);
        Project::factory()->published()->create(['title' => 'Closed To Requests', 'collaboration_status' => 'closed']);

        $full = Project::factory()->published()->create(['title' => 'Team Full', 'max_team_size' => 2]);
        $this->addMember($full);

        $this->assertSame(['Open With Room'], $this->listedTitles(['open' => 1]));
        $this->assertCount(3, $this->listedTitles());
    }

    public function test_sort_orders_by_newest_oldest_and_team_size(): void
    {
        $old = Project::factory()->published()->create(['title' => 'Old', 'published_at' => now()->subDays(10)]);
        Project::factory()->published()->create(['title' => 'Middle', 'published_at' => now()->subDays(5)]);
        Project::factory()->published()->create(['title' => 'New', 'published_at' => now()->subDay()]);

        $this->addMember($old);
        $this->addMember($old);

        $this->assertSame(['New', 'Middle', 'Old'], $this->listedTitles());
        $this->assertSame(['Old', 'Middle', 'New'], $this->listedTitles(['sort' => 'oldest']));
        $this->assertSame(['Old', 'New', 'Middle'], $this->listedTitles(['sort' => 'most_members']));
        $this->assertSame(['New', 'Middle', 'Old'], $this->listedTitles(['sort' => 'bogus']));
    }

    public function test_featured_row_shows_featured_discoverable_projects_without_filters(): void
    {
        Project::factory()->published()->create(['title' => 'Featured Public', 'is_featured' => true]);
        Project::factory()->create(['title' => 'Featured Draft', 'is_featured' => true]);
        Project::factory()->published()->private()->create(['title' => 'Featured Private', 'is_featured' => true]);
        Project::factory()->published()->create(['title' => 'Regular']);

        $response = $this->get(route('projects.index'))->assertOk()->assertSee('Featured Projects');

        $this->assertSame(['Featured Public'], $response->viewData('featured')->pluck('title')->all());
    }

    public function test_featured_row_is_hidden_when_filters_are_applied(): void
    {
        Project::factory()->published()->create(['title' => 'Featured Public', 'is_featured' => true]);

        $response = $this->get(route('projects.index', ['q' => 'Featured']))
            ->assertOk()
            ->assertDontSee('Featured Projects');

        $this->assertInstanceOf(Collection::class, $response->viewData('featured'));
        $this->assertTrue($response->viewData('featured')->isEmpty());
        $this->assertTrue($response->viewData('hasFilters'));
    }

    public function test_index_marks_projects_the_viewer_has_saved(): void
    {
        $viewer = User::factory()->create();
        $saved = Project::factory()->published()->create(['title' => 'Saved One']);
        Project::factory()->published()->create(['title' => 'Not Saved']);
        $viewer->savedProjects()->attach($saved->id, ['created_at' => now()]);

        $response = $this->actingAs($viewer)->get(route('projects.index'))->assertOk();

        $flags = collect($response->viewData('projects')->items())->mapWithKeys(fn (Project $project) => [$project->title => (bool) $project->is_saved]);

        $this->assertSame(['Not Saved' => false, 'Saved One' => true], $flags->sortKeys()->all());
    }
}
