<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CollaborationStatus;
use App\Enums\CommissionRequestStatus;
use App\Enums\CreativeRole;
use App\Enums\ProjectStatus;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\CollaborationRequest;
use App\Models\CommissionRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in home: only real, user-specific data.
 */
class DashboardController extends Controller
{
    /**
     * Which project category best matches each creative role.
     *
     * @var array<string, string>
     */
    private const ROLE_CATEGORY = [
        'animator' => 'animation',
        'game_developer' => 'game-development',
        'illustrator' => 'illustration',
        '2d_artist' => 'illustration',
        '3d_artist' => '3d-art',
        'ui_ux_designer' => 'ui-ux-design',
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user()->load(['profile.creativeRoles', 'settings', 'skills']);
        $skillIds = $user->skills->pluck('id')->all();

        $stats = [
            'portfolio' => $user->portfolioItems()->count(),
            'activeProjects' => $user->memberProjects()->where('projects.status', ProjectStatus::Published)->count(),
            'followers' => $user->followers()->count(),
            'following' => $user->following()->count(),
        ];

        $incomingQuery = CollaborationRequest::query()
            ->where('status', CollaborationRequestStatus::Pending)
            ->whereHas('project', fn (Builder $project) => $project->where('user_id', $user->id));

        return view('dashboard.index', [
            'user' => $user,
            'stats' => $stats,
            'checklist' => $this->checklist($user, $stats),
            'incomingRequests' => (clone $incomingQuery)->with(['user.profile', 'project'])->latest()->limit(5)->get(),
            'incomingRequestCount' => $incomingQuery->count(),
            'pendingCommissionCount' => CommissionRequest::query()
                ->where('artist_id', $user->id)
                ->where('status', CommissionRequestStatus::Pending)
                ->count(),
            'activity' => $this->followingActivity($user),
            'recommendedProjects' => $this->recommendedProjects($user, $skillIds),
            'suggestedArtists' => $this->suggestedArtists($user, $skillIds),
        ]);
    }

    /**
     * Onboarding steps for a new account. Hidden by the view once all are complete.
     *
     * @param  array<string, int>  $stats
     * @return array<int, array{label: string, description: string, done: bool, url: string, action: string, icon: string}>
     */
    private function checklist(User $user, array $stats): array
    {
        return [
            [
                'label' => 'Add a profile picture',
                'description' => 'Faces build trust — collaborators recognise you instantly.',
                'done' => filled($user->profile->avatar_path),
                'url' => route('profile.edit'),
                'action' => 'Upload avatar',
                'icon' => 'circle-user-round',
            ],
            [
                'label' => 'Write a short bio',
                'description' => 'One or two lines about what you create.',
                'done' => filled($user->profile->bio),
                'url' => route('profile.edit'),
                'action' => 'Add bio',
                'icon' => 'pen-line',
            ],
            [
                'label' => 'List at least 3 skills',
                'description' => 'Skills power project and artist recommendations.',
                'done' => $user->skills->count() >= 3,
                'url' => route('profile.edit'),
                'action' => 'Add skills',
                'icon' => 'sparkles',
            ],
            [
                'label' => 'Upload your first artwork',
                'description' => 'Your portfolio is the first thing people look at.',
                'done' => $stats['portfolio'] > 0,
                'url' => route('portfolio.create'),
                'action' => 'Upload artwork',
                'icon' => 'image-plus',
            ],
            [
                'label' => 'Start your first project',
                'description' => 'Share an idea and find teammates to build it with.',
                'done' => $user->projects()->exists(),
                'url' => route('projects.create'),
                'action' => 'Create project',
                'icon' => 'folder-plus',
            ],
            [
                'label' => 'Follow an artist',
                'description' => 'Their updates will show up in your activity feed.',
                'done' => $stats['following'] > 0,
                'url' => route('artists.index'),
                'action' => 'Find artists',
                'icon' => 'user-plus',
            ],
        ];
    }

    /**
     * Latest public activity from people the user follows (private profiles excluded).
     *
     * @return Collection<int, ActivityEvent>
     */
    private function followingActivity(User $user): Collection
    {
        return ActivityEvent::query()
            ->public()
            ->whereIn('user_id', $user->following()->select('users.id'))
            ->whereHas('user', fn (Builder $query) => $query->discoverable())
            ->with('user.profile')
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get();
    }

    /**
     * Discoverable projects the user could join, best skill/category match first.
     *
     * @param  array<int, int>  $skillIds
     * @return Collection<int, Project>
     */
    private function recommendedProjects(User $user, array $skillIds): Collection
    {
        $categoryIds = $this->preferredCategoryIds($user);

        return Project::query()
            ->discoverable()
            ->where('user_id', '!=', $user->id)
            ->where('collaboration_status', CollaborationStatus::Open)
            ->whereDoesntHave('members', fn (Builder $query) => $query->whereKey($user->id))
            ->whereDoesntHave('collaborationRequests', fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->where('status', CollaborationRequestStatus::Pending))
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->withCount(['skills as matching_skills_count' => fn (Builder $query) => $query->whereIn('skills.id', $skillIds)])
            ->withExists(['savedBy as is_saved' => fn (Builder $query) => $query->where('user_id', $user->id)])
            ->orderByDesc('matching_skills_count')
            ->when($categoryIds !== [], fn (Builder $query) => $query->orderByRaw(
                'case when category_id in ('.implode(',', array_fill(0, count($categoryIds), '?')).') then 0 else 1 end',
                $categoryIds,
            ))
            ->latest('published_at')
            ->limit(12)
            ->get()
            ->filter(fn (Project $project) => $project->hasOpenSlots())
            ->take(3)
            ->values();
    }

    /**
     * Discoverable artists the user doesn't follow yet, most shared skills first.
     *
     * @param  array<int, int>  $skillIds
     * @return Collection<int, User>
     */
    private function suggestedArtists(User $user, array $skillIds): Collection
    {
        return User::query()
            ->discoverable()
            ->whereKeyNot($user->id)
            ->whereDoesntHave('followers', fn (Builder $query) => $query->where('follower_id', $user->id))
            ->with([
                'profile.creativeRoles',
                'skills',
                'portfolioItems' => fn ($query) => $query->where('is_public', true)->latest()->limit(3),
            ])
            ->withCount(['skills as shared_skills_count' => fn (Builder $query) => $query->whereIn('skills.id', $skillIds)])
            ->withCount(['portfolioItems as public_portfolio_count' => fn (Builder $query) => $query->where('is_public', true)])
            ->orderByDesc('shared_skills_count')
            ->orderByDesc('public_portfolio_count')
            ->latest()
            ->limit(4)
            ->get();
    }

    /**
     * Category ids matching any of the user's creative roles (legacy single role as fallback).
     *
     * @return array<int, int>
     */
    private function preferredCategoryIds(User $user): array
    {
        $roleSlugs = $user->profile->creativeRoles->pluck('slug')->all();

        if ($roleSlugs === [] && $user->profile->creative_role instanceof CreativeRole) {
            $roleSlugs = [$user->profile->creative_role->value];
        }

        $categorySlugs = array_values(array_unique(array_filter(
            array_map(fn (string $slug) => self::ROLE_CATEGORY[$slug] ?? null, $roleSlugs),
        )));

        if ($categorySlugs === []) {
            return [];
        }

        return Category::whereIn('slug', $categorySlugs)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
