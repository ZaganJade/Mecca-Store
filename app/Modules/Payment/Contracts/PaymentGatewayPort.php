<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Contracts\Data\ChargeResult;
use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\Data\GatewayPaymentStatus;
use App\Modules\Payment\Contracts\Data\RefundRequest;
use App\Modules\Payment\Contracts\Data\RefundResult;
use App\Modules\Payment\Contracts\Data\WebhookEvent;

interface PaymentGatewayPort
{
    public function createCharge(CreateChargeRequest $request): ChargeResult;

    /**
     * @param  array<string, string|list<string>|null>  $headers
     */
    public function verifyWebhook(string $rawBody, array $headers): WebhookEvent;

    public function fetchStatus(string $providerRef): GatewayPaymentStatus;

    public function refund(RefundRequest $request): RefundResult;
}
