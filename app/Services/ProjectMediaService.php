<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Exceptions\PlanLimitExceeded;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Upload;
use App\Models\User;
use App\Support\Entitlements;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Project galleries: photos and videos in the order the team chooses.
 *
 * The photo limit comes from the project owner's plan (config premium.plans.*.photos_per_project) and is
 * checked under a per-project lock, so two uploads at once cannot exceed it. When Premium ends nothing is
 * removed: existing photos stay visible, only new ones are blocked while the gallery is over the Free limit.
 */
class ProjectMediaService
{
    public function __construct(private UploadService $uploads) {}

    /**
     * Store an uploaded photo and add it to the end of the gallery.
     *
     * @throws PlanLimitExceeded
     */
    public function addPhoto(Project $project, User $uploader, UploadedFile $file, ?string $caption = null): ProjectMedia
    {
        return $this->locked($project, function () use ($project, $uploader, $file, $caption) {
            $this->ensurePhotoSlot($project, $uploader);

            $upload = $this->uploads->store($file, 'gallery', $uploader);

            return $this->attach($project, $uploader, MediaType::Image, $upload, null, null, $caption);
        });
    }

    /**
     * Add a checked, stored video (see VideoUploadService::complete) to the end of the gallery.
     */
    public function addVideo(Project $project, User $uploader, Upload $video, ?Upload $thumbnail, int $durationSeconds, ?string $caption = null): ProjectMedia
    {
        return $this->locked($project, fn () => $this->attach($project, $uploader, MediaType::Video, $video, $thumbnail, $durationSeconds, $caption));
    }

    /**
     * How many photos the project's owner may have in one gallery, and how many it has.
     *
     * @return array{used: int, limit: int, premium: bool}
     */
    public function photoUsage(Project $project): array
    {
        $owner = $project->owner;
        $entitlements = Entitlements::for($owner);

        return [
            'used' => $project->media()->where('type', MediaType::Image)->count(),
            'limit' => $entitlements->photosPerProject(),
            'premium' => $entitlements->isPremium(),
        ];
    }

    /**
     * Save a new order. $ids must be exactly the project's media ids.
     *
     * @param  array<int, int|string>  $ids
     */
    public function reorder(Project $project, array $ids): void
    {
        $ids = array_map('intval', array_values($ids));

        $this->locked($project, function () use ($project, $ids) {
            $current = $project->media()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $sorted = $ids;
            sort($sorted);

            if ($sorted !== $current) {
                throw ValidationException::withMessages(['order' => 'The gallery changed in another tab. Reload the page and try again.']);
            }

            DB::transaction(function () use ($project, $ids) {
                foreach ($ids as $position => $id) {
                    ProjectMedia::query()->whereKey($id)->where('project_id', $project->id)->update(['position' => $position]);
                }
            });
        });
    }

    public function updateCaption(ProjectMedia $media, ?string $caption): void
    {
        $media->forceFill(['caption' => filled($caption) ? $caption : null])->save();
    }

    /**
     * Remove one item and its stored files.
     */
    public function remove(ProjectMedia $media): void
    {
        $paths = [$media->path, $media->thumbnail_path];
        $media->delete();

        foreach (array_filter($paths) as $path) {
            $this->uploads->deleteStoredFile($path);
        }
    }

    /**
     * Stored files of every gallery item of these projects (used before deleting projects or accounts).
     *
     * @param  array<int, int>  $projectIds
     * @return array<int, string>
     */
    public function filesOf(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        return ProjectMedia::query()
            ->whereIn('project_id', $projectIds)
            ->get(['path', 'thumbnail_path'])
            ->flatMap(fn (ProjectMedia $media) => [$media->path, $media->thumbnail_path])
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @throws PlanLimitExceeded
     */
    private function ensurePhotoSlot(Project $project, User $uploader): void
    {
        $usage = $this->photoUsage($project);

        if ($usage['used'] < $usage['limit']) {
            return;
        }

        $premiumLimit = (int) config('premium.plans.premium.photos_per_project');
        $message = $usage['premium']
            ? "This gallery is full ({$usage['limit']} photos). Remove a photo to add another."
            : ($project->isOwnedBy($uploader)
                ? "Free galleries hold {$usage['limit']} photos. Remove one, or upgrade to Premium for up to {$premiumLimit} per project."
                : "This gallery is full ({$usage['limit']} photos on the owner's Free plan). Remove a photo to add another.");

        throw new PlanLimitExceeded('photos_per_project', $message, 'file', $uploader);
    }

    private function attach(Project $project, User $uploader, MediaType $type, Upload $upload, ?Upload $thumbnail, ?int $durationSeconds, ?string $caption): ProjectMedia
    {
        $position = (int) ($project->media()->max('position') ?? -1) + 1;

        $media = new ProjectMedia;
        $media->forceFill([
            'project_id' => $project->id,
            'user_id' => $uploader->id,
            'type' => $type,
            'disk' => $upload->disk,
            'path' => $upload->path,
            'thumbnail_path' => $thumbnail?->path,
            'mime' => $upload->mime,
            'size' => $upload->size + ($thumbnail?->size ?? 0),
            'width' => $upload->width ?? $thumbnail?->width,
            'height' => $upload->height ?? $thumbnail?->height,
            'duration_seconds' => $durationSeconds,
            'caption' => filled($caption) ? $caption : null,
            'position' => $position,
        ])->save();

        Upload::query()->whereKey(array_filter([$upload->id, $thumbnail?->id]))->update(['attached_at' => now()]);

        return $media;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function locked(Project $project, Closure $callback): mixed
    {
        try {
            return Cache::lock('projects:media:'.$project->id, 120)->block(15, $callback);
        } catch (LockTimeoutException) {
            abort(429, 'Another upload to this gallery is still finishing. Please try again in a moment.');
        }
    }
}
