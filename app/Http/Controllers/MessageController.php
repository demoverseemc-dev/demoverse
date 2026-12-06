<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use App\Notifications\NewMessage;
use App\Services\GroupChatService;
use App\Services\MessageAttachmentService;
use App\Support\MessagePresenter;
use App\Support\Respond;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Direct and group messages. Updates arrive by polling JSON endpoints; no websocket server is needed.
 * (Each endpoint returns the same presented arrays a broadcast event could carry later.)
 */
class MessageController extends Controller
{
    /**
     * How many messages a conversation shows per "page" of history.
     */
    public const HISTORY_SIZE = 50;

    /**
     * How many recent messages a poll refreshes reactions for.
     */
    public const REACTION_WINDOW = 200;

    /**
     * Inbox: the conversation list (and, on desktop, an empty conversation pane).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('messages.index', [
            'conversations' => $this->conversationList($user),
            'unreadTotal' => Conversation::unreadCountFor($user),
        ]);
    }

    /**
     * Find or create the conversation with another user and open it.
     */
    public function start(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $viewer = $request->user();

        if ($viewer->cannot('message', $user)) {
            $message = match (true) {
                $viewer->is($user) => "You can't start a conversation with yourself.",
                ! $viewer->hasVerifiedEmail() => 'Verify your email address before sending messages.',
                default => "{$user->name} only accepts messages from people they follow.",
            };

            return Respond::failure($request, $message, 403);
        }

        $url = route('messages.show', Conversation::between($viewer, $user));

        if ($request->expectsJson()) {
            return response()->json(['message' => null, 'redirect' => $url]);
        }

        return redirect()->to($url);
    }

    /**
     * One conversation (plus the conversation list on desktop). Opening it marks it as read.
     */
    public function show(Request $request, Conversation $conversation, GroupChatService $groups): View
    {
        $user = $request->user();
        abort_unless($user->can('view', $conversation), 404);

        if ($conversation->isGroup()) {
            $groups->ensureOwner($conversation);
        }

        $this->markRead($conversation, $user);

        $conversation->load('participants.profile');
        $other = $conversation->isDirect() ? $conversation->otherParticipant($user) : null;

        $before = $request->integer('before') ?: null;
        $messages = $this->history($conversation->visibleMessagesFor($user), $before);

        $hasEarlier = $messages->isNotEmpty()
            && $conversation->visibleMessagesFor($user)->where('id', '<', $messages->first()->id)->exists();

        return view('messages.show', [
            'conversation' => $conversation,
            'other' => $other,
            'messages' => $messages->map(fn (Message $message) => MessagePresenter::message($message, $user, $conversation)),
            'hasEarlier' => $hasEarlier,
            'earliestId' => $messages->first()?->id,
            'anchorId' => $before,
            'lastId' => (int) ($messages->last()?->id ?? 0),
            'conversations' => $this->conversationList($user, $conversation),
            'unreadTotal' => Conversation::unreadCountFor($user),
            'canViewProfile' => $other !== null && $user->can('view', $other),
            'canSend' => $user->can('send', $conversation) && ($conversation->isGroup() || $other !== null),
            'members' => $conversation->isGroup() ? MessagePresenter::members($conversation, $user) : [],
            'membersVersion' => $conversation->isGroup() ? MessagePresenter::membersVersion($conversation) : null,
            'myRole' => $conversation->roleOf($user),
        ]);
    }

