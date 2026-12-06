<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An image sent in a message. Stored on the private disk; only reachable through
 * MessageAttachmentController, which checks that the viewer may see the message.
 */
#[Fillable(['message_id', 'disk', 'storage_path', 'mime_type', 'file_size', 'width', 'height', 'original_filename'])]
class MessageAttachment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function url(): string
    {
        return route('messages.attachments.show', $this);
    }

    public function downloadUrl(): string
    {
        return route('messages.attachments.show', ['attachment' => $this, 'download' => 1]);
    }
}
