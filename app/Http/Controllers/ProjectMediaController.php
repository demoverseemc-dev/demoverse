<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMedia;
use App\Services\ProjectMediaService;
use App\Services\UploadService;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The project gallery editor: add photos, reorder, caption and remove items. Anyone who may edit the
 * project may manage its gallery; the photo limit is the owner's plan.
 */
class ProjectMediaController extends Controller
{
    public function __construct(private ProjectMediaService $media) {}

    public function storePhoto(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'file' => UploadService::imageRules(),
            'caption' => ['nullable', 'string', 'max:200'],
        ], [
            'file.image' => 'Please choose an image file (JPG, PNG, WebP or GIF).',
            'file.mimes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'file.max' => 'That image is too large. The limit is '.round(config('demoverse.uploads.max_kb') / 1024).' MB.',
        ]);

        $item = $this->media->addPhoto($project, $request->user(), $request->file('file'), $data['caption'] ?? null);

        return response()->json([
            'message' => 'Photo added',
            'media' => $item->toClientArray($project->title),
            'usage' => $this->media->photoUsage($project),
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectMedia $media): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongs($project, $media);

        $data = $request->validate(['caption' => ['nullable', 'string', 'max:200']]);
        $this->media->updateCaption($media, $data['caption'] ?? null);

        return Respond::success($request, 'Caption saved', extra: ['media' => $media->fresh()->toClientArray($project->title)]);
    }

    public function reorder(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'order' => ['required', 'array', 'max:500'],
            'order.*' => ['integer', 'distinct'],
        ]);

        $this->media->reorder($project, $data['order']);

        return Respond::success($request, 'Gallery order saved');
    }

    public function destroy(Request $request, Project $project, ProjectMedia $media): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongs($project, $media);

        $this->media->remove($media);

        return Respond::success($request, $media->isVideo() ? 'Video removed' : 'Photo removed', extra: ['usage' => $this->media->photoUsage($project)]);
    }

    private function ensureBelongs(Project $project, ProjectMedia $media): void
    {
        abort_unless($media->project_id === $project->id, 404);
    }
}
