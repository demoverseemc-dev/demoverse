<?php

namespace App\Http\Controllers;

use App\Models\MessageAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams private message images. Only current participants who can see the message get the file;
 * everyone else (including former group members) gets a 404, so attachment ids cannot be probed.
 */
class MessageAttachmentController extends Controller
{
    /**
     * Headers for private images: never cached by shared caches, never sniffed or run as anything else.
     *
     * @return array<string, string>
     */
    public static function privateHeaders(): array
    {
        return [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];
    }

    public function show(Request $request, MessageAttachment $attachment): StreamedResponse
    {
        $user = $request->user();
        $message = $attachment->message;
        $conversation = $message?->conversation;

        abort_unless($conversation !== null && $user->can('view', $conversation), 404);
        abort_unless($conversation->visibleMessagesFor($user)->whereKey($message->id)->exists(), 404);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->storage_path), 404);

        $headers = self::privateHeaders() + ['Content-Type' => $attachment->mime_type];

        if ($request->boolean('download')) {
            return $disk->download($attachment->storage_path, $attachment->original_filename, $headers);
        }

        return $disk->response($attachment->storage_path, $attachment->original_filename, $headers);
    }
}
