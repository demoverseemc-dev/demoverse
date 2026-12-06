<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Support\MessagePresenter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Toggle the viewer's emoji reaction on a message.
 */
class MessageReactionController extends Controller
{
    public function toggle(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->can('view', $conversation), 404);
        abort_unless($conversation->visibleMessagesFor($user)->whereKey($message->id)->exists() && ! $message->isSystem(), 404);
        $this->authorize('react', $conversation);

        $validated = $request->validate([
            'emoji' => ['required', 'string', Rule::in(config('demoverse.messaging.reactions'))],
        ], [
            'emoji.in' => 'That reaction is not available.',
        ]);

        $existing = MessageReaction::query()
            ->where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            try {
                MessageReaction::create(['message_id' => $message->id, 'user_id' => $user->id, 'emoji' => $validated['emoji']]);
            } catch (UniqueConstraintViolationException) {
                // A double tap raced the first request; the reaction already exists.
            }
        }

        return response()->json([
            'message' => null,
            'message_id' => $message->id,
            'reacted' => $existing === null,
            'reactions' => MessagePresenter::reactions($message->reactions()->with('user:id,name')->orderBy('id')->get(), $user),
        ]);
    }
}
