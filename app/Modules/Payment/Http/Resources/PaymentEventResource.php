<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Domain\PaymentEvent;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ringkasan webhook untuk admin. Payload mentah tidak dikirim ke UI (AD-5).
 *
 * @mixin PaymentEvent
 */
final class PaymentEventResource extends JsonResource
{
    /** @return array<string, int|string|null> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'provider_event_id' => $this->provider_event_id,
            'provider_ref' => $this->provider_ref,
            'event_type' => $this->event_type,
            'amount' => $this->amount,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'occurred_at' => $this->occurred_at === null ? null : JakartaTime::format($this->occurred_at),
        ];
    }
}
