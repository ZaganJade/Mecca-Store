<?php

namespace App\Modules\Order\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Return\Contracts\OpenReturns;
use Illuminate\Support\Facades\DB;

final class CloseDeliveredOrderWindows
{
    public function __construct(
        private readonly Settings $settings,
        private readonly OpenReturns $returns,
        private readonly OrderTransitions $transitions,
        private readonly AuditLog $audit,
    ) {}

    public function handle(): int
    {
        $days = (int) $this->settings->get('return.window_days');
        if ($days <= 0) {
            return 0;
        }
        $closed = 0;
        foreach (Order::query()->where('status', OrderStatus::Delivered)->orderBy('id')->lazyById(100) as $candidate) {
            $closed += DB::transaction(function () use ($candidate, $days): int {
                $order = Order::query()->lockForUpdate()->findOrFail($candidate->id);
                if ($order->status !== OrderStatus::Delivered || $this->returns->existsForOrder($order->id)) {
                    return 0;
                }
                $history = $order->statusHistories()->where('to_status', OrderStatus::Delivered)->latest('created_at')->first();
                if ($history === null || $history->created_at->addDays($days)->isFuture()) {
                    return 0;
                }
                $this->transitions->apply($order->id, OrderTransition::Complete, Actor::system());
                $this->audit->record(
                    actorId: null, actorRole: 'system', action: 'order.return_window_closed', objectType: 'order',
                    objectId: (string) $order->id, after: ['status' => OrderStatus::Completed->value],
                );

                return 1;
            }, 3);
        }

        return $closed;
    }
}
