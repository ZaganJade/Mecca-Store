<?php

namespace App\Modules\Order\Jobs;

use App\Modules\Order\Actions\CloseDeliveredOrderWindows;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CloseDeliveredOrderWindowsJob implements ShouldQueue
{
    use Queueable;

    public function handle(CloseDeliveredOrderWindows $close): void
    {
        $close->handle();
    }
}
