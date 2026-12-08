<?php

namespace App\Services;

use App\Exceptions\PlanLimitExceeded;
use App\Models\Upload;
use App\Models\User;
use App\Support\Entitlements;
use App\Support\Media;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Two-step image uploads:
 *  1. The browser POSTs the file to uploads.store (real XHR progress) and receives an upload id.
 *  2. The form submits that id; the controller calls claim() to verify ownership/kind and get the path.
 *
 * Every stored file gets an Upload row (its size counts towards the owner's plan storage). Project gallery
 * photos and videos are stored through the same quota check (see ProjectMediaService / VideoUploadService).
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
     *
     * The storage quota check and the upload record are made under a per-user lock, so parallel uploads
     * cannot each see "enough space" and together go over the plan's allowance.
     *
     * @throws PlanLimitExceeded when the file does not fit in the user's remaining storage, or the kind is
     *                           Premium-only (animated avatar / banner) and the user is on the Free plan
     */
    public function store(UploadedFile $file, string $kind, User $user): Upload
    {
        $kindConfig = config("demoverse.uploads.kinds.$kind");
        abort_if($kindConfig === null, 422, 'Unknown upload kind.');

        $this->ensureKindAllowed($kind, $kindConfig, $user);

        $size = (int) ($file->getSize() ?: 0);

        return $this->withinQuota($user, $size, function () use ($file, $kind, $kindConfig, $user, $size) {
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
                'size' => $size,
                'width' => $dimensions[0],
                'height' => $dimensions[1],
            ]);
        });
    }

    /**
     * Move a checked local file (e.g. an assembled video) to the uploads disk and record it, within quota.
     *
     * @throws PlanLimitExceeded when it does not fit in the user's remaining storage
     */
    public function storeLocalFile(string $localPath, string $kind, string $directory, string $extension, string $mime, User $user, string $originalName): Upload
    {
        $size = (int) (@filesize($localPath) ?: 0);

        return $this->withinQuota($user, $size, function () use ($localPath, $kind, $directory, $extension, $mime, $user, $originalName, $size) {
            $disk = config('demoverse.uploads.disk');
            $path = Storage::disk($disk)->putFileAs(
                $directory.'/'.now()->format('Y/m'),
                new File($localPath),
                Str::uuid()->toString().'.'.$extension,
            );

            abort_if($path === false, 500, 'The file could not be saved. Please try again.');

            return Upload::create([
                'user_id' => $user->id,
                'kind' => $kind,
                'disk' => $disk,
                'path' => $path,
                'original_name' => Str::limit($originalName, 180, ''),
                'mime' => $mime,
                'size' => $size,
            ]);
        });
    }

    /**
     * Run $store only if $size bytes fit in the user's remaining storage, holding the user's quota lock.
     *
     * @template T
     *
     * @param  Closure(): T  $store
     * @return T
     *
     * @throws PlanLimitExceeded
     */
    public function withinQuota(User $user, int $size, Closure $store): mixed
    {
        try {
            return Cache::lock('uploads:quota:'.$user->id, 120)->block(15, function () use ($user, $size, $store) {
                $entitlements = Entitlements::for($user);

                if ($size > $entitlements->storageRemaining()) {
                    throw new PlanLimitExceeded('storage', $this->quotaMessage($entitlements, $size), 'file', $user);
                }

                return $store();
            });
        } catch (LockTimeoutException) {
            abort(429, 'Another upload is still finishing. Please try again in a moment.');
        }
    }

    /**
     * Premium-only kinds (e.g. animated avatars) need the matching plan feature.
     *
     * @param  array<string, mixed>  $kindConfig
     */
    private function ensureKindAllowed(string $kind, array $kindConfig, User $user): void
    {
        $feature = $kindConfig['premium'] ?? null;

        if (is_string($feature) && ! Entitlements::for($user)->allows($feature)) {
            $what = $kind === 'avatar_animated' ? 'Animated profile pictures' : 'Animated banners';

            throw new PlanLimitExceeded($feature, "{$what} are a Premium feature. Upgrade to Premium to use one.", 'file', $user);
        }
    }

    public function quotaMessage(Entitlements $entitlements, int $size): string
    {
        $used = Entitlements::bytes($entitlements->storageUsed());
        $limit = Entitlements::bytes($entitlements->storageLimit());

        if ($entitlements->storageRemaining() === 0) {
            return $entitlements->isPremium()
                ? "Your storage is full ({$used} of {$limit}). Remove some files to upload more."
                : "Your storage is full ({$used} of {$limit}). Remove some files, or upgrade to Premium for ".Entitlements::premiumStorageLabel().'.';
        }

        $needed = Entitlements::bytes($size);
        $left = Entitlements::bytes($entitlements->storageRemaining());

        return $entitlements->isPremium()
            ? "This file needs {$needed}, but only {$left} of storage is left."
            : "This file needs {$needed}, but only {$left} of your free {$limit} is left. Upgrade to Premium for ".Entitlements::premiumStorageLabel().'.';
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
     * Delete a previously stored file (from the disk it was saved on), ignoring bundled demo artwork.
     */
    public function deleteStoredFile(?string $path): void
    {
        if ($path === null || $path === '' || Media::isBundled($path)) {
            return;
        }

        $records = Upload::where('path', $path)->get();
        $disks = $records->pluck('disk')->push(config('demoverse.uploads.disk'))->filter()->unique();

        foreach ($disks as $disk) {
            Storage::disk($disk)->delete($path);
        }

        Upload::whereKey($records->modelKeys())->delete();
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
