<?php

namespace App\Http\Requests;

use App\Models\CreativeRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Artist discovery filters. Invalid values are dropped rather than rejected so a stale
 * or hand-edited URL still shows results.
 */
class ArtistIndexRequest extends FormRequest
{
    /**
     * Supported sort orders.
     *
     * @var array<string, string>
     */
    public const SORTS = [
        'newest' => 'Newest',
        'most_followed' => 'Most followed',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitise the query string before validation.
     */
    protected function prepareForValidation(): void
    {
        // roles[] (multi-select); the legacy single ?role= parameter is still accepted.
        $roles = array_merge((array) $this->query('roles', []), [(string) $this->query('role', '')]);
        $sort = (string) $this->query('sort', 'newest');

        $knownRoles = CreativeRole::query()->pluck('slug')->all();

        $this->merge([
            'q' => mb_substr(trim((string) $this->query('q', '')), 0, 100),
            'roles' => collect($roles)
                ->filter(fn ($slug) => is_string($slug) && in_array($slug, $knownRoles, true))
                ->unique()
                ->take(10)
                ->values()
                ->all(),
            'skills' => collect((array) $this->query('skills', []))
                ->filter(fn ($slug) => is_string($slug) && preg_match('/^[a-z0-9-]{1,48}$/', $slug))
                ->unique()
                ->take(15)
                ->values()
                ->all(),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'newest',
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'roles' => ['array'],
            'roles.*' => ['string'],
            'skills' => ['array'],
            'skills.*' => ['string'],
            'commissions' => ['nullable'],
            'collab' => ['nullable'],
            'sort' => ['required', Rule::in(array_keys(self::SORTS))],
        ];
    }

    /**
     * Normalised filters for the controller and the view.
     *
     * @return array{q: string, roles: array<int, string>, skills: array<int, string>, commissions: bool, collab: bool, sort: string}
     */
    public function filters(): array
    {
        return [
            'q' => (string) $this->input('q', ''),
            'roles' => (array) $this->input('roles', []),
            'skills' => (array) $this->input('skills', []),
            'commissions' => $this->boolean('commissions'),
            'collab' => $this->boolean('collab'),
            'sort' => (string) $this->input('sort', 'newest'),
        ];
    }

    /**
     * Number of active filters (for the "Clear filters" affordance).
     */
    public function activeFilterCount(): int
    {
        $filters = $this->filters();

        return (int) filled($filters['q'])
            + count($filters['roles'])
            + count($filters['skills'])
            + (int) $filters['commissions']
            + (int) $filters['collab'];
    }
}
