<?php

namespace App\Http\Controllers;

use App\Models\PaymentWebhookEvent;
use App\Services\Payments\PayMongoClient;
use App\Services\Payments\PremiumBillingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Receives PayMongo webhooks (POST /webhooks/paymongo, exempt from CSRF; authenticated by signature).
 *
 * 1. The Paymongo-Signature header must match the raw body (HMAC-SHA256 with the webhook secret).
 * 2. Live-mode events are ignored unless live payments are explicitly enabled.
 * 3. Each event id is processed once; redeliveries are acknowledged without side effects.
 * 4. Processing errors return 500 so PayMongo retries the delivery.
 */
class PayMongoWebhookController extends Controller
{
    public function __invoke(Request $request, PayMongoClient $payMongo, PremiumBillingService $billing): JsonResponse
    {
        $payload = $request->getContent();
        $event = json_decode($payload, true);

        if (! is_array($event) || ! is_string(Arr::get($event, 'data.id'))) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $livemode = (bool) Arr::get($event, 'data.attributes.livemode', false);

        if (! $payMongo->verifyWebhookSignature($payload, $request->header('Paymongo-Signature'), $livemode)) {
            Log::warning('PayMongo webhook rejected: bad signature', ['event' => Arr::get($event, 'data.id')]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        if ($livemode && ! config('services.paymongo.allow_live')) {
            return response()->json(['message' => 'Live events are not processed in this environment.']);
        }

        $record = $this->claim($event);

        if ($record === null) {
            return response()->json(['message' => 'Already processed.']);
        }

        try {
            $outcome = $billing->handleWebhook($event);
            $record->forceFill(['processed_at' => now(), 'error' => null])->save();
        } catch (Throwable $exception) {
            report($exception);
            $record->forceFill(['error' => Str::limit($exception->getMessage(), 250)])->save();

            return response()->json(['message' => 'Processing failed; please retry.'], 500);
        }

        return response()->json(['message' => 'OK', 'outcome' => $outcome]);
    }

    /**
     * Store the event, or return null when this event id was already processed.
     *
     * @param  array<string, mixed>  $event
     */
    private function claim(array $event): ?PaymentWebhookEvent
    {
        $eventId = (string) Arr::get($event, 'data.id');
        $existing = PaymentWebhookEvent::query()->where('event_id', $eventId)->first();

        if ($existing !== null) {
            // A failed earlier attempt is retried; a processed one is not repeated.
            return $existing->processed_at === null ? $existing : null;
        }

        try {
            $record = new PaymentWebhookEvent;
            $record->forceFill([
                'provider' => 'paymongo',
                'event_id' => $eventId,
                'type' => Str::limit((string) Arr::get($event, 'data.attributes.type', 'unknown'), 80, ''),
                'payload' => $event,
            ])->save();

            return $record;
        } catch (UniqueConstraintViolationException) {
            // A concurrent delivery of the same event got there first.
            return null;
        }
    }
}
