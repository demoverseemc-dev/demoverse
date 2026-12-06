<?php

namespace App\Http\Controllers;

use App\Enums\OfferingStatus;
use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Number of projects shown in the "Featured Projects" row.
     */
    private const FEATURED_LIMIT = 3;

    /**
     * Category tiles on the landing page, in display order.
     * Names and icons are taken from the database when the category exists.
     *
     * @var array<string, array{name: string, icon: string}>
     */
    private const CATEGORY_TILES = [
        'game-development' => ['name' => 'Game Development', 'icon' => 'gamepad-2'],
        'animation' => ['name' => 'Animation', 'icon' => 'clapperboard'],
        'illustration' => ['name' => 'Illustration', 'icon' => 'palette'],
        '3d-art' => ['name' => '3D Art', 'icon' => 'box'],
    ];

    /**
     * Landing stage sections, in navigation order (the order decides the slide direction).
     * Each links to its real application route; landing.js slides the stage instead on plain clicks.
     *
     * @var array<string, array{number: string, label: string, route: string}>
     */
    private const SECTIONS = [
        'home' => ['number' => '01', 'label' => 'Home', 'route' => 'home'],
        'explore' => ['number' => '02', 'label' => 'Explore', 'route' => 'explore'],
        'projects' => ['number' => '03', 'label' => 'Projects', 'route' => 'projects.index'],
        'artists' => ['number' => '04', 'label' => 'Artists', 'route' => 'artists.index'],
        'commissions' => ['number' => '05', 'label' => 'Commissions', 'route' => 'commissions.index'],
    ];

    /**
     * Number of cards in the Artists and Commissions sections.
     */
    private const PREVIEW_LIMIT = 3;

    /**
     * The public landing page.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('pages.home', [
            'sections' => array_map(
                fn (array $section) => $section + ['href' => route($section['route'])],
                self::SECTIONS,
            ),
            'featuredProjects' => $this->featuredProjects($user),
            'categoryTiles' => $this->categoryTiles(),
            'featuredArtists' => $this->featuredArtists($user),
            'openCommissions' => $this->openCommissions(),
        ]);
    }

    /**
     * Most-followed discoverable artists, with everything x-cards.artist needs.
     *
     * @return Collection<int, User>
     */
    private function featuredArtists(?User $viewer): Collection
    {
        return User::query()
            ->discoverable()
            ->with([
                'profile.creativeRoles',
                'skills',
                'portfolioItems' => fn ($items) => $items->where('is_public', true)->latest()->limit(3),
            ])
            ->withCount('followers')
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'followers as is_followed' => fn (Builder $followers) => $followers->where('follower_id', $viewer->id),
            ]))
            ->orderByDesc('followers_count')
            ->latest('id')
            ->limit(self::PREVIEW_LIMIT)
            ->get();
    }

    /**
     * Newest open commission offerings from discoverable artists.
     *
     * @return Collection<int, CommissionOffering>
     */
    private function openCommissions(): Collection
    {
        return CommissionOffering::query()
            ->where('status', OfferingStatus::Open)
            ->whereHas('artist', fn (Builder $artist) => $artist->discoverable())
            ->with(['artist.profile', 'category'])
            ->latest('id')
            ->limit(self::PREVIEW_LIMIT)
            ->get();
    }

    /**
     * Staff-featured discoverable projects, topped up with the latest discoverable ones.
     *
     * @return Collection<int, Project>
     */
    private function featuredProjects(?User $user): Collection
    {
        $featured = $this->cardQuery($user)
            ->where('is_featured', true)
            ->latest('published_at')
            ->latest('id')
            ->limit(self::FEATURED_LIMIT)
            ->get();

        if ($featured->count() < self::FEATURED_LIMIT) {
            $latest = $this->cardQuery($user)
                ->whereKeyNot($featured->modelKeys())
                ->latest('published_at')
                ->latest('id')
                ->limit(self::FEATURED_LIMIT - $featured->count())
                ->get();

            $featured = $featured->concat($latest);
        }

        return $featured;
    }

    /**
     * Discoverable projects with everything x-cards.project needs.
     *
     * @return Builder<Project>
     */
    private function cardQuery(?User $user): Builder
    {
        return Project::query()
            ->discoverable()
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->when($user, fn (Builder $query) => $query->withExists([
                'savedBy as is_saved' => fn (Builder $saved) => $saved->where('users.id', $user->id),
            ]));
    }

    /**
     * Landing category tiles with live discoverable project counts.
     *
     * @return list<array{name: string, icon: string, url: string, count: int|null, description: string|null}>
     */
    private function categoryTiles(): array
    {
        $categories = Category::query()
            ->whereIn('slug', array_keys(self::CATEGORY_TILES))
            ->withCount(['projects' => fn (Builder $query) => $query->discoverable()])
            ->get()
            ->keyBy('slug');

        $tiles = [];

        foreach (self::CATEGORY_TILES as $slug => $defaults) {
            $category = $categories->get($slug);

            $tiles[] = [
                'name' => $category->name ?? $defaults['name'],
                'icon' => $defaults['icon'],
                'url' => route('explore', ['category' => $slug]),
                'count' => $category?->projects_count,
                'description' => $category?->description,
            ];
        }

        $tiles[] = [
            'name' => 'Commissions',
            'icon' => 'sparkles',
            'url' => route('explore', ['type' => 'commissions']),
            'count' => null,
            'description' => 'Hire artists for custom work.',
        ];

        return $tiles;
    }
}
