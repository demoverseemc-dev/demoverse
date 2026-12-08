<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Respond;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Persistent in-app notifications (Laravel database notifications).
 * Temporary toasts are separate and are never stored.
 */
class NotificationController extends Controller
{
    /**
     * Icons a notification may use (lucide names). Unknown names fall back to "bell".
     *
     * @var array<int, string>
     */
    public const ICONS = [
        'bell', 'message-square', 'user-plus', 'handshake', 'badge-check', 'circle-x', 'palette', 'refresh-cw',
        'users', 'user-minus', 'gem', 'calendar-clock',
    ];

    /**
     * Usernames of notification actors who currently have Premium.
     *
     * @var array<string, true>
     */
    private array $premiumActors = [];

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'unread' ? 'unread' : 'all';

        $all = $user->notifications()->paginate(20)->withQueryString();
        $unread = $user->unreadNotifications()->paginate(20, ['*'], 'unread_page')->withQueryString();
        $this->rememberPremiumActors($all->getCollection()->merge($unread->getCollection()));

        return view('notifications.index', [
            'tab' => $tab,
            'all' => $all->through(fn (DatabaseNotification $notification) => $this->present($notification, $request)),
            'unread' => $unread->through(fn (DatabaseNotification $notification) => $this->present($notification, $request)),
            'unreadCount' => $unread->total(),
        ]);
    }

    /**
     * Unread count + the latest 8 notifications for the bell dropdown.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        $latest = $user->notifications()->limit(8)->get();
        $this->rememberPremiumActors($latest);

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $latest
                ->map(fn (DatabaseNotification $notification) => $this->present($notification, $request))
                ->values(),
        ]);
    }

    /**
     * Mark one of the signed-in user's notifications as read and continue to its page.
     */
    public function read(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        /** @var DatabaseNotification $model */
        $model = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $model->markAsRead();

        $url = $this->safeUrl($model->data['url'] ?? null, $request);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Marked as read', 'redirect' => $url, 'done' => false]);
        }

        return redirect()->to($url);
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return Respond::success($request, 'All caught up', null, ['unread_count' => 0]);
    }

    /**
     * The fields the bell and the notifications page render. All text is plain text.
     *
     * @return array{id: string, title: string, body: string, url: string, icon: string, actor: array{name: string, username: ?string, avatar: ?string, initials: string}|null, read: bool, time_human: string, time_iso: string}
     */
    protected function present(DatabaseNotification $notification, Request $request): array
    {
        $data = $notification->data;
        $icon = (string) ($data['icon'] ?? 'bell');
        $actor = is_array($data['actor'] ?? null) ? $data['actor'] : null;

        return [
            'id' => $notification->id,
            'title' => (string) ($data['title'] ?? 'Notification'),
            'body' => (string) ($data['body'] ?? ''),
            'url' => $this->safeUrl($data['url'] ?? null, $request),
            'icon' => in_array($icon, self::ICONS, true) ? $icon : 'bell',
            'actor' => $actor ? [
                'name' => (string) ($actor['name'] ?? ''),
                'username' => $actor['username'] ?? null,
                'avatar' => $actor['avatar'] ?? null,
                'initials' => $this->initials((string) ($actor['name'] ?? '')),
                // Looked up live, so the badge disappears from old notifications when Premium ends.
                'premium' => isset($this->premiumActors[(string) ($actor['username'] ?? '')]),
            ] : null,
            'read' => $notification->read_at !== null,
            'time_human' => $notification->created_at?->diffForHumans() ?? '',
            'time_iso' => $notification->created_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * Load which notification actors currently have Premium (one query per page of notifications).
     *
     * @param  iterable<DatabaseNotification>  $notifications
     */
    protected function rememberPremiumActors(iterable $notifications): void
    {
        $usernames = collect($notifications)
            ->map(fn (DatabaseNotification $notification) => $notification->data['actor']['username'] ?? null)
            ->filter(fn ($username) => is_string($username) && $username !== '')
            ->unique()
            ->values();

        if ($usernames->isEmpty()) {
            return;
        }

        User::query()
            ->whereIn('username', $usernames)
            ->where('premium_expires_at', '>', now())
            ->pluck('username')
            ->each(fn (string $username) => $this->premiumActors[$username] = true);
    }

    /**
     * Only follow links that stay on this site.
     */
    protected function safeUrl(mixed $url, Request $request): string
    {
        if (! is_string($url) || $url === '') {
            return route('notifications.index');
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $allowedHosts = array_filter([$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);

        if (in_array($scheme, ['http', 'https'], true) && in_array($host, $allowedHosts, true)) {
            // Return a relative path so links work on whichever host the visitor is using
            // (e.g. APP_URL=localhost while browsing via 127.0.0.1, or a custom domain).
            $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
            $query = parse_url($url, PHP_URL_QUERY);
            $fragment = parse_url($url, PHP_URL_FRAGMENT);

            return $path.($query ? '?'.$query : '').($fragment ? '#'.$fragment : '');
        }

        return route('notifications.index');
    }

    protected function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1)) ?: '?';
    }
}
