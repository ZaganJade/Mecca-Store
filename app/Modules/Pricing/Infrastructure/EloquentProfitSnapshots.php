<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Modules\Order\Contracts\OrderLedger;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use App\Modules\Pricing\Domain\OrderProfitSnapshot;
use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class EloquentProfitSnapshots implements ProfitSnapshots
{
    public function __construct(
        private readonly OrderLedger $orders,
        private readonly HppLookup $hpp,
    ) {}

    public function capture(int $orderId): OrderProfitSnapshot
    {
        $existing = OrderProfitSnapshot::query()->where('order_id', $orderId)->first();

        if ($existing !== null) {
            return $existing;
        }

        $order = $this->orders->find($orderId) ?? throw new InvalidArgumentException("Order {$orderId} tidak ditemukan.");

        $skuIds = array_values(array_filter(array_map(fn (array $line): ?int => $line['sku_id'], $order->lines)));
        $versions = $this->hpp->effectiveAt($skuIds, $order->placedAt);

        $revenue = 0;
        $discount = 0;
        $hppTotal = 0;
        $hppComplete = $order->lines !== [];

        foreach ($order->lines as $line) {
            $revenue += $line['line_total'];
            $discount += $line['discount_amount'];

            if ($line['unit_hpp'] === null) {
                $hppComplete = false;

                continue;
            }

            $hppTotal += $line['unit_hpp'] * $line['quantity'];

            if ($line['sku_id'] === null || ! ($versions[$line['sku_id']]['is_complete'] ?? false)) {
                $hppComplete = false;
            }
        }

        $snapshot = new OrderProfitSnapshot([
            'item_revenue' => $revenue,
            'promo_discount' => $discount,
            'hpp_total' => $hppTotal,
            'hpp_complete' => $hppComplete,
            'payment_fee' => null,
            'shipping_charged' => $order->shippingFee,
            'shipping_actual' => null,
            'shipping_subsidy' => 0,
            'other_costs' => 0,
            'refunded_item_amount' => 0,
            'reversed_hpp' => 0,
        ]);
        $snapshot->recalculate();

        return OrderProfitSnapshot::query()->createOrFirst(
            ['order_id' => $order->orderId],
            $snapshot->getAttributes(),
        );
    }

    public function recordPaymentFee(int $orderId, int $fee): OrderProfitSnapshot
    {
        return $this->mutate($orderId, function (OrderProfitSnapshot $s) use ($fee): void {
            $s->payment_fee = $fee;
        });
    }

    public function recordActualShipping(int $orderId, int $cost, int $subsidy = 0): OrderProfitSnapshot
    {
        return $this->mutate($orderId, function (OrderProfitSnapshot $s) use ($cost, $subsidy): void {
            $s->shipping_actual = $cost;
            $s->shipping_subsidy = $subsidy;
        });
    }

    public function recordOtherCost(int $orderId, int $amount): OrderProfitSnapshot
    {
        return $this->mutate($orderId, function (OrderProfitSnapshot $s) use ($amount): void {
            $s->other_costs += $amount;
        });
    }

    public function applyRefund(int $orderId, int $itemAmount, int $restockedHpp): OrderProfitSnapshot
    {
        return $this->mutate($orderId, function (OrderProfitSnapshot $s) use ($itemAmount, $restockedHpp): void {
            $s->refunded_item_amount = min($s->item_revenue, $s->refunded_item_amount + $itemAmount);
            $s->reversed_hpp = min($s->hpp_total, $s->reversed_hpp + $restockedHpp);
        });
    }

    public function find(int $orderId): ?OrderProfitSnapshot
    {
        return OrderProfitSnapshot::query()->where('order_id', $orderId)->first();
    }

    /**
     * @param  Closure(OrderProfitSnapshot): void  $change
     */
    private function mutate(int $orderId, Closure $change): OrderProfitSnapshot
    {
        return DB::transaction(function () use ($orderId, $change): OrderProfitSnapshot {
            $snapshot = OrderProfitSnapshot::query()->where('order_id', $orderId)->lockForUpdate()->first()
                ?? $this->capture($orderId);

            $change($snapshot);
            $snapshot->recalculate();
            $snapshot->save();

            return $snapshot;
        });
    }
}
