<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Members apply for a verification badge from Settings → Verification. Applying is free and open to every
 * plan; only administrators decide.
 */
class VerificationRequestController extends Controller
{
    public function __construct(private VerificationService $verification) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge(['links' => array_values(array_filter((array) $request->input('links', []), fn ($link) => filled($link)))]);

        $data = $request->validate([
            'type' => ['required', Rule::enum(VerificationType::class)],
            'display_name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => ['required', 'string', 'min:2', 'max:80'],
            'reason' => ['required', 'string', 'min:30', 'max:2000'],
            'links' => ['required', 'array', 'min:1', 'max:5'],
            'links.*' => ['url:http,https', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'confirm' => ['accepted'],
        ], [
            'type.required' => 'Choose whether you are applying as a creator or an organization.',
            'reason.min' => 'Tell us a little more (at least 30 characters) about your work and why you should be verified.',
            'links.required' => 'Add at least one link to your work or official website.',
            'links.min' => 'Add at least one link to your work or official website.',
            'links.*.url' => 'Each link must be a full web address starting with https://.',
            'confirm.accepted' => 'Please confirm the information is accurate.',
        ], [
            'display_name' => 'name',
        ]);

        $this->verification->submit($request->user(), $data);

        return Respond::success($request, 'Verification request sent. We’ll notify you when it’s reviewed.', route('settings.edit').'#verification');
    }

    public function cancel(Request $request, VerificationRequest $verificationRequest): JsonResponse|RedirectResponse
    {
        abort_unless($verificationRequest->user_id === $request->user()->id, 404);

        if ($verificationRequest->status !== VerificationStatus::Pending) {
            return Respond::failure($request, 'This request was already reviewed.');
        }

        $this->verification->cancel($verificationRequest);

        return Respond::success($request, 'Request withdrawn', route('settings.edit').'#verification');
    }
}
