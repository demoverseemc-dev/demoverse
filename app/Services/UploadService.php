<?php

namespace App\Services;

use App\Models\Upload;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Two-step image uploads:
 *  1. The browser POSTs the file to uploads.store (real XHR progress) and receives an upload id.
 *  2. The form submits that id; the controller calls claim() to verify ownership/kind and get the path.
 */
class UploadService
{
    /**
     * Validation rules for an uploaded image file.
     *
     * @return array<int, string>
     */
    public static function imageRules(): array
    {
        return [
            'required',
            'file',
            'image',
            'mimes:'.implode(',', config('demoverse.uploads.mimes')),
            'max:'.config('demoverse.uploads.max_kb'),
        ];
    }

    /**
     * Store an already-validated image and record it as an unattached upload.
     */
    public function store(UploadedFile $file, string $kind, User $user): Upload
    {
        $kindConfig = config("demoverse.uploads.kinds.$kind");
        abort_if($kindConfig === null, 422, 'Unknown upload kind.');

        $disk = config('demoverse.uploads.disk');
        $extension = strtolower($file->guessExtension() ?: $file->extension() ?: 'jpg');
        $directory = $kindConfig['dir'].'/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;

        $path = $file->storeAs($directory, $filename, ['disk' => $disk]);

        $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];

        return Upload::create([
            'user_id' => $user->id,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'width' => $dimensions[0],
            'height' => $dimensions[1],
        ]);
    }

    /**
     * Claim an upload for use in a model. Returns null when the id is empty.
     * Aborts with 422 if the upload does not belong to the user or is the wrong kind.
     */
    public function claim(?string $uploadId, string $kind, User $user): ?Upload
    {
        if (blank($uploadId)) {
            return null;
        }

        $upload = Upload::query()
            ->whereKey($uploadId)
            ->where('user_id', $user->id)
            ->where('kind', $kind)
            ->first();

        abort_if($upload === null, 422, 'That upload could not be found. Please upload the image again.');

        $upload->forceFill(['attached_at' => now()])->save();

        return $upload;
    }

    /**
     * Delete a previously stored file, ignoring bundled demo artwork.
     */
    public function deleteStoredFile(?string $path): void
    {
        if ($path === null || Media::isBundled($path)) {
            return;
        }

        Storage::disk(config('demoverse.uploads.disk'))->delete($path);
        Upload::where('path', $path)->delete();
    }

    /**
     * Remove uploads that were never attached to anything.
     */
    public function pruneUnattached(int $olderThanHours = 24): int
    {
        $count = 0;

        Upload::query()
            ->whereNull('attached_at')
            ->where('created_at', '<', now()->subHours($olderThanHours))
            ->each(function (Upload $upload) use (&$count) {
                Storage::disk($upload->disk)->delete($upload->path);
                $upload->delete();
                $count++;
            });

        return $count;
    }
}
