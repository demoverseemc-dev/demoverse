<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Respond;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavedProjectController extends Controller
{
    /**
     * Bookmark or un-bookmark a project the user can see.
     */
    public function toggle(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        abort_unless(Gate::allows('view', $project), 404);

        $result = $request->user()->savedProjects()->toggle([
            $project->id => ['created_at' => now()],
        ]);

        $saved = $result['attached'] !== [];

        return Respond::success($request, $saved ? 'Project saved' : 'Removed from saved', null, ['saved' => $saved]);
    }

    /**
     * Saved projects that the user can still open.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $projects = $user->savedProjects()
            ->viewableBy($user)
            ->with(['category', 'owner.profile', 'skills'])
            ->withCount('members')
            ->withExists(['savedBy as is_saved' => fn (Builder $saved) => $saved->whereKey($user->id)])
            ->paginate(12)
            ->withQueryString();

        return view('saved.index', ['projects' => $projects]);
    }
}
