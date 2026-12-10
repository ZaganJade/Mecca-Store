<?php

namespace App\Modules\Return\Jobs;

use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;

final class ExpirePendingReturns implements ShouldQueue
{
    use Queueable;

    public function handle(ApplyReturnTransition $transitions): void
    {
        foreach (ReturnCase::query()->where(function ($query): void {
            $query->where(function ($query): void {
                $query->where('status', ReturnStatus::NeedInformation)->where('response_due_at', '<=', now());
            })->orWhere(function ($query): void {
                $query->where('status', ReturnStatus::Approved)->where('requires_physical_return', true)->where('ship_back_due_at', '<=', now());
            });
        })->orderBy('id')->lazyById(100) as $case) {
            try {
                $transitions->handle($case->id, $case->status === ReturnStatus::NeedInformation
                    ? ReturnTransition::ExpireInformation : ReturnTransition::ExpireShipment, null);
            } catch (ValidationException) {
                // Status/deadline dapat berubah setelah daftar kandidat dibaca.
            }
        }
    }
}
