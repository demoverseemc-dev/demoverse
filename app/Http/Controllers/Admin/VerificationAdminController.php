<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Services\AdminAudit;
use App\Services\VerificationService;
use App\Support\Respond;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Verification review for platform staff (route group: auth, verified, can:access-admin).
 * Every decision is written to the admin audit log; admins cannot verify their own account.
 */
class VerificationAdminController extends Controller
{
    private const TABS = ['pending' => 'In review', 'verified' => 'Verified accounts', 'history' => 'Decided requests'];

    public function __construct(private VerificationService $verification, private AdminAudit $audit) {}

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'pending';
        $search = trim((string) $request->query('q', ''));

        $matchesUser = fn (Builder $query) => $query->where(fn (Builder $q) => $q
            ->whereContains('name', $search)
            ->orWhereContains('username', $search)
            ->orWhereContains('email', $search));

        $pending = VerificationRequest::query()
            ->with(['user.profile'])
            ->where('status', VerificationStatus::Pending)
            ->when($search !== '', fn (Builder $query) => $query->whereHas('user', $matchesUser))
            ->oldest()
            ->paginate(20, ['*'], 'pending_page')
            ->withQueryString();

        $history = VerificationRequest::query()
            ->with(['user', 'reviewer'])
            ->where('status', '!=', VerificationStatus::Pending)
            ->when($search !== '', fn (Builder $query) => $query->whereHas('user', $matchesUser))
            ->latest('updated_at')
            ->paginate(25, ['*'], 'history_page')
            ->withQueryString();

        $verified = User::query()
            ->with('profile')
            ->whereNotNull('verified_at')
            ->when($search !== '', $matchesUser)
            ->orderByDesc('verified_at')
            ->paginate(25, ['*'], 'verified_page')
            ->withQueryString();

        $people = $search !== ''
            ? User::query()->with('profile')->whereNull('verified_at')->where($matchesUser)->orderBy('name')->limit(10)->get()
            : collect();

        return view('admin.verification', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'search' => $search,
            'pending' => $pending,
            'history' => $history,
            'verified' => $verified,
            'people' => $people,
            'stats' => [
                'pending' => VerificationRequest::query()->where('status', VerificationStatus::Pending)->count(),
                'creators' => User::query()->whereNotNull('verified_at')->where(fn (Builder $q) => $q->where('verification_type', VerificationType::Creator)->orWhereNull('verification_type'))->count(),
                'organizations' => User::query()->whereNotNull('verified_at')->where('verification_type', VerificationType::Organization)->count(),
            ],
        ]);
    }

    public function approve(Request $request, VerificationRequest $verificationRequest): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        if ($denied = $this->denySelf($request, $verificationRequest->user)) {
            return $denied;
        }

        $this->verification->approve($verificationRequest, $request->user(), $data['note'] ?? null);
        $this->audit->record($request->user(), 'verification.approved', $verificationRequest->user, [
            'request_id' => $verificationRequest->id,
            'type' => $verificationRequest->type->value,
            'note' => $data['note'] ?? null,
        ]);

        return Respond::success($request, "@{$verificationRequest->user->username} is now a {$verificationRequest->type->badgeLabel()}.");
    }

    public function reject(Request $request, VerificationRequest $verificationRequest): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']], [
            'note.required' => 'Add a short note explaining the decision. The member will see it.',
        ]);

        if ($denied = $this->denySelf($request, $verificationRequest->user)) {
            return $denied;
        }

        $this->verification->reject($verificationRequest, $request->user(), $data['note']);
        $this->audit->record($request->user(), 'verification.rejected', $verificationRequest->user, [
            'request_id' => $verificationRequest->id,
            'type' => $verificationRequest->type->value,
            'note' => $data['note'],
        ]);

        return Respond::success($request, 'Request declined. The member was notified.');
    }

    /**
     * Verify an account directly (e.g. a well-known studio), or change a verified account's badge type.
     */
    public function grant(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(VerificationType::class)],
            'reason' => ['required', 'string', 'max:200'],
        ], [
            'reason.required' => 'Add a short reason for the audit log.',
        ]);

        if ($denied = $this->denySelf($request, $user)) {
            return $denied;
        }

        $type = VerificationType::from($data['type']);
        $previous = $user->verificationBadge();
        $this->verification->grant($user, $type);
        $this->audit->record($request->user(), 'verification.granted', $user, [
            'type' => $type->value,
            'previous_type' => $previous?->value,
            'reason' => $data['reason'],
        ]);

        return Respond::success($request, "@{$user->username} is now a {$type->badgeLabel()}.");
    }

    public function revoke(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], [
            'reason.required' => 'Add a short reason for the audit log.',
        ]);

        if ($denied = $this->denySelf($request, $user)) {
            return $denied;
        }

        if (! $user->isPlatformVerified()) {
            return Respond::failure($request, "@{$user->username} is not verified.");
        }

        $previous = $user->verificationBadge();
        $this->verification->revoke($user, $data['reason']);
        $this->audit->record($request->user(), 'verification.revoked', $user, [
            'previous_type' => $previous?->value,
            'reason' => $data['reason'],
        ]);

        return Respond::success($request, "Verification removed from @{$user->username}.");
    }

    private function denySelf(Request $request, User $target): JsonResponse|RedirectResponse|null
    {
        return $request->user()->is($target)
            ? Respond::failure($request, 'Another admin has to review your own verification.', 403)
            : null;
    }
}
