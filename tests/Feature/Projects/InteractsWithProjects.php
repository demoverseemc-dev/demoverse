<?php

namespace Tests\Feature\Projects;

use App\Models\Category;
use App\Models\CreativeRole;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;

/**
 * Shared helpers for the projects feature tests.
 */
trait InteractsWithProjects
{
    /**
     * Add a non-owner collaborator to the project's team.
     */
    protected function addMember(Project $project, ?User $user = null, bool $canEdit = false): User
    {
        $user ??= User::factory()->create();

        $project->members()->attach($user->id, [
            'role' => 'member',
            'can_edit' => $canEdit,
            'joined_at' => now(),
        ]);

        return $user;
    }

    /**
     * Attach skills (created by name when missing) to a project.
     *
     * @param  array<int, string>  $names
     */
    protected function attachSkills(Project $project, array $names): void
    {
        $project->skills()->sync(Skill::idsFromNames($names));
    }

    /**
     * Give a user's profile the creative roles with the given slugs.
     *
     * @param  array<int, string>  $slugs
     */
    protected function giveCreativeRoles(User $user, array $slugs): void
    {
        $user->profile->syncCreativeRoles(CreativeRole::query()->whereIn('slug', $slugs)->pluck('id')->all());
    }

    /**
     * A complete, valid create/edit form submission.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function projectPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Moonlit Shrine Short Film',
            'summary' => 'A two minute hand drawn short.',
            'description' => 'A hand drawn short film about a fox spirit guarding a shrine at night.',
            'category_id' => Category::factory()->create()->id,
            'skills' => ['Animation', 'Background Painting'],
            'other_skills' => '',
            'stage' => 'concept',
            'progress' => 10,
            'external_links' => ['https://example.com/board'],
            'max_team_size' => 5,
            'collaboration_open' => '1',
            'visibility' => 'public',
        ], $overrides);
    }
}