    /**
     * Send a message: text, up to four images, or both. Each recipient is notified at most once per
     * unread conversation, and never while they have it open.
     */
    public function store(Request $request, Conversation $conversation, MessageAttachmentService $attachments): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('view', $conversation), 404);
        $this->authorize('send', $conversation);

        $maxImages = (int) config('demoverse.messaging.attachments.max_per_message', 4);
        $maxMb = round(config('demoverse.messaging.attachments.max_kb') / 1024);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000', 'required_without:images'],
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['required', ...MessageAttachmentService::imageRules()],
        ], [
            'body.required_without' => 'Write a message before sending.',
            'body.max' => 'Messages can be up to 2,000 characters.',
            'images.max' => "You can send up to {$maxImages} images at once.",
            'images.*.image' => 'Please choose an image file (JPG, PNG, WebP or GIF).',
            'images.*.mimes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'images.*.mimetypes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'images.*.max' => "Each image can be up to {$maxMb} MB.",
            'images.*.uploaded' => "That image could not be uploaded. Each image can be up to {$maxMb} MB.",
        ]);

        $conversation->load('members.settings');
        $recipients = $conversation->members->reject(fn (User $member) => $member->is($user))->values();

        if ($conversation->isDirect() && $recipients->isEmpty()) {
            return Respond::failure($request, 'This person is no longer on '.config('demoverse.brand').'.', 422);
        }

        $files = $request->file('images', []);
        $stored = [];

        try {
            $message = DB::transaction(function () use ($conversation, $user, $validated, $files, $attachments, &$stored) {
                $message = $conversation->messages()->create([
                    'user_id' => $user->id,
                    'body' => trim((string) ($validated['body'] ?? '')),
                ]);

                foreach ($files as $index => $file) {
                    $stored[] = $attachments->storeForMessage($file, $message, "images.{$index}")->storage_path;
                }

                $conversation->update(['last_message_at' => $message->created_at]);
                $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => $message->created_at]);

                return $message;
            });
        } catch (Throwable $exception) {
            foreach ($stored as $path) {
                Storage::disk($attachments->disk())->delete($path);
            }

            throw $exception;
        }

        $message->setRelation('user', $user);
        $message->setRelation('conversation', $conversation);
        $message->load('attachments');
        $message->setRelation('reactions', new Collection);

        foreach ($recipients as $recipient) {
            if ($this->shouldNotify($recipient, $conversation)) {
                $recipient->notify(new NewMessage($message));
            }
        }

        if (! $request->expectsJson()) {
            return redirect()->route('messages.show', $conversation);
        }

        return response()->json([
            'message' => 'Message sent',
            'redirect' => null,
            'done' => true,
            'item' => MessagePresenter::message($message, $user, $conversation),
        ]);
    }

    /**
     * Messages newer than ?after=<id> (max 50), plus everything else the open chat keeps current:
     * reactions of recent messages (?from=<id>), the member list of a group when it changed
     * (?members=<version>), and — with ?since=<iso time> — the inbox rows that changed.
     * Polling also marks the conversation as read.
     */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('view', $conversation), 404);

        $validated = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'from' => ['nullable', 'integer', 'min:0'],
            'members' => ['nullable', 'string', 'max:32'],
            'since' => ['nullable', 'date'],
        ]);

        $items = $conversation->visibleMessagesFor($user)
            ->with(['user.profile', 'attachments', 'reactions.user:id,name'])
            ->where('id', '>', (int) ($validated['after'] ?? 0))
            ->orderBy('id')
            ->limit(self::HISTORY_SIZE)
            ->get();

        $this->markRead($conversation, $user);

        $response = [
            'items' => $items->map(fn (Message $message) => MessagePresenter::message($message, $user, $conversation))->values(),
            'last_id' => $items->last()?->id,
            'unread_total' => Conversation::unreadCountFor($user),
            'reactions' => $this->reactionsSince($conversation, $user, (int) ($validated['from'] ?? 0)),
        ];

        if ($conversation->isGroup()) {
            $version = MessagePresenter::membersVersion($conversation);
            $response['group'] = [
                'members_version' => $version,
                'my_role' => $conversation->roleOf($user),
                'name' => $conversation->name,
                'description' => $conversation->description,
                'avatar' => $conversation->avatarUrl(),
            ];

            if (($validated['members'] ?? null) !== $version) {
                $response['group']['members'] = MessagePresenter::members($conversation, $user);
            }
        }

        if (isset($validated['since'])) {
            $response['inbox'] = $this->inboxChanges($user, Carbon::parse($validated['since']));
        }

        return response()->json($response);
    }

    /**
     * Inbox rows that changed since ?since=<iso time>, for the conversation list when no chat is open.
     */
    public function inbox(Request $request): JsonResponse
    {
        $validated = $request->validate(['since' => ['required', 'date']]);
        $user = $request->user();

        return response()->json($this->inboxChanges($user, Carbon::parse($validated['since'])) + [
            'unread_total' => Conversation::unreadCountFor($user),
        ]);
    }

    /**
     * People the viewer can message or add to a group, by name or @username.
     * With ?conversation=<id> (a group the viewer manages), current members are left out.
     */
    public function people(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'conversation' => ['nullable', 'integer'],
        ]);

        $viewer = $request->user();
        $term = ltrim(trim((string) ($validated['q'] ?? '')), '@');
        $exclude = [$viewer->id];

        if (isset($validated['conversation'])) {
            $group = Conversation::query()->groups()->find($validated['conversation']);
            abort_unless($group !== null && $viewer->can('addMembers', $group), 404);
            $exclude = array_merge($exclude, $group->members()->pluck('users.id')->all());
        }

        if (mb_strlen($term) < 1) {
            return response()->json(['items' => []]);
        }

        $people = User::query()
            ->discoverable()
            ->with(['profile', 'settings'])
            ->whereNotIn('users.id', $exclude)
            ->where(fn (Builder $query) => $query->whereContains('name', $term)->orWhereContains('username', $term))
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->filter(fn (User $person) => $viewer->can('message', $person))
            ->take(8)
            ->map(fn (User $person) => MessagePresenter::person($person) + [
                'start_url' => route('messages.start', $person),
            ])
            ->values();

        return response()->json(['items' => $people]);
    }

    /**
     * The latest messages, or — with ?before=<id> — everything from 50 messages before that id onwards,
     * so "Load earlier messages" grows the history without losing the newest messages.
     *
     * @param  HasMany<Message, Conversation>  $visible
     * @return Collection<int, Message>
     */
    protected function history(HasMany $visible, ?int $before): Collection
    {
        $eager = ['user.profile', 'attachments', 'reactions.user:id,name'];

        if ($before === null) {
            return (clone $visible)->with($eager)
                ->orderByDesc('id')
                ->limit(self::HISTORY_SIZE)
                ->get()
                ->reverse()
                ->values();
        }

        $floor = (clone $visible)
            ->where('id', '<', $before)
            ->orderByDesc('id')
            ->limit(self::HISTORY_SIZE)
            ->pluck('id')
            ->last() ?? $before;

        return (clone $visible)->with($eager)
            ->where('id', '>=', $floor)
            ->orderBy('id')
            ->get();
    }

    /**
     * Current reaction summaries for the visible messages from id $from onwards (bounded window),
     * keyed by message id. Messages without reactions are omitted.
     *
     * @return array<int, list<array{emoji: string, count: int, mine: bool, names: list<string>}>>
     */
    protected function reactionsSince(Conversation $conversation, User $user, int $from): array
    {
        $floor = (int) $conversation->visibleMessagesFor($user)
            ->orderByDesc('id')
            ->skip(self::REACTION_WINDOW - 1)
            ->value('id');

        $ids = $conversation->visibleMessagesFor($user)
            ->where('id', '>=', max($from, $floor))
            ->pluck('id');

        return MessageReaction::query()
            ->with('user:id,name')
            ->whereIn('message_id', $ids)
            ->orderBy('id')
            ->get()
            ->groupBy('message_id')
            ->map(fn ($reactions) => MessagePresenter::reactions($reactions, $user))
            ->all();
    }

    /**
     * @return array{rows: list<array<string, mixed>>, removed: list<int>, server_time: string}
     */
    protected function inboxChanges(User $user, Carbon $since): array
    {
        $now = now();

        $rows = $this->conversationList($user, null, $since)
            ->map(fn (Conversation $conversation) => MessagePresenter::conversationRow($conversation, $user))
            ->values()
            ->all();

        $removed = DB::table('conversation_participants')
            ->where('user_id', $user->id)
            ->whereNotNull('left_at')
            ->where('left_at', '>', $since)
            ->pluck('conversation_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return ['rows' => $rows, 'removed' => $removed, 'server_time' => $now->toIso8601String()];
    }

    /**
     * The signed-in user's conversations, newest activity first, with unread counts.
     *
     * Direct conversations without messages are hidden unless they are the one being viewed.
     *
     * @return Collection<int, Conversation>
     */
    protected function conversationList(User $user, ?Conversation $active = null, ?Carbon $changedSince = null): Collection
    {
        return $user->conversations()
            ->where(function (Builder $query) use ($active) {
                $query->whereHas('messages')->orWhere('conversations.type', Conversation::TYPE_GROUP);

                if ($active !== null) {
                    $query->orWhere('conversations.id', $active->id);
                }
            })
            ->when($changedSince, fn (Builder $query) => $query->where('conversations.last_message_at', '>', $changedSince))
            ->with(['participants.profile', 'latestMessage.user'])
            ->withCount(['messages as unread_count' => function (Builder $query) use ($user) {
                $query->where('messages.user_id', '!=', $user->id)
                    ->where('messages.kind', '!=', Message::KIND_SYSTEM)
                    ->where(function (Builder $query) {
                        $query->whereNull('conversation_participants.joined_at')
                            ->orWhereColumn('messages.created_at', '>=', 'conversation_participants.joined_at');
                    })
                    ->where(function (Builder $query) {
                        $query->whereNull('conversation_participants.last_read_at')
                            ->orWhereColumn('messages.created_at', '>', 'conversation_participants.last_read_at');
                    });
            }])
            ->orderByDesc('conversations.last_message_at')
            ->orderByDesc('conversations.id')
            ->limit(100)
            ->get();
    }

    /**
     * Mark the conversation (and its pending "new message" notification) as read for the user.
     */
    protected function markRead(Conversation $conversation, User $user): void
    {
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        $user->unreadNotifications()
            ->where('type', NewMessage::class)
            ->whereIn('data->url', $this->conversationUrls($conversation))
            ->update(['read_at' => now()]);
    }

    /**
     * Stored notification links for a conversation: relative (current) and absolute (older rows).
     *
     * @return array<int, string>
     */
    protected function conversationUrls(Conversation $conversation): array
    {
        return [route('messages.show', $conversation, false), route('messages.show', $conversation)];
    }

    /**
     * Notify only when it is new information: not while the recipient already has an unread
     * "new message" notification for this conversation, and not while they have it open
     * (their chat polled within the last few polling intervals).
     */
    protected function shouldNotify(User $recipient, Conversation $conversation): bool
    {
        $lastRead = $recipient->pivot?->last_read_at;
        $activeWindow = (int) ceil(config('demoverse.polling.messages_ms', 4000) * 3 / 1000);

        if ($lastRead !== null && Carbon::parse($lastRead)->greaterThanOrEqualTo(now()->subSeconds($activeWindow))) {
            return false;
        }

        return ! $recipient->unreadNotifications()
            ->where('type', NewMessage::class)
            ->whereIn('data->url', $this->conversationUrls($conversation))
            ->exists();
    }
}
