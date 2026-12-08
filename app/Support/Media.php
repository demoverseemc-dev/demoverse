<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Resolves stored media paths to URLs.
 *
 * Paths beginning with "images/" are bundled, original demo artwork under
 * public/images (committed to the repository). Every other path lives on the
 * configured uploads disk, or on the disk recorded with the file.
 */
class Media
{
    public static function url(?string $path, ?string $disk = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk($disk ?? config('demoverse.uploads.disk'))->url($path);
    }

    /**
     * Whether a path points at bundled demo artwork rather than a user upload.
     */
    public static function isBundled(?string $path): bool
    {
        return $path !== null && str_starts_with($path, 'images/');
    }
}
