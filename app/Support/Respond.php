<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * One response helper for both AJAX (<form data-dv-ajax>, data-dv-action buttons) and
 * classic form posts. JSON callers get {message, redirect, ...extra}; others get a redirect
 * with a flash message that the layout turns into a toast.
 */
class Respond
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public static function success(Request $request, string $message, ?string $redirect = null, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => $redirect] + $extra);
        }

        return ($redirect ? redirect()->to($redirect) : redirect()->back())->with('success', $message);
    }

    /**
     * A failure that is not a validation error (e.g. a business rule).
     *
     * @param  array<string, mixed>  $extra
     */
    public static function failure(Request $request, string $message, int $status = 422, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $extra, $status);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
