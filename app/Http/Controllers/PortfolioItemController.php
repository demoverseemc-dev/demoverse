<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePortfolioItemRequest;
use App\Http\Requests\UpdatePortfolioItemRequest;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\PortfolioItem;
use App\Services\ActivityLogger;
use App\Services\UploadService;
use App\Support\Respond;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PortfolioItemController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', PortfolioItem::class);

        return view('portfolio.create', [
            'item' => new PortfolioItem(['is_public' => true]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(StorePortfolioItemRequest $request, UploadService $uploads, ActivityLogger $activity): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $upload = $uploads->claim($data['image_upload_id'], 'portfolio', $user);

        $item = DB::transaction(function () use ($request, $user, $data, $upload, $activity) {
            $item = $user->portfolioItems()->create([
                'category_id' => $data['category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'image_path' => $upload->path,
                'image_width' => $upload->width,
                'image_height' => $upload->height,
                'created_on' => $data['created_on'] ?? null,
                'is_public' => $request->boolean('is_public'),
            ]);

            if ($item->is_public) {
                $activity->log($user, 'portfolio.created', $item, [
                    'title' => $item->title,
                    'url' => route('portfolio.show', $item),
                    'thumbnail' => $item->imageUrl(),
                ]);
            }

            return $item;
        });

        return Respond::success($request, 'Artwork added to your portfolio', route('portfolio.show', $item));
    }

    /**
     * Artwork detail page. Hidden artwork (private item or private profile) is a 404 for everyone but the owner.
     */
    public function show(Request $request, PortfolioItem $portfolioItem): View
    {
        $portfolioItem->load(['user.profile', 'category']);

        abort_if(Gate::denies('view', $portfolioItem), 404);

        $viewer = $request->user();
        $artist = $portfolioItem->user;
        $isOwner = $viewer !== null && $viewer->is($artist);

        abort_if(! $isOwner && ! $artist->hasVerifiedEmail(), 404);

        $artist->loadCount('followers');

        $more = $artist->portfolioItems()
            ->visibleTo($viewer)
            ->whereKeyNot($portfolioItem->id)
            ->with('category')
            ->orderByDesc('created_on')
            ->latest()
            ->limit(6)
            ->get();

        return view('portfolio.show', [
            'item' => $portfolioItem,
            'artist' => $artist,
            'isOwner' => $isOwner,
            'isFollowing' => $viewer !== null && ! $isOwner && $viewer->isFollowing($artist),
            'more' => $more,
        ]);
    }

    public function edit(PortfolioItem $portfolioItem): View
    {
        $this->authorize('update', $portfolioItem);

        return view('portfolio.edit', [
            'item' => $portfolioItem,
            'categories' => $this->categories(),
        ]);
    }

    public function update(UpdatePortfolioItemRequest $request, PortfolioItem $portfolioItem, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        $upload = $uploads->claim($data['image_upload_id'] ?? null, 'portfolio', $request->user());
        $oldPath = $portfolioItem->image_path;

        $portfolioItem->fill([
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'created_on' => $data['created_on'] ?? null,
            'is_public' => $request->boolean('is_public'),
        ]);

        if ($upload !== null) {
            $portfolioItem->fill([
                'image_path' => $upload->path,
                'image_width' => $upload->width,
                'image_height' => $upload->height,
            ]);
        }

        $portfolioItem->save();

        if ($upload !== null && $oldPath !== $upload->path) {
            $uploads->deleteStoredFile($oldPath);
        }

        return Respond::success($request, 'Artwork updated', route('portfolio.show', $portfolioItem));
    }

    public function destroy(Request $request, PortfolioItem $portfolioItem, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $portfolioItem);

        DB::transaction(function () use ($portfolioItem) {
            // Timeline entries would otherwise link to a page that no longer exists.
            ActivityEvent::query()
                ->where('subject_type', $portfolioItem->getMorphClass())
                ->where('subject_id', $portfolioItem->id)
                ->delete();

            $portfolioItem->delete();
        });

        $uploads->deleteStoredFile($portfolioItem->image_path);

        return Respond::success($request, 'Artwork deleted', route('artists.show', $request->user()));
    }

    /**
     * @return Collection<int, Category>
     */
    protected function categories(): Collection
    {
        return Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }
}
