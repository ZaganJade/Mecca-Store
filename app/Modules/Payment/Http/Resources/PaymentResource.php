<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Domain\Payment;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
final class PaymentResource extends JsonResource
{
    /** @return array<string, int|string|null> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order->order_number ?? sprintf('#%d', $this->order_id),
            'provider' => $this->provider,
            'method' => $this->method,
            'status' => $this->status->value,
            'amount' => $this->amount,
            'refunded_amount' => $this->refunded_amount,
            'provider_ref' => $this->provider_ref,
            'expires_at' => $this->expires_at === null ? null : JakartaTime::format($this->expires_at),
            'paid_at' => $this->paid_at === null ? null : JakartaTime::format($this->paid_at),
            'created_at' => JakartaTime::format($this->created_at),
        ];
    }
}
