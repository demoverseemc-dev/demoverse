<?php

namespace App\Http\Controllers;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentProviderException;
use App\Services\Payments\PayMongoClient;
use App\Services\Payments\PremiumBillingService;
use App\Support\Entitlements;
use App\Support\PremiumPricing;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PremiumController extends Controller
{
    public function __construct(private PremiumBillingService $billing) {}

    /**
     * The Premium page: plans, comparison, current status and FAQ (guests welcome).
     */
    public function show(Request $request, PayMongoClient $payMongo): View
    {
        $user = $request->user()?->load('subscription');

        return view('premium.show', [
            'user' => $user,
            'entitlements' => Entitlements::for($user),
            'subscription' => $user?->subscription,
            'prices' => PremiumPricing::table(),
            'savings' => PremiumPricing::format(PremiumPricing::yearlySavings()),
            'features' => config('premium.features'),
            'plans' => config('premium.plans'),
            'paymentsReady' => $payMongo->isConfigured(),
        ]);
    }

    /**
     * Start a PayMongo checkout. Premium is not granted here: only a confirmed payment does that.
     */
    public function checkout(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'interval' => ['required', 'string', Rule::enum(BillingInterval::class)],
        ], [
            'interval.required' => 'Choose monthly or yearly billing.',
            'interval.enum' => 'Choose monthly or yearly billing.',
        ]);

        try {
            $checkout = $this->billing->startCheckout($request->user(), BillingInterval::from($data['interval']));
        } catch (PaymentProviderException $exception) {
            return Respond::failure($request, $exception->getMessage(), 503);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Opening secure checkout…', 'redirect' => $checkout['checkout_url']]);
        }

        return redirect()->away($checkout['checkout_url']);
    }

    /**
     * PayMongo sends the member here after paying. The page asks the server (which asks PayMongo) for the
     * real status; the redirect itself proves nothing.
     */
    public function returned(Request $request, PaymentTransaction $transaction): View
    {
        $this->ensureOwn($request, $transaction);

        $transaction = $this->billing->syncFromProvider($transaction);

        return view('premium.return', [
            'transaction' => $transaction,
            'statusUrl' => route('premium.checkout.status', $transaction),
        ]);
    }

    /**
     * The member closed or backed out of the checkout page.
     */
    public function canceled(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $this->ensureOwn($request, $transaction);
        $this->billing->markCanceled($transaction);

        return redirect()->route('premium.show')->with('error', 'Checkout canceled — you were not charged.');
    }

    /**
     * Polled by the return page until the payment is confirmed or fails.
     */
    public function status(Request $request, PaymentTransaction $transaction): JsonResponse
    {
        $this->ensureOwn($request, $transaction);

        $transaction = $this->billing->syncFromProvider($transaction);
        $user = $request->user()->fresh();

        return response()->json([
            'status' => $transaction->status->value,
            'label' => $transaction->status->label(),
            'premium' => $user->isPremium(),
            'expires_at' => $user->premium_expires_at?->toIso8601String(),
            'expires_label' => $user->premium_expires_at?->format('F j, Y'),
            'final' => $transaction->status !== PaymentStatus::Pending,
        ]);
    }

    private function ensureOwn(Request $request, PaymentTransaction $transaction): void
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);
    }
}
