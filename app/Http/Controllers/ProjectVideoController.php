<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectMediaService;
use App\Services\VideoUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Chunked video uploads into a project gallery (see App\Services\VideoUploadService).
 */
class ProjectVideoController extends Controller
{
    public function __construct(private VideoUploadService $videos) {}

    public function start(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'string', 'max:100'],
        ]);

        return response()->json($this->videos->start($project, $request->user(), $data['name'], (int) $data['size'], $data['type']), 201);
    }

    /**
     * The chunk is the raw request body; ?offset= says where it belongs.
     */
    public function chunk(Request $request, Project $project, string $upload): JsonResponse
    {
        $this->authorize('update', $project);

        $offset = filter_var($request->query('offset'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        abort_if($offset === false, 422, 'Missing upload offset.');

        return response()->json($this->videos->append($project, $request->user(), $upload, $offset, $request->getContent()));
    }

    public function complete(Request $request, Project $project, string $upload, ProjectMediaService $media): JsonResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'thumbnail_upload_id' => ['nullable', 'string', 'max:64'],
            'caption' => ['nullable', 'string', 'max:200'],
        ]);

        $item = $this->videos->complete($project, $request->user(), $upload, $data['thumbnail_upload_id'] ?? null, $data['caption'] ?? null);

        return response()->json([
            'message' => 'Video added',
            'media' => $item->toClientArray($project->title),
            'usage' => $media->photoUsage($project),
        ], 201);
    }

    public function cancel(Request $request, Project $project, string $upload): JsonResponse
    {
        $this->authorize('update', $project);

        $this->videos->cancel($project, $request->user(), $upload);

        return response()->json(['message' => 'Upload canceled']);
    }
}
