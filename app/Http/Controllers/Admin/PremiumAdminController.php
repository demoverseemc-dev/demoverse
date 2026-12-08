<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AdminAudit;
use App\Services\SubscriptionService;
use App\Support\Entitlements;
use App\Support\PremiumPricing;
use App\Support\Respond;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Premium management for platform staff (route group: auth, verified, can:access-admin).
 * Every change is written to the admin audit log.
 */
class PremiumAdminController extends Controller
{
    private const TABS = ['members' => 'Members', 'payments' => 'Payments', 'audit' => 'Audit log'];

    public function __construct(private SubscriptionService $subscriptions, private AdminAudit $audit) {}

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'members';
        $search = trim((string) $request->query('q', ''));
        $filter = in_array($request->query('status'), ['active', 'expired', 'all'], true) ? (string) $request->query('status') : 'all';

        $members = User::query()
            ->with(['subscription', 'profile'])
            ->withSum('uploads as storage_used', 'size')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereContains('name', $search)
                ->orWhereContains('username', $search)
                ->orWhereContains('email', $search)))
            ->when($search === '', fn (Builder $query) => $query->whereHas('subscription'))
            ->when($filter === 'active', fn (Builder $query) => $query->where('premium_expires_at', '>', now()))
            ->when($filter === 'expired', fn (Builder $query) => $query->whereHas('subscription')->where(fn (Builder $q) => $q
                ->whereNull('premium_expires_at')->orWhere('premium_expires_at', '<=', now())))
            ->orderByDesc('premium_expires_at')
            ->orderBy('name')
            ->paginate(20, ['*'], 'members_page')
            ->withQueryString();

        $payments = PaymentTransaction::query()
            ->with('user')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereContains('payment_reference', $search)
                ->orWhereHas('user', fn (Builder $user) => $user->whereContains('name', $search)->orWhereContains('username', $search)->orWhereContains('email', $search))))
            ->latest()
            ->paginate(25, ['*'], 'payments_page')
            ->withQueryString();

        $audit = AdminAuditLog::query()
            ->with(['admin', 'target'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(25, ['*'], 'audit_page')
            ->withQueryString();

        return view('admin.premium', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'search' => $search,
            'filter' => $filter,
            'stats' => $this->stats(),
            'members' => $members,
            'payments' => $payments,
            'audit' => $audit,
            'maxDays' => (int) config('premium.admin_max_grant_days', 3650),
            'freeStorage' => (int) config('premium.plans.free.storage_bytes'),
        ]);
    }

    /**
     * Grant Premium to a member, or extend their current period, by a number of days.
     */
    public function grant(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:'.(int) config('premium.admin_max_grant_days', 3650)],
            'reason' => ['required', 'string', 'max:200'],
        ], [
            'reason.required' => 'Add a short reason for the audit log.',
        ]);

        if ($request->user()->is($user)) {
            return Respond::failure($request, 'Another admin has to change your own Premium.', 403);
        }

        $before = $user->premium_expires_at;
        $subscription = $this->subscriptions->grantDays($user, (int) $data['days']);

        $this->audit->record($request->user(), $before?->isFuture() ? 'premium.extended' : 'premium.granted', $user, [
            'days' => (int) $data['days'],
            'reason' => $data['reason'],
            'previous_expires_at' => $before?->toIso8601String(),
            'expires_at' => $subscription->expires_at->toIso8601String(),
        ]);

        return Respond::success($request, "Premium for @{$user->username} now runs until ".$subscription->expires_at->format('M j, Y').'.');
    }

    /**
     * Remove Premium from a member immediately.
     */
    public function revoke(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:200'],
        ], [
            'reason.required' => 'Add a short reason for the audit log.',
        ]);

        if ($request->user()->is($user)) {
            return Respond::failure($request, 'Another admin has to change your own Premium.', 403);
        }

        if (! $user->isPremium()) {
            return Respond::failure($request, "@{$user->username} does not have Premium.");
        }

        $before = $user->premium_expires_at;
        $this->subscriptions->revoke($user);

        $this->audit->record($request->user(), 'premium.revoked', $user, [
            'reason' => $data['reason'],
            'previous_expires_at' => $before?->toIso8601String(),
        ]);

        return Respond::success($request, "Premium removed from @{$user->username}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $paid = PaymentTransaction::query()->where('status', PaymentStatus::Paid);

        // "interval" is a reserved word in MySQL, so it is only used through the (quoting) query builder.
        $planTotals = fn (BillingInterval $interval): array => [
            'total' => PremiumPricing::format((int) (clone $paid)->where('interval', $interval)->sum('amount')),
            'count' => (clone $paid)->where('interval', $interval)->count(),
        ];

        return [
            'active' => User::query()->where('premium_expires_at', '>', now())->count(),
            'expired' => Subscription::query()->whereIn('status', [SubscriptionStatus::Expired, SubscriptionStatus::Revoked])->count(),
            'canceled' => Subscription::query()->where('status', SubscriptionStatus::Canceled)->where('expires_at', '>', now())->count(),
            'revenue_month' => PremiumPricing::format((int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount')),
            'revenue_year' => PremiumPricing::format((int) (clone $paid)->where('paid_at', '>=', now()->startOfYear())->sum('amount')),
            'monthly_plan' => $planTotals(BillingInterval::Monthly),
            'yearly_plan' => $planTotals(BillingInterval::Yearly),
            'storage_total' => Entitlements::bytes((int) DB::table('uploads')->sum('size')),
            'pending' => PaymentTransaction::query()->where('status', PaymentStatus::Pending)->count(),
        ];
    }
}
