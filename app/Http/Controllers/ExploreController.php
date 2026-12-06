<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Discovery hub: one search across projects, artists and commission offerings.
 */
class ExploreController extends Controller
{
    /**
     * Result types offered by the segmented control.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        'all' => 'All',
        'projects' => 'Projects',
        'artists' => 'Artists',
        'commissions' => 'Commissions',
    ];

    private const PREVIEW_LIMIT = 6;

    private const PER_PAGE = 12;

    public function __invoke(Request $request): View
    {
        // Array values (?q[]=…) are ignored rather than cast, so hand-edited URLs never cause an error.
        $param = fn (string $key): string => is_string($request->query($key)) ? $request->query($key) : '';

        $q = Str::limit(trim($param('q')), 100, '');
        $type = array_key_exists($param('type'), self::TYPES) ? $param('type') : 'all';
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();
        $category = $categories->firstWhere('slug', $param('category'));
        $viewer = $request->user();

        $queries = [
            'projects' => fn () => $this->projects($q, $category, $viewer),
            'artists' => fn () => $this->artists($q, $category, $viewer),
            'commissions' => fn () => $this->commissions($q, $category),
        ];

        $sections = [];
        $results = null;

        if ($type === 'all') {
            foreach ($queries as $key => $query) {
                $sections[$key] = [
                    'items' => $query()->limit(self::PREVIEW_LIMIT)->get(),
                    'total' => $query()->toBase()->getCountForPagination(),
                ];
            }
        } else {
            $results = $queries[$type]()->paginate(self::PER_PAGE)->withQueryString();
        }

        $filters = array_filter(['q' => $q, 'category' => $category?->slug]);

        return view('explore.index', [
            'q' => $q,
            'type' => $type,
            'types' => self::TYPES,
            'categories' => $categories,
            'category' => $category,
            'sections' => $sections,
            'results' => $results,
            'viewAll' => [
                'projects' => route('projects.index', $filters),
                'artists' => route('artists.index', array_filter(['q' => $q])),
                'commissions' => route('commissions.index', $filters),
            ],
            'hasResults' => $type === 'all'
                ? collect($sections)->contains(fn (array $section) => $section['total'] > 0)
                : $results->total() > 0,
        ]);
    }

    /**
     * Discoverable projects with everything x-cards.project needs.
     *
     * @return Builder<Project>
     */
    private function projects(string $q, ?Category $category, ?User $viewer): Builder
    {
        return Project::query()
            ->discoverable()
            ->when($category, fn (Builder $query) => $query->where('category_id', $category->id))
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereContains('title', $q)
                ->orWhereContains('summary', $q)
                ->orWhereContains('description', $q)))
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'savedBy as is_saved' => fn (Builder $saved) => $saved->where('user_id', $viewer->id),
            ]))
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->latest('id');
    }

    /**
     * Discoverable artists. With a category, only artists who have public artwork in it.
     *
     * @return Builder<User>
     */
    private function artists(string $q, ?Category $category, ?User $viewer): Builder
    {
        return User::query()
            ->discoverable()
            ->when($category, fn (Builder $query) => $query->whereHas('portfolioItems', fn (Builder $items) => $items
                ->where('is_public', true)
                ->where('category_id', $category->id)))
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereContains('name', $q)
                ->orWhereContains('username', ltrim($q, '@'))
                ->orWhereHas('profile', fn (Builder $profile) => $profile
                    ->whereContains('headline', $q)
                    ->orWhereContains('bio', $q))))
            ->with([
                'profile.creativeRoles',
                'skills',
                'portfolioItems' => fn ($items) => $items->where('is_public', true)->latest()->limit(3),
            ])
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'followers as is_followed' => fn (Builder $followers) => $followers->where('follower_id', $viewer->id),
            ]))
            ->withCount('followers')
            ->orderByDesc('followers_count')
            ->latest('id');
    }

    /**
     * Listed commission offerings from discoverable artists.
     *
     * @return Builder<CommissionOffering>
     */
    private function commissions(string $q, ?Category $category): Builder
    {
        return CommissionOffering::query()
            ->listed()
            ->whereHas('artist', fn (Builder $artist) => $artist->discoverable())
            ->when($category, fn (Builder $query) => $query->where('category_id', $category->id))
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereContains('title', $q)
                ->orWhereContains('description', $q)))
            ->with(['artist.profile', 'category'])
            ->orderByRaw("case when status = 'open' then 0 else 1 end")
            ->latest('id');
    }
}
