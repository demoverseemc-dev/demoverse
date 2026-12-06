<?php

namespace App\Http\Controllers;

use App\Enums\CommissionAvailability;
use App\Enums\CommissionRequestStatus;
use App\Enums\OfferingStatus;
use App\Http\Requests\CommissionOfferingRequest;
use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\UploadService;
use App\Support\Respond;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CommissionOfferingController extends Controller
{
    /**
     * Marketplace sort options.
     *
     * @var array<string, string>
     */
    public const SORTS = [
        'newest' => 'Newest',
        'price_low' => 'Price: low to high',
        'price_high' => 'Price: high to low',
        'fastest' => 'Fastest delivery',
    ];

    /**
     * Tabs on the "My Commissions" page.
     *
     * @var array<string, string>
     */
    public const MANAGE_TABS = [
        'incoming' => 'Incoming requests',
        'mine' => 'My requests',
        'offerings' => 'My offerings',
    ];

    /**
     * The public commission marketplace.
     */
    public function index(Request $request): View
    {
        $categories = $this->categories();

        $search = Str::limit(trim($this->queryString($request, 'q')), 100, '');
        $category = $categories->firstWhere('slug', $this->queryString($request, 'category'));
        $openOnly = $request->boolean('open');
        $maxPrice = filter_var($this->queryString($request, 'max_price'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $sort = array_key_exists($this->queryString($request, 'sort'), self::SORTS) ? $this->queryString($request, 'sort') : 'newest';

        $offerings = CommissionOffering::query()
            ->listed()
            ->whereHas('artist', fn (Builder $artist) => $artist->discoverable())
            ->when($openOnly, fn (Builder $query) => $query->where('status', OfferingStatus::Open))
            ->when($category, fn (Builder $query) => $query->where('category_id', $category->id))
            ->when($maxPrice, fn (Builder $query) => $query->where('price_min_cents', '<=', $maxPrice * 100))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(fn (Builder $where) => $where
                    ->whereContains('title', $search)
                    ->orWhereContains('description', $search)
                    ->orWhereHas('artist', fn (Builder $artist) => $artist
                        ->whereContains('name', $search)
                        ->orWhereContains('username', ltrim($search, '@'))));
            })
            ->tap(fn (Builder $query) => match ($sort) {
                'price_low' => $query->orderBy('price_min_cents')->orderByDesc('id'),
                'price_high' => $query->orderByRaw('COALESCE(price_max_cents, price_min_cents) DESC')->orderByDesc('id'),
                'fastest' => $query->orderBy('delivery_days')->orderBy('price_min_cents'),
                default => $query->latest()->orderByDesc('id'),
            })
            ->with(['artist.profile', 'category'])
            ->paginate(12)
            ->withQueryString();

        return view('commissions.index', [
            'offerings' => $offerings,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'category' => $category?->slug ?? '',
                'open' => $openOnly,
                'max_price' => $maxPrice,
                'sort' => $sort,
            ],
            'hasFilters' => $search !== '' || $category || $openOnly || $maxPrice || $sort !== 'newest',
            'sorts' => self::SORTS,
        ]);
    }

    /**
     * A single offering with the request form.
     */
    public function show(Request $request, CommissionOffering $offering): View
    {
        $user = $request->user();
        $isOwner = $user !== null && $user->id === $offering->user_id;

        abort_unless(Gate::allows('view', $offering), 404);
        abort_unless($isOwner || User::query()->discoverable()->whereKey($offering->user_id)->exists(), 404);

        $offering->load(['artist.profile', 'category']);

        $activeRequest = $user && ! $isOwner
            ? $offering->requests()->active()->where('client_id', $user->id)->latest()->first()
            : null;

        $moreFromArtist = CommissionOffering::query()
            ->listed()
            ->where('user_id', $offering->user_id)
            ->whereKeyNot($offering->id)
            ->with(['artist.profile', 'category'])
            ->latest()
            ->limit(3)
            ->get();

        return view('commissions.show', [
            'offering' => $offering,
            'isOwner' => $isOwner,
            'canRequest' => $user !== null && Gate::allows('request', $offering),
            'activeRequest' => $activeRequest,
            'moreFromArtist' => $moreFromArtist,
            'requestCounts' => $isOwner ? [
                'active' => $offering->requests()->active()->count(),
                'total' => $offering->requests()->count(),
            ] : null,
        ]);
    }

    /**
     * "My Commissions": incoming requests, the user's own requests and their offerings.
     */
    public function manage(Request $request): View
    {
        $user = $request->user();
        $tab = array_key_exists($this->queryString($request, 'tab'), self::MANAGE_TABS) ? $this->queryString($request, 'tab') : 'incoming';
        $statusFilter = CommissionRequestStatus::tryFrom($this->queryString($request, 'status'));

        $incoming = CommissionRequest::query()
            ->where('artist_id', $user->id)
            ->when($statusFilter, fn (Builder $query) => $query->where('status', $statusFilter))
            ->with(['client.profile', 'offering'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'incoming_page')
            ->withQueryString()
            ->appends(['tab' => 'incoming']);

        /** @var array<string, int> $incomingCounts */
        $incomingCounts = CommissionRequest::query()
            ->where('artist_id', $user->id)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $outgoing = CommissionRequest::query()
            ->where('client_id', $user->id)
            ->with(['artist.profile', 'offering'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'mine_page')
            ->withQueryString()
            ->appends(['tab' => 'mine']);

        $offerings = $user->commissionOfferings()
            ->with('category')
            ->withCount([
                'requests',
                'requests as active_requests_count' => fn (Builder $query) => $query->active(),
                'requests as pending_requests_count' => fn (Builder $query) => $query->where('status', CommissionRequestStatus::Pending),
            ])
            ->latest()
            ->get();

        return view('commissions.manage', [
            'tabs' => self::MANAGE_TABS,
            'tab' => $tab,
            'statusFilter' => $statusFilter,
            'incoming' => $incoming,
            'incomingCounts' => $incomingCounts,
            'outgoing' => $outgoing,
            'offerings' => $offerings,
            'profileClosed' => $user->profile->commission_status === CommissionAvailability::Closed
                && $offerings->contains(fn (CommissionOffering $offering) => $offering->isOpen()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CommissionOffering::class);

        return view('commissions.create', [
            'offering' => new CommissionOffering,
            'categories' => $this->categories(),
        ]);
    }

    public function store(CommissionOfferingRequest $request, UploadService $uploads, ActivityLogger $activity): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $offering = new CommissionOffering($this->attributesFrom($request));
        $offering->user_id = $user->id;

        if ($upload = $uploads->claim($request->input('sample_upload_id'), 'commission', $user)) {
            $offering->sample_image_path = $upload->path;
        }

        $offering->save();

        if ($offering->isOpen()) {
            $activity->log($user, 'commission.opened', $offering, [
                'title' => $offering->title,
                'url' => route('commissions.show', $offering),
                'thumbnail' => $offering->sampleImageUrl(),
            ]);
        }

        return Respond::success($request, 'Commission offering created', route('commissions.show', $offering));
    }

    public function edit(CommissionOffering $offering): View
    {
        $this->authorize('update', $offering);

        return view('commissions.edit', [
            'offering' => $offering,
            'categories' => $this->categories(),
        ]);
    }

    public function update(CommissionOfferingRequest $request, CommissionOffering $offering, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $offering->fill($this->attributesFrom($request));

        if ($upload = $uploads->claim($request->input('sample_upload_id'), 'commission', $user)) {
            if ($offering->sample_image_path !== $upload->path) {
                $uploads->deleteStoredFile($offering->sample_image_path);
            }
            $offering->sample_image_path = $upload->path;
        } elseif ($request->boolean('remove_sample_upload_id')) {
            $uploads->deleteStoredFile($offering->sample_image_path);
            $offering->sample_image_path = null;
        }

        $offering->save();

        return Respond::success($request, 'Changes saved', route('commissions.show', $offering));
    }

    /**
     * Offerings with requests still in play cannot be deleted (close them instead).
     */
    public function destroy(Request $request, CommissionOffering $offering, UploadService $uploads): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $offering);

        if ($offering->requests()->active()->exists()) {
            return Respond::failure(
                $request,
                'This offering still has active requests. Complete, decline or cancel them first — or set the offering to Closed.',
            );
        }

        $uploads->deleteStoredFile($offering->sample_image_path);
        $offering->delete();

        return Respond::success($request, 'Offering deleted', route('commissions.manage', ['tab' => 'offerings']));
    }

    /**
     * Map validated form input (whole currency units) to model attributes (cents).
     *
     * @return array<string, mixed>
     */
    private function attributesFrom(CommissionOfferingRequest $request): array
    {
        $data = $request->validated();

        return [
            'title' => $data['title'],
            'category_id' => (int) $data['category_id'],
            'description' => $data['description'],
            'price_min_cents' => (int) $data['price_min'] * 100,
            'price_max_cents' => filled($data['price_max'] ?? null) ? (int) $data['price_max'] * 100 : null,
            'currency' => $data['currency'],
            'delivery_days' => (int) $data['delivery_days'],
            'status' => $data['status'],
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']);
    }

    /**
     * Read a scalar query-string value safely (arrays are ignored).
     */
    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_scalar($value) ? (string) $value : '';
    }
}
