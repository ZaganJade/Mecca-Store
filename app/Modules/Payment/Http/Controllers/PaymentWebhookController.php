<?php

namespace App\Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Jobs\ProcessPaymentEvent;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
        private readonly Settings $settings,
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        $rawBody = $request->getContent();
        /** @var array<string, string|list<string>|null> $headers */
        $headers = $request->headers->all();

        try {
            $webhookEvent = $this->gateway->verifyWebhook($rawBody, $headers);
        } catch (ProviderException $e) {
            $status = str_contains(strtolower($e->errorCode), 'signature') ? 401 : 400;

            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->errorCode,
            ], $status);
        }

        if ($webhookEvent->provider !== $provider) {
            return response()->json([
                'message' => 'Provider webhook tidak cocok.',
                'error_code' => 'provider_mismatch',
            ], 400);
        }

        $replayWindowSeconds = (int) ($this->settings->get('payment.webhook_replay_window_seconds', 300) ?? 300);
        $ageSeconds = abs(CarbonImmutable::now()->diffInSeconds($webhookEvent->occurredAt, false));

        if ($ageSeconds > max(1, $replayWindowSeconds)) {
            return response()->json([
                'message' => 'Event webhook melewati replay window.',
                'error_code' => 'replay_window_exceeded',
            ], 400);
        }

        $decoded = json_decode($rawBody, true);
        /** @var array<string, mixed> $payload */
        $payload = is_array($decoded) ? $decoded : ['raw' => $rawBody];

        $paymentEvent = PaymentEvent::query()->firstOrCreate([
            'provider' => $webhookEvent->provider,
            'provider_event_id' => $webhookEvent->providerEventId,
        ], [
            'provider_ref' => $webhookEvent->providerRef,
            'event_type' => $webhookEvent->status->value,
            'amount' => $webhookEvent->amount,
            'occurred_at' => $webhookEvent->occurredAt,
            'payload' => $payload,
            'status' => PaymentEvent::STATUS_RECEIVED,
        ]);

        if ($paymentEvent->status !== PaymentEvent::STATUS_RECEIVED) {
            return response()->json(['status' => 'duplicate_ignored']);
        }

        // A redelivery can recover an event saved before an earlier dispatch failed.
        // The job locks the event and refuses to process it twice.
        ProcessPaymentEvent::dispatch($paymentEvent->id)->afterCommit();

        return response()->json(['status' => 'accepted', 'payment_event_id' => $paymentEvent->id]);
    }
}
