<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\StoreUploadRequest;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;

class UploadController extends Controller
{
    /**
     * Store an image ahead of a form submission and return its id for the form to claim.
     */
    public function store(StoreUploadRequest $request, UploadService $uploads): JsonResponse
    {
        $upload = $uploads->store($request->file('file'), $request->string('kind')->toString(), $request->user());

        return response()->json([
            'id' => $upload->id,
            'url' => $upload->url(),
        ], 201);
    }
}
