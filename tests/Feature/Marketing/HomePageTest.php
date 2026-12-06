<?php

namespace Tests\Feature\Marketing;

use App\Enums\ProjectVisibility;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_featured_projects_only_include_discoverable_projects(): void
    {
        Project::factory()->published()->create(['title' => 'Public Published Project']);
        Project::factory()->create(['title' => 'Secret Draft Project']);
        Project::factory()->published()->private()->create(['title' => 'Hidden Private Project']);
        Project::factory()->published()->create(['title' => 'Link Only Project', 'visibility' => ProjectVisibility::Unlisted]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Featured Projects')
            ->assertSee('Public Published Project')
            ->assertDontSee('Secret Draft Project')
            ->assertDontSee('Hidden Private Project')
            ->assertDontSee('Link Only Project');
    }

    public function test_featured_flag_wins_over_newer_projects_and_list_is_topped_up_to_three(): void
    {
        Project::factory()->published()->create(['title' => 'Older Featured Gem', 'is_featured' => true, 'published_at' => now()->subYear()]);
        Project::factory()->published()->create(['title' => 'Oldest Regular Project', 'published_at' => now()->subMonths(6)]);
        Project::factory()->published()->create(['title' => 'Recent Regular One', 'published_at' => now()->subDay()]);
        Project::factory()->published()->create(['title' => 'Recent Regular Two', 'published_at' => now()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Older Featured Gem', 'Recent Regular Two', 'Recent Regular One'])
            ->assertDontSee('Oldest Regular Project');
    }

    public function test_empty_state_is_shown_when_there_are_no_discoverable_projects(): void
    {
        Project::factory()->create(['title' => 'Draft Only']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('No projects to show yet')
            ->assertDontSee('Draft Only');
    }

    public function test_category_tiles_link_to_filtered_explore(): void
    {
        $this->seed(CategorySeeder::class);
        Project::factory()->published()->count(2)->create([
            'category_id' => Category::where('slug', 'animation')->value('id'),
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()->assertSee('Browse by Category');

        foreach (['game-development', 'animation', 'illustration', '3d-art'] as $slug) {
            $response->assertSee(route('explore', ['category' => $slug]), false);
        }

        $response->assertSee(route('explore', ['type' => 'commissions']), false)
            ->assertSee('Commissions')
            ->assertSee('2 projects');
    }

    public function test_guests_are_invited_to_join(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Create. Collaborate.')
            ->assertSee('Explore Projects')
            ->assertSee('Join the Community')
            ->assertSee('Sign Up Today')
            ->assertSee('Join the '.config('demoverse.brand').' Community')
            ->assertDontSee('Go to Dashboard');
    }

    public function test_signed_in_users_get_dashboard_and_create_project_calls_to_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Go to Dashboard')
            ->assertSee('Create a Project')
            ->assertSee(route('projects.create'), false)
            ->assertDontSee('Join the Community')
            ->assertDontSee('Sign Up Today');
    }

    public function test_saved_state_is_shown_on_featured_cards_for_signed_in_users(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->published()->create();
        $user->savedProjects()->attach($project);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('saved: true', false)
            ->assertSee(route('projects.bookmark', $project), false);
    }
}
