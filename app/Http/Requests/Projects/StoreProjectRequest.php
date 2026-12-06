<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStage;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the create-project form. UpdateProjectRequest reuses these rules.
 */
class StoreProjectRequest extends FormRequest
{
    public const MAX_SKILLS = 15;

    public const MAX_LINKS = 3;

    public function authorize(): bool
    {
        return $this->user()->can('create', Project::class);
    }

    /**
     * Whether the person submitting may change status, visibility and team settings.
     */
    public function managesSettings(): bool
    {
        return true;
    }

    /**
     * Smallest allowed team size.
     */
    protected function minimumTeamSize(): int
    {
        return 2;
    }

    /**
     * Whether this submission publishes (or keeps published) the project, which needs a complete project.
     */
    public function isPublishing(): bool
    {
        return $this->input('intent') === 'publish';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'intent' => ['nullable', 'string', Rule::in(['draft', 'publish', 'save'])],
            'title' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'cover_upload_id' => ['nullable', 'string', 'max:64'],
            'remove_cover_upload_id' => ['nullable', 'boolean'],
            'skills' => ['nullable', 'array', 'max:'.self::MAX_SKILLS],
            'skills.*' => ['string', 'max:40'],
            'other_skills' => ['nullable', 'string', 'max:400'],
            'stage' => ['required', Rule::enum(ProjectStage::class)],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'external_links' => ['nullable', 'array', 'max:'.self::MAX_LINKS],
            'external_links.*' => ['nullable', 'string', 'max:255', 'url:https'],
        ];

        if ($this->managesSettings()) {
            $rules += [
                'max_team_size' => ['required', 'integer', 'min:'.$this->minimumTeamSize(), 'max:20'],
                'collaboration_open' => ['nullable', 'boolean'],
                'visibility' => ['required', Rule::enum(ProjectVisibility::class)],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.min' => 'Describe the project in at least 30 characters so collaborators know what it is about.',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category from the list.',
            'external_links.*.url' => 'Links must be complete https:// addresses.',
            'external_links.max' => 'Add up to 3 links.',
            'max_team_size.min' => 'The team size cannot be smaller than :min (your current team, owner included).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'max_team_size' => 'team size',
            'external_links.*' => 'link',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $count = count($this->skillNames());

                if ($count > self::MAX_SKILLS) {
                    $validator->errors()->add('skills', 'Choose up to '.self::MAX_SKILLS.' skills in total (including other skills).');
                }

                if ($count === 0 && $this->isPublishing()) {
                    $validator->errors()->add('skills', 'Add at least one skill you are looking for before publishing.');
                }
            },
        ];
    }

    /**
     * Checked skills plus the comma separated "other skills", de-duplicated by slug.
     *
     * @return array<int, string>
     */
    public function skillNames(): array
    {
        $checked = array_filter((array) $this->input('skills', []), 'is_string');
        $other = explode(',', (string) $this->input('other_skills', ''));

        return collect([...$checked, ...$other])
            ->map(fn (string $name) => Str::squish($name))
            ->filter(fn (string $name) => $name !== '' && Str::slug($name) !== '')
            ->unique(fn (string $name) => Str::slug($name))
            ->values()
            ->all();
    }

    /**
     * Non-empty external links, in the order entered.
     *
     * @return array<int, string>
     */
    public function externalLinks(): array
    {
        return collect((array) $this->input('external_links', []))
            ->filter(fn ($link) => is_string($link) && trim($link) !== '')
            ->map(fn (string $link) => trim($link))
            ->values()
            ->all();
    }

    /**
     * Content attributes that collaborators with edit rights may change.
     *
     * @return array<string, mixed>
     */
    public function contentAttributes(): array
    {
        return [
            'title' => $this->string('title')->squish()->toString(),
            'summary' => $this->filled('summary') ? $this->string('summary')->squish()->toString() : null,
            'description' => trim((string) $this->input('description')),
            'category_id' => $this->integer('category_id'),
            'stage' => $this->input('stage'),
            'progress' => $this->integer('progress'),
            'external_links' => $this->externalLinks() ?: null,
        ];
    }

    /**
     * Owner-only settings.
     *
     * @return array<string, mixed>
     */
    public function settingsAttributes(): array
    {
        return [
            'max_team_size' => $this->integer('max_team_size'),
            'collaboration_status' => $this->boolean('collaboration_open') ? 'open' : 'closed',
            'visibility' => $this->input('visibility'),
        ];
    }
}
