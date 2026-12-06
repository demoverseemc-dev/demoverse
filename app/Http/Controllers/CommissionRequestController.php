<?php

namespace App\Http\Controllers;

use App\Enums\CommissionRequestStatus;
use App\Http\Requests\CommissionFeedbackRequest;
use App\Http\Requests\StoreCommissionRequestRequest;
use App\Http\Requests\UpdateCommissionRequestStatusRequest;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Notifications\CommissionRequested;
use App\Notifications\CommissionStatusUpdated;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionRequestController extends Controller
{
    /**
     * Send a commission request to the offering's artist.
     */
    public function store(StoreCommissionRequestRequest $request, CommissionOffering $offering): JsonResponse|RedirectResponse
    {
        $client = $request->user();

        if ($offering->requests()->active()->where('client_id', $client->id)->exists()) {
            return Respond::failure($request, 'You already have an active request for this commission.');
        }

        $data = $request->validated();

        $commissionRequest = $offering->requests()->create([
            'client_id' => $client->id,
            'artist_id' => $offering->user_id,
            'brief' => $data['brief'],
            'budget_cents' => filled($data['budget'] ?? null) ? (int) $data['budget'] * 100 : null,
            'deadline' => $data['deadline'] ?? null,
            'options' => array_values(array_unique($data['options'] ?? [])) ?: null,
            'status' => CommissionRequestStatus::Pending,
        ]);

        $commissionRequest->setRelation('client', $client)->setRelation('offering', $offering);
        $offering->artist->notify(new CommissionRequested($commissionRequest));

        return Respond::success($request, 'Commission request sent', route('commission-requests.show', $commissionRequest));
    }

    /**
     * Only the client and the artist can see a request; everyone else gets a 404.
     */
    public function show(Request $request, CommissionRequest $commissionRequest): View
    {
        abort_unless($request->user()->can('view', $commissionRequest), 404);

        $commissionRequest->load(['offering.category', 'client.profile', 'artist.profile']);

        $user = $request->user();
        $isArtist = $user->id === $commissionRequest->artist_id;

        return view('commission-requests.show', [
            'commissionRequest' => $commissionRequest,
            'offering' => $commissionRequest->offering,
            'isArtist' => $isArtist,
            'otherParty' => $isArtist ? $commissionRequest->client : $commissionRequest->artist,
            'transitions' => $commissionRequest->allowedTransitionsFor($user),
        ]);
    }

    /**
     * Move the request along its lifecycle (see CommissionRequest::TRANSITIONS).
     */
    public function update(UpdateCommissionRequestStatusRequest $request, CommissionRequest $commissionRequest): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $status = CommissionRequestStatus::from($request->validated('status'));

        if (! $commissionRequest->canTransitionTo($user, $status)) {
            return Respond::failure($request, "This request can't be marked as ".strtolower($status->label()).' right now.', 403);
        }

        $isArtist = $user->id === $commissionRequest->artist_id;

        $commissionRequest->status = $status;
        $commissionRequest->status_changed_at = now();

        if ($isArtist && filled($request->validated('artist_note'))) {
            $commissionRequest->artist_note = $request->validated('artist_note');
        }

        $commissionRequest->save();

        $commissionRequest->load(['offering', 'client.settings', 'artist.settings']);
        $recipient = $isArtist ? $commissionRequest->client : $commissionRequest->artist;
        $recipient->notify(new CommissionStatusUpdated($commissionRequest, $user));

        $message = match ($status) {
            CommissionRequestStatus::Accepted => 'Request accepted',
            CommissionRequestStatus::Rejected => 'Request declined',
            CommissionRequestStatus::InProgress => 'Work started',
            CommissionRequestStatus::Completed => 'Commission marked as completed',
            CommissionRequestStatus::Cancelled => 'Commission cancelled',
            default => 'Status updated',
        };

        return Respond::success($request, $message, route('commission-requests.show', $commissionRequest));
    }

    /**
     * Private experience feedback from the client (never aggregated or shown publicly).
     */
    public function feedback(CommissionFeedbackRequest $request, CommissionRequest $commissionRequest): JsonResponse|RedirectResponse
    {
        $commissionRequest->update([
            'client_rating' => (int) $request->validated('client_rating'),
            'client_feedback' => $request->validated('client_feedback'),
        ]);

        return Respond::success($request, 'Thanks for your feedback', route('commission-requests.show', $commissionRequest));
    }
}
