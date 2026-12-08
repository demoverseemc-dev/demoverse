<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationRequestStatus;
use App\Enums\ProjectStatus;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\CollaborationRequest;
use App\Models\CreativeRole;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ProjectMediaService;
use App\Services\UploadService;
use App\Services\ViewTracker;
use App\Support\Entitlements;
use App\Support\Respond;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Sort options for discovery.
     *
     * @var array<string, string>
     */
    public const SORTS = [
        'newest' => 'Newest',
        'most_members' => 'Largest teams',
        'oldest' => 'Oldest',
    ];

    public function __construct(
        private readonly UploadService $uploads,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * Explore Projects: published public projects with search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $filters = [
            'q' => Str::limit(trim((string) $request->query('q', '')), 100, ''),
            'category' => (string) $request->query('category', ''),
            'skills' => array_values(array_unique(array_filter((array) $request->query('skills', []), fn ($slug) => is_string($slug) && $slug !== ''))),
            'roles' => [],
            'open' => $request->boolean('open'),
            'sort' => array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'newest',
        ];

        $creativeRoles = CreativeRole::allOrdered();
        $filters['roles'] = array_values(array_intersect(
            array_filter((array) $request->query('roles', []), 'is_string'),
            $creativeRoles->pluck('slug')->all(),
        ));

        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();
        $category = $categories->firstWhere('slug', $filters['category']);
        if ($category === null) {
            $filters['category'] = '';
        }

        $query = $this->cardQuery($user)->discoverable();

        if ($filters['q'] !== '') {
            $term = $filters['q'];
            $query->where(function (Builder $search) use ($term) {
                $search->whereContains('title', $term)
                    ->orWhereContains('summary', $term)
                    ->orWhereContains('description', $term);
            });
        }

        if ($category !== null) {
            $query->where('category_id', $category->id);
        }

        if ($filters['skills'] !== []) {
            $query->whereHas('skills', fn (Builder $skills) => $skills->whereIn('slug', $filters['skills']));
        }

        if ($filters['roles'] !== []) {
            // Projects whose creator has any of the selected creative roles (through the role pivot).
            $query->whereHas('owner.profile.creativeRoles', fn (Builder $roles) => $roles->whereIn('creative_roles.slug', $filters['roles']));
        }

        if ($filters['open']) {
            $query->where('collaboration_status', 'open')
                ->whereRaw('(select count(*) from project_members where project_members.project_id = projects.id) < projects.max_team_size');
        }

        match ($filters['sort']) {
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            'most_members' => $query->orderByDesc('members_count')->orderByDesc('published_at'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $projects = $query->paginate(12)->withQueryString();

        $hasFilters = $filters['q'] !== '' || $category !== null || $filters['skills'] !== [] || $filters['roles'] !== [] || $filters['open'] || $filters['sort'] !== 'newest';

        $featured = ! $hasFilters && $projects->onFirstPage()
            ? $this->cardQuery($user)->discoverable()->where('is_featured', true)->latest('published_at')->take(3)->get()
            : new Collection;

        $skills = Skill::query()
            ->whereHas('projects', fn (Builder $projects) => $projects->discoverable())
            ->withCount(['projects' => fn (Builder $projects) => $projects->discoverable()])
            ->orderByDesc('projects_count')
            ->orderBy('name')
            ->limit(12)
            ->get();

        $missing = array_diff($filters['skills'], $skills->pluck('slug')->all());
        if ($missing !== []) {
            $skills = $skills->concat(Skill::query()->whereIn('slug', $missing)->get());
        }

        return view('projects.index', [
            'projects' => $projects,
            'featured' => $featured,
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'categories' => $categories,
            'activeCategory' => $category,
            'skills' => $skills,
            'creativeRoles' => $creativeRoles,
            'sorts' => self::SORTS,
        ]);
    }

    /**
     * Project page. Drafts and private projects return 404 to anyone outside the team.
     */
    public function show(Request $request, Project $project, ViewTracker $views): View
    {
        abort_unless(Gate::allows('view', $project), 404);

        $user = $request->user();

        if ($project->isPublished()) {
            $views->recordProject($project->id, $project->user_id, $request);
        }

        $project->load(['category', 'owner.profile', 'skills', 'members.profile.creativeRoles', 'media'])->loadCount('members');

        $members = $project->members
            ->sortBy(fn (User $member) => [$member->pivot->role === 'owner' ? 0 : 1, $member->pivot->joined_at?->timestamp ?? PHP_INT_MAX])
            ->values();

        $membership = $user ? $members->firstWhere('id', $user->id) : null;
        $isOwner = $project->isOwnedBy($user);
        $myRequest = $user && ! $membership
            ? CollaborationRequest::query()->where('project_id', $project->id)->where('user_id', $user->id)->first()
            : null;

        $similar = $this->cardQuery($user)
            ->discoverable()
            ->whereKeyNot($project->id)
            ->where(function (Builder $query) use ($project) {
                $query->where('category_id', $project->category_id)
                    ->orWhereHas('skills', fn (Builder $skills) => $skills->whereIn('skills.id', $project->skills->pluck('id')));
            })
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('projects.show', [
            'project' => $project,
            'members' => $members,
            'membership' => $membership,
            'isOwner' => $isOwner,
            'canEdit' => $user !== null && Gate::allows('update', $project),
            'joinState' => $this->joinState($project, $user, $membership, $myRequest),
            'myRequest' => $myRequest,
            'isSaved' => $user?->hasSavedProject($project) ?? false,
            'pendingCount' => $isOwner ? $project->pendingRequestCount() : 0,
            'similar' => $similar,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        $project = new Project;

        return view('projects.create', $this->formData($project, true));
    }

    public function store(StoreProjectRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $publish = $request->isPublishing();

        $project = DB::transaction(function () use ($request, $user, $publish) {
            $project = new Project($request->contentAttributes() + $request->settingsAttributes());
            $project->user_id = $user->id;
            $project->cover_path = $this->uploads->claim($request->input('cover_upload_id'), 'project', $user)?->path;
            $project->status = $publish ? ProjectStatus::Published : ProjectStatus::Draft;
            $project->published_at = $publish ? now() : null;
            $project->save();

            $project->members()->attach($user->id, ['role' => 'owner', 'can_edit' => true, 'joined_at' => now()]);
            $project->skills()->sync(Skill::idsFromNames($request->skillNames()));

            return $project;
        });

        if ($publish) {
            $this->logPublished($user, $project);

            return Respond::success($request, 'Project published', route('projects.show', $project));
        }

        return Respond::success($request, 'Draft saved', route('projects.edit', $project));
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        $project->load(['skills', 'media', 'owner'])->loadCount('members');

        return view('projects.edit', $this->formData($project, $project->isOwnedBy(auth()->user())) + [
            'galleryUsage' => app(ProjectMediaService::class)->photoUsage($project),
            'galleryLimits' => Entitlements::for($project->owner),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $wasEverPublished = $project->published_at !== null;
        $wasPublished = $project->isPublished();
        $oldCover = $project->cover_path;
        $coverRemoved = false;

        DB::transaction(function () use ($request, $project, $user, &$coverRemoved) {
            $project->fill($request->contentAttributes());

            if ($request->managesSettings()) {
                $project->fill($request->settingsAttributes());

                if ($request->input('intent') === 'publish' && ! $project->isPublished()) {
                    $project->status = ProjectStatus::Published;
                    $project->published_at ??= now();
                }
            }

            $upload = $this->uploads->claim($request->input('cover_upload_id'), 'project', $user);
            if ($upload !== null) {
                $project->cover_path = $upload->path;
                $coverRemoved = true;
            } elseif ($request->boolean('remove_cover_upload_id')) {
                $project->cover_path = null;
                $coverRemoved = true;
            }

            $project->save();
            $project->skills()->sync(Skill::idsFromNames($request->skillNames()));
        });

        if ($coverRemoved && $oldCover !== null && $oldCover !== $project->cover_path) {
            $this->uploads->deleteStoredFile($oldCover);
        }

        if (! $wasPublished && $project->isPublished()) {
            if (! $wasEverPublished) {
                $this->logPublished($user, $project);
            }

            return Respond::success($request, 'Project published', route('projects.show', $project));
        }

        if ($project->isPublished()) {
            return Respond::success($request, 'Changes saved', route('projects.show', $project));
        }

        return Respond::success($request, 'Draft saved');
    }

    public function destroy(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $project);

        $files = [$project->cover_path, ...app(ProjectMediaService::class)->filesOf([$project->id])];

        DB::transaction(function () use ($project) {
            ActivityEvent::query()
                ->where('subject_type', $project->getMorphClass())
                ->where('subject_id', $project->id)
                ->delete();

            $project->delete();
        });

        foreach ($files as $file) {
            $this->uploads->deleteStoredFile($file);
        }

        return Respond::success($request, 'Project deleted', route('projects.mine'));
    }

    /**
     * Publish a draft from My Projects (owner only, project must be complete).
     */
    public function publish(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $this->authorize('manage', $project);

        if ($project->isPublished()) {
            return Respond::failure($request, 'This project is already published.');
        }

        $issues = $project->publishingIssues();
        if ($issues !== []) {
            return Respond::failure($request, 'Finish your project before publishing: '.implode(' ', $issues), 422, ['issues' => $issues]);
        }

        $firstPublish = $project->published_at === null;
        $project->status = ProjectStatus::Published;
        $project->published_at ??= now();
        $project->save();

        if ($firstPublish) {
            $this->logPublished($request->user(), $project);
        }

        return Respond::success($request, 'Project published', route('projects.show', $project));
    }

    /**
     * My Projects: owned, collaborating and sent requests.
     */
    public function mine(Request $request): View
    {
        $user = $request->user();

        $owned = $user->projects()
            ->with(['category', 'skills'])
            ->withCount([
                'members',
                'collaborationRequests as pending_requests_count' => fn (Builder $query) => $query->where('status', CollaborationRequestStatus::Pending),
            ])
            ->latest('updated_at')
            ->get();

        $collaborating = $user->memberProjects()
            ->wherePivot('role', '!=', 'owner')
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->orderByPivot('joined_at', 'desc')
            ->get();

        $requests = CollaborationRequest::query()
            ->where('user_id', $user->id)
            ->with(['project.owner.profile', 'project.category'])
            ->latest('updated_at')
            ->get();

        $tabs = ['owned' => 'Owned', 'collaborating' => 'Collaborating', 'requests' => 'Requests'];
        $tab = array_key_exists((string) $request->query('tab'), $tabs) ? (string) $request->query('tab') : 'owned';

        $pinLimit = (int) Entitlements::for($user)->limit('pinned_projects');
        $pinnedCount = $owned->whereNotNull('pinned_at')->count();
        $isPremium = $user->isPremium();

        return view('projects.mine', compact('owned', 'collaborating', 'requests', 'tabs', 'tab', 'pinLimit', 'pinnedCount', 'isPremium'));
    }

    /**
     * Team management for the owner: members, pending and past requests.
     */
    public function manage(Project $project): View
    {
        $this->authorize('manage', $project);

        $project->load(['category', 'members.profile.creativeRoles'])->loadCount('members');

        $members = $project->members
            ->sortBy(fn (User $member) => [$member->pivot->role === 'owner' ? 0 : 1, $member->pivot->joined_at?->timestamp ?? PHP_INT_MAX])
            ->values();

        $pending = $project->collaborationRequests()
            ->where('status', CollaborationRequestStatus::Pending)
            ->with('user.profile')
            ->oldest()
            ->get();

        $past = $project->collaborationRequests()
            ->where('status', '!=', CollaborationRequestStatus::Pending)
            ->with('user.profile')
            ->latest('updated_at')
            ->limit(20)
            ->get();

        return view('projects.manage', compact('project', 'members', 'pending', 'past'));
    }

    /**
     * Base query for anything rendered with <x-cards.project>.
     *
     * @return Builder<Project>
     */
    private function cardQuery(?User $user): Builder
    {
        return Project::query()
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->when($user, fn (Builder $query) => $query->withExists([
                'savedBy as is_saved' => fn (Builder $saved) => $saved->whereKey($user->id),
            ]));
    }

    /**
     * Which action the viewer sees on the project page.
     */
    private function joinState(Project $project, ?User $user, ?User $membership, ?CollaborationRequest $myRequest): string
    {
        if ($user === null) {
            return 'guest';
        }

        if ($project->isOwnedBy($user)) {
            return 'owner';
        }

        if ($membership !== null) {
            return 'member';
        }

        if ($myRequest?->status === CollaborationRequestStatus::Pending) {
            return 'pending';
        }

        if ($myRequest?->status === CollaborationRequestStatus::Rejected) {
            return 'rejected';
        }

        if (! $user->hasVerifiedEmail()) {
            return 'unverified';
        }

        if (! $project->isAcceptingRequests()) {
            return 'closed';
        }

        return 'can_request';
    }

    /**
     * Shared data for the create/edit form.
     *
     * @return array<string, mixed>
     */
    private function formData(Project $project, bool $managesSettings): array
    {
        $selected = $project->exists ? $project->skills->pluck('name')->all() : [];

        $popular = Skill::query()
            ->withCount(['projects', 'users'])
            ->orderByDesc('projects_count')
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->limit(18)
            ->pluck('name')
            ->all();

        $selectedSlugs = array_map(fn (string $name) => Str::slug($name), $selected);
        $popularSlugs = array_map(fn (string $name) => Str::slug($name), $popular);

        // Selected skills outside the popular grid are shown in the "other skills" field.
        $otherSkills = array_values(array_filter($selected, fn (string $name) => ! in_array(Str::slug($name), $popularSlugs, true)));

        return [
            'project' => $project,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            'popularSkills' => $popular,
            'selectedSkillSlugs' => $selectedSlugs,
            'otherSkills' => implode(', ', $otherSkills),
            'managesSettings' => $managesSettings,
            'teamSize' => $project->exists ? (int) $project->members_count : 1,
        ];
    }

    private function logPublished(User $user, Project $project): void
    {
        $this->activity->log($user, 'project.published', $project, [
            'title' => $project->title,
            'url' => route('projects.show', $project),
            'thumbnail' => $project->coverUrl(),
        ]);
    }
}
