<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Private image storage for messages and group avatars.
 *
 * Files go to the private disk (config demoverse.messaging.attachments.disk, "local" by default) under
 * random UUID names. The extension comes from the detected file content, never from the client's
 * filename, and every file must decode as a real raster image. Nothing here has a public URL: images
 * are streamed by MessageAttachmentController / GroupConversationController after authorization.
 */
class MessageAttachmentService
{
    /**
     * Detected MIME type => stored extension. SVG and anything else is rejected.
     *
     * @var array<string, string>
     */
    public const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Validation rules for one image file.
     *
     * @return array<int, string>
     */
    public static function imageRules(): array
    {
        $config = config('demoverse.messaging.attachments');

        return [
            'file',
            'image',
            'mimes:'.implode(',', $config['mimes']),
            'mimetypes:'.implode(',', array_keys(self::EXTENSIONS)),
            'max:'.$config['max_kb'],
        ];
    }

    public function disk(): string
    {
        return config('demoverse.messaging.attachments.disk');
    }

    /**
     * Store an image for a message and record it.
     */
    public function storeForMessage(UploadedFile $file, Message $message, string $field = 'images'): MessageAttachment
    {
        $image = $this->inspect($file, $field);
        $path = $this->put($file, 'messages/'.$message->conversation_id.'/'.now()->format('Y/m'), $image['extension']);

        return $message->attachments()->create([
            'disk' => $this->disk(),
            'storage_path' => $path,
            'mime_type' => $image['mime'],
            'file_size' => (int) ($file->getSize() ?: 0),
            'width' => $image['width'],
            'height' => $image['height'],
            'original_filename' => $this->safeFilename($file->getClientOriginalName(), $image['extension']),
        ]);
    }

    /**
     * Replace a group's avatar. Returns the new private path.
     */
    public function storeGroupAvatar(UploadedFile $file, Conversation $conversation, string $field = 'avatar'): string
    {
        $image = $this->inspect($file, $field);
        $path = $this->put($file, 'group-avatars', $image['extension']);

        $this->deletePath($conversation->avatar_path);

        return $path;
    }

    public function deletePath(?string $path): void
    {
        if (filled($path)) {
            Storage::disk($this->disk())->delete($path);
        }
    }

    /**
     * Checks the real file content: it must be one of the allowed raster types and decode with sane dimensions.
     *
     * @return array{mime: string, extension: string, width: int, height: int}
     */
    public function inspect(UploadedFile $file, string $field): array
    {
        $mime = (string) $file->getMimeType();
        $info = @getimagesize($file->getRealPath());

        if (! isset(self::EXTENSIONS[$mime]) || $info === false || ($info['mime'] ?? null) !== $mime || $info[0] < 1 || $info[1] < 1) {
            throw ValidationException::withMessages([$field => 'That file is not a valid JPG, PNG, WebP or GIF image.']);
        }

        return ['mime' => $mime, 'extension' => self::EXTENSIONS[$mime], 'width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    protected function put(UploadedFile $file, string $directory, string $extension): string
    {
        $path = $file->storeAs($directory, Str::uuid()->toString().'.'.$extension, ['disk' => $this->disk()]);

        abort_if($path === false, 500, 'The image could not be stored.');

        return $path;
    }

    /**
     * A download name derived from the client's filename: no path, no control or reserved characters,
     * and the extension that matches the real content.
     */
    protected function safeFilename(string $original, string $extension): string
    {
        $stem = pathinfo(str_replace('\\', '/', $original), PATHINFO_FILENAME);
        $stem = preg_replace('/[^\pL\pN _.-]+/u', '', $stem) ?? '';
        $stem = trim(Str::limit(trim($stem, ' .'), 120, ''));

        return ($stem !== '' ? $stem : 'image').'.'.$extension;
    }
}
