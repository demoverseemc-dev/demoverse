<?php

namespace App\Http\Controllers;

use App\Http\Requests\Messaging\StoreGroupRequest;
use App\Http\Requests\Messaging\UpdateGroupRequest;
use App\Models\Conversation;
use App\Models\User;
use App\Services\GroupChatService;
use App\Services\MessageAttachmentService;
use App\Support\MessagePresenter;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Group conversations: create, edit, members, roles, leaving, and the private group avatar.
 *
 * Every action is authorized here through ConversationPolicy. People who are not (or no longer)
 * members get a 404 for anything about the group, so group ids cannot be probed.
 */
class GroupConversationController extends Controller
{
    public function __construct(protected GroupChatService $groups) {}

    /**
     * Create a group and open it.
     */
    public function store(StoreGroupRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $conversation = $this->groups->create(
            $request->user(),
            trim($validated['name']),
            filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            $validated['member_ids'],
            $request->file('avatar'),
        );

        return Respond::success($request, 'Group created', route('messages.show', $conversation), [
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Edit the group's name, description and avatar.
     */
    public function update(UpdateGroupRequest $request, Conversation $conversation, MessageAttachmentService $attachments): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $changes = [
            'name' => trim($validated['name']),
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
        ];

        if ($request->hasFile('avatar')) {
            $changes['avatar_path'] = $attachments->storeGroupAvatar($request->file('avatar'), $conversation);
        } elseif ($request->boolean('remove_avatar') && $conversation->avatar_path) {
            $attachments->deletePath($conversation->avatar_path);
            $changes['avatar_path'] = null;
        }

        $renamed = $changes['name'] !== $conversation->name;
        $conversation->forceFill($changes)->save();

        if ($renamed) {
            $this->groups->systemMessage($conversation, $user, $user->name.' renamed the group to “'.$conversation->name.'”');
        }

        return Respond::success($request, 'Group updated', null, $this->groupPayload($conversation, $user));
    }

    /**
     * Stream the private group avatar to current members.
     */
    public function avatar(Request $request, Conversation $conversation, MessageAttachmentService $attachments): StreamedResponse
    {
        abort_unless($conversation->isGroup() && $request->user()->can('view', $conversation), 404);
        abort_if(blank($conversation->avatar_path) || ! Storage::disk($attachments->disk())->exists($conversation->avatar_path), 404);

        return Storage::disk($attachments->disk())->response($conversation->avatar_path, null, MessageAttachmentController::privateHeaders());
    }

    /**
     * The member list (with the actions the viewer may take).
     */
    public function members(Request $request, Conversation $conversation): JsonResponse
    {
        $this->ensureMember($request->user(), $conversation);

        return response()->json($this->groupPayload($conversation, $request->user()));
    }

    /**
     * Add people to the group.
     */
    public function addMembers(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->ensureMember($user, $conversation);
        $this->authorize('addMembers', $conversation);

        $max = $this->groups->maxMembers();
        $validated = $request->validate([
            'member_ids' => ['required', 'array', 'min:1', 'max:'.$max],
            'member_ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'member_ids.required' => 'Choose at least one person.',
            'member_ids.min' => 'Choose at least one person.',
            'member_ids.*.distinct' => 'Each person can only be added once.',
        ]);

        $added = $this->groups->addMembers($conversation, $user, $validated['member_ids']);
        $label = $added->count() === 1 ? $added->first()->name.' was added' : $added->count().' people were added';

        return Respond::success($request, $label, null, $this->groupPayload($conversation, $user));
    }

    /**
     * Remove a member (owner: anyone; admins: ordinary members).
     */
    public function removeMember(Request $request, Conversation $conversation, User $user): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        $this->ensureMember($actor, $conversation);
        $this->authorize('removeMember', [$conversation, $user]);

        $this->groups->removeMember($conversation, $actor, $user);

        return Respond::success($request, $user->name.' was removed', null, $this->groupPayload($conversation, $actor));
    }

    /**
     * Promote a member to admin, or demote an admin (owner only).
     */
    public function changeRole(Request $request, Conversation $conversation, User $user): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        $this->ensureMember($actor, $conversation);
        $this->authorize('changeRole', [$conversation, $user]);

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([Conversation::ROLE_ADMIN, Conversation::ROLE_MEMBER])],
        ]);

        $this->groups->changeRole($conversation, $actor, $user, $validated['role']);
        $message = $validated['role'] === Conversation::ROLE_ADMIN ? $user->name.' is now an admin' : $user->name.' is no longer an admin';

        return Respond::success($request, $message, null, $this->groupPayload($conversation, $actor));
    }

    /**
     * Leave the group. Access ends immediately; an owner hands the group over first.
     */
    public function leave(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->ensureMember($user, $conversation);
        $this->authorize('leave', $conversation);

        $name = $conversation->name;
        $this->groups->leave($conversation, $user);

        return Respond::success($request, 'You left '.$name, route('messages.index'));
    }

    protected function ensureMember(User $user, Conversation $conversation): void
    {
        abort_unless($conversation->isGroup() && $user->can('view', $conversation), 404);
    }

    /**
     * @return array{group: array<string, mixed>}
     */
    protected function groupPayload(Conversation $conversation, User $viewer): array
    {
        $conversation->refresh();

        return ['group' => [
            'name' => $conversation->name,
            'description' => $conversation->description,
            'avatar' => $conversation->avatarUrl(),
            'initials' => $conversation->initials(),
            'my_role' => $conversation->roleOf($viewer),
            'members_version' => MessagePresenter::membersVersion($conversation),
            'members' => MessagePresenter::members($conversation, $viewer),
        ]];
    }
}
