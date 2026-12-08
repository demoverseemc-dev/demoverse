<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationStatus;
use App\Enums\CommissionAvailability;
use App\Http\Requests\ArtistIndexRequest;
use App\Models\CreativeRole;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\ViewTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ArtistController extends Controller
{
    /**
     * Profile tabs: value => label.
     *
     * @var array<string, string>
     */
    public const TABS = [
        'portfolio' => 'Portfolio',
        'projects' => 'Projects',
        'commissions' => 'Commissions',
        'activity' => 'Activity',
    ];

    /**
     * Artist discovery with search, role, skill, availability filters and sorting.
     */
    public function index(ArtistIndexRequest $request): View
    {
        $viewer = $request->user();
        $filters = $request->filters();

        $artists = User::query()
            ->discoverable()
            ->with([
                'profile',
                'skills',
                'portfolioItems' => fn (HasMany $query) => $query->where('is_public', true)->latest()->limit(3),
            ])
            ->withCount('followers')
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'followers as is_followed' => fn (Builder $followers) => $followers->where('follows.follower_id', $viewer->id),
            ]))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $term = $filters['q'];

                $query->where(function (Builder $query) use ($term) {
                    $query->whereContains('name', $term)
                        ->orWhereContains('username', ltrim($term, '@'))
                        ->orWhereHas('profile', fn (Builder $profile) => $profile
                            ->whereContains('headline', $term)
                            ->orWhereContains('bio', $term));
                });
            })
            ->when($filters['roles'] !== [] || $filters['commissions'] || $filters['collab'], function (Builder $query) use ($filters) {
                $query->whereHas('profile', function (Builder $profile) use ($filters) {
                    $profile
                        ->when($filters['roles'] !== [], fn (Builder $q) => $q->whereHas(
                            'creativeRoles',
                            fn (Builder $roles) => $roles->whereIn('creative_roles.slug', $filters['roles']),
                        ))
                        ->when($filters['commissions'], fn (Builder $q) => $q->where('commission_status', CommissionAvailability::Open))
                        ->when($filters['collab'], fn (Builder $q) => $q->where('collaboration_status', CollaborationStatus::Open));
                });
            })
            ->when($filters['skills'] !== [], fn (Builder $query) => $query->whereHas(
                'skills',
                fn (Builder $skills) => $skills->whereIn('skills.slug', $filters['skills']),
            ))
            ->when(
                $filters['sort'] === 'most_followed',
                fn (Builder $query) => $query->orderByDesc('followers_count')->orderByDesc('users.created_at'),
                fn (Builder $query) => $query->orderByDesc('users.created_at'),
            )
            ->orderByDesc('users.id')
            ->paginate(12)
            ->withQueryString();

        return view('artists.index', [
            'artists' => $artists,
            'filters' => $filters,
            'activeFilters' => $request->activeFilterCount(),
            'roles' => CreativeRole::allOrdered(),
            'skills' => $this->topSkills($filters['skills']),
            'sorts' => ArtistIndexRequest::SORTS,
        ]);
    }

    /**
     * A public artist profile (reference image 1).
     */
    public function show(Request $request, User $user, ViewTracker $views): View|Response
    {
        $viewer = $request->user();
        $isOwner = $viewer !== null && $viewer->is($user);

        abort_if(! $isOwner && ! $user->hasVerifiedEmail(), 404);

        if (Gate::denies('view', $user)) {
            return response()->view('artists.private', ['artist' => $user], 403);
        }

        $user->load(['profile.creativeRoles', 'settings', 'skills'])->loadCount(['followers', 'following']);

        $views->recordProfile($user->id, $request);

        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'portfolio';

        $portfolio = $user->portfolioItems()
            ->visibleTo($viewer)
            ->with('category')
            ->orderByDesc('created_on')
            ->latest()
            ->paginate(9, ['*'], 'portfolio_page')
            ->appends(['tab' => 'portfolio']);

        $projectsQuery = Project::query()
            ->discoverable()
            ->where(fn (Builder $query) => $query
                ->where('projects.user_id', $user->id)
                ->orWhereHas('members', fn (Builder $members) => $members->whereKey($user->id)));

        // The artist's pinned projects come first (as many as their plan allows), oldest pin first.
        $pinnedIds = Project::visiblePinIdsFor($user);

        $projects = (clone $projectsQuery)
            ->with(['category', 'owner.profile', 'skills'])
            ->when($pinnedIds !== [], function (Builder $query) use ($pinnedIds) {
                $cases = collect($pinnedIds)->map(fn (int $id, int $rank) => "when projects.id = {$id} then {$rank}")->implode(' ');
                $query->orderByRaw("case {$cases} else ".count($pinnedIds).' end');
            })
            ->withCount('members')
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'savedBy as is_saved' => fn (Builder $saved) => $saved->where('saved_projects.user_id', $viewer->id),
            ]))
            ->latest('published_at')
            ->paginate(9, ['*'], 'projects_page')
            ->appends(['tab' => 'projects']);

        $offerings = $user->commissionOfferings()
            ->listed()
            ->with(['artist.profile', 'category'])
            ->latest()
            ->limit(12)
            ->get();

        $activityVisible = $isOwner || $user->settings->show_activity;

        $activity = $activityVisible
            ? $user->activityEvents()->public()->latest('created_at')->latest('id')->limit(20)->get()
            : collect();

        return view('artists.show', [
            'artist' => $user,
            'profile' => $user->profile,
            'isOwner' => $isOwner,
            'isFollowing' => $viewer !== null && ! $isOwner && $viewer->isFollowing($user),
            'canMessage' => $viewer !== null && ! $isOwner && Gate::forUser($viewer)->allows('message', $user),
            'tab' => $tab,
            'tabs' => self::TABS,
            'portfolio' => $portfolio,
            'projects' => $projects,
            'pinnedIds' => $pinnedIds,
            'offerings' => $offerings,
            'activity' => $activity,
            'activityVisible' => $activityVisible,
            'stats' => [
                'portfolio' => $portfolio->total(),
                'projects' => $projects->total(),
                'followers' => (int) $user->followers_count,
                'following' => (int) $user->following_count,
            ],
        ]);
    }

    /**
     * The most used skills among discoverable artists, plus any currently selected skill.
     *
     * @param  array<int, string>  $selected
     * @return Collection<int, Skill>
     */
    protected function topSkills(array $selected): Collection
    {
        $top = Skill::query()
            ->whereHas('users', fn (Builder $users) => $users->discoverable())
            ->withCount(['users' => fn (Builder $users) => $users->discoverable()])
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->limit(12)
            ->get();

        $missing = array_diff($selected, $top->pluck('slug')->all());

        if ($missing !== []) {
            $top = $top->concat(Skill::query()->whereIn('slug', $missing)->orderBy('name')->get());
        }

        return $top->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }
}
