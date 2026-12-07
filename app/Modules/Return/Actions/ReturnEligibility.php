<?php

namespace App\Modules\Return\Actions;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\ReturnOrderSnapshot;
use App\Modules\Return\Domain\ReturnItem;
use App\Modules\Return\Domain\ReturnStatus;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class ReturnEligibility
{
    public function __construct(private readonly Settings $settings) {}

    public function assertWithinWindow(ReturnOrderSnapshot $order): CarbonImmutable
    {
        $days = (int) $this->settings->get('return.window_days');
        if ($order->status !== 'delivered' || $order->deliveredAt === null || $days <= 0) {
            throw ValidationException::withMessages(['order' => 'Retur hanya tersedia untuk pesanan terkirim dengan tanggal penerimaan yang valid.']);
        }
        $expires = $order->deliveredAt->addDays($days);
        if ($expires->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['order' => 'Masa pengajuan retur sudah berakhir.']);
        }

        return $expires;
    }

    /** @return array<int, int> order_item_id => jumlah yang masih eligible */
    public function quantities(ReturnOrderSnapshot $order): array
    {
        $used = ReturnItem::query()->join('returns', 'returns.id', '=', 'return_items.return_id')
            ->where('returns.order_id', $order->id)
            ->whereNotIn('returns.status', [ReturnStatus::Rejected, ReturnStatus::Cancelled, ReturnStatus::Expired])
            ->groupBy('return_items.order_item_id')->selectRaw('return_items.order_item_id, SUM(return_items.quantity) as used_qty')
            ->pluck('used_qty', 'order_item_id');
        $result = [];
        foreach ($order->items as $item) {
            $result[$item['id']] = max(0, $item['quantity'] - (int) $used->get($item['id'], 0));
        }

        return $result;
    }
}
