<?php

namespace App\Modules\Customer\Infrastructure;

use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Customer\Domain\ActiveAgent;
use App\Modules\Customer\Domain\AgentLevels;
use App\Modules\Customer\Domain\AgentProfile;
use Illuminate\Support\Facades\DB;

final class EloquentAgentDirectory implements AgentDirectory
{
    public function __construct(private readonly AgentLevels $levels) {}

    public function activeAgent(?int $userId): ?ActiveAgent
    {
        if ($userId === null) {
            return null;
        }

        $query = AgentProfile::query()->where('user_id', $userId);
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }
        $profile = $query->first();

        if ($profile === null || ! $profile->isEffectivelyActive() || $profile->level === null || $profile->min_order_qty === null) {
            return null;
        }

        $level = $this->levels->find($profile->level);

        if ($level === null) {
            return null;
        }

        return new ActiveAgent(
            userId: $profile->user_id,
            level: $profile->level,
            minOrderQty: $profile->min_order_qty,
            discountBps: $level['discount_bps'],
            stockVisibility: $level['stock_visibility'],
            levelLabel: $level['label'],
        );
    }
}
