<?php

namespace App\Modules\Payment\Listeners;

use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Payment\Actions\CreateCodSettlement;
use Illuminate\Contracts\Queue\ShouldQueue;

final class CreateCodSettlementOnOrderPlaced implements ShouldQueue
{
    public function __construct(private readonly CreateCodSettlement $createSettlement) {}

    public function handle(OrderPlaced $event): void
    {
        $this->createSettlement->handle($event->orderId);
    }
}
