<?php

namespace App\Exceptions;

use App\Models\User;
use App\Support\Entitlements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A plan limit stopped an action (storage quota, pinned projects, ...).
 *
 * JSON callers get a 422 shaped like a validation error plus a "plan_limit" block that the browser uses to
 * open the upgrade dialog; classic form posts are redirected back with the message as an error toast.
 */
class PlanLimitExceeded extends RuntimeException
{
    public function __construct(
        public readonly string $limit,
        string $message,
        public readonly string $field = 'file',
        public readonly ?User $user = null,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $isPremium = Entitlements::for($this->user ?? $request->user())->isPremium();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'errors' => [$this->field => [$this->getMessage()]],
                'plan_limit' => [
                    'key' => $this->limit,
                    'premium' => $isPremium,
                    'upgrade_url' => route('premium.show'),
                ],
            ], 422);
        }

        return redirect()->back()->withInput()->with('error', $this->getMessage());
    }
}
