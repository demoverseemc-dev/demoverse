<?php

namespace App\Http\Responses;

use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Base for Fortify account-settings responses. AJAX callers (the Settings page's
 * <form data-dv-ajax>) receive {message, redirect, status} so the success toast plays;
 * classic form posts go back with Fortify's status key, which the layout turns into a toast.
 */
abstract class MessageResponse
{
    /**
     * The Fortify status key (e.g. "password-updated").
     */
    abstract protected function status(): string;

    /**
     * The human-readable confirmation shown to the user.
     */
    abstract protected function message(): string;

    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return Respond::success($request, $this->message(), null, ['status' => $this->status()]);
        }

        return back()->with('status', $this->status());
    }
}
