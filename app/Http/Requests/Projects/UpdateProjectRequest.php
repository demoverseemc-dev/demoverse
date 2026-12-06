<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;

/**
 * Validates the edit-project form. Collaborators with edit rights may change content only;
 * status, visibility and team settings stay with the owner.
 */
class UpdateProjectRequest extends StoreProjectRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->project());
    }

    public function project(): Project
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $project;
    }

    public function managesSettings(): bool
    {
        return $this->project()->isOwnedBy($this->user());
    }

    protected function minimumTeamSize(): int
    {
        return max(2, $this->project()->members()->count());
    }

    /**
     * Published projects must stay complete; owners may publish a draft with intent=publish.
     */
    public function isPublishing(): bool
    {
        if ($this->project()->isPublished()) {
            return true;
        }

        return $this->managesSettings() && $this->input('intent') === 'publish';
    }
}
