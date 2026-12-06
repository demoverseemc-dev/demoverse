<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => ucfirst(fake()->words(3, true)),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'max_team_size' => 4,
            'collaboration_status' => 'open',
            'visibility' => ProjectVisibility::Public,
            'status' => ProjectStatus::Draft,
            'stage' => 'concept',
            'progress' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => ProjectVisibility::Private,
        ]);
    }

    /**
     * Register the owner as a team member, as the application does on create.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Project $project) {
            $project->members()->syncWithoutDetaching([
                $project->user_id => ['role' => 'owner', 'can_edit' => true, 'joined_at' => now()],
            ]);
        });
    }
}
