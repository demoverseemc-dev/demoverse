<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The member's own Premium controls in Settings. Members can only stop or restart renewal of a period
 * they already paid for; they can never extend, start or alter Premium themselves.
 */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function cancel(Request $request): JsonResponse|RedirectResponse
    {
        $subscription = $this->subscriptions->cancel($request->user());

        if ($subscription === null) {
            return Respond::failure($request, 'There is no active Premium membership to cancel.');
        }

        return Respond::success(
            $request,
            'Premium canceled. You keep every benefit until '.$subscription->expires_at->format('F j, Y').'.',
            route('settings.edit').'#premium',
        );
    }

    public function resume(Request $request): JsonResponse|RedirectResponse
    {
        $subscription = $this->subscriptions->resume($request->user());

        if ($subscription === null) {
            return Respond::failure($request, 'There is no canceled Premium membership to resume.');
        }

        return Respond::success($request, 'Premium resumed', route('settings.edit').'#premium');
    }
}
