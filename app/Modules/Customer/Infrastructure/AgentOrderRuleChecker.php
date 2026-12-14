<?php

namespace App\Modules\Customer\Infrastructure;

use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Customer\Contracts\AgentOrderRules;
use App\Modules\Customer\Domain\AgentOrderCheck;

final class AgentOrderRuleChecker implements AgentOrderRules
{
    public function __construct(private readonly AgentDirectory $agents) {}

    public function check(?int $userId, array $lines): AgentOrderCheck
    {
        $totalQty = array_sum(array_map(fn (array $line): int => $line['quantity'], $lines));
        $agent = $this->agents->activeAgent($userId);

        if ($agent === null) {
            return new AgentOrderCheck(false, null, null, $totalQty, true, []);
        }

        $violations = [];

        if ($totalQty < $agent->minOrderQty) {
            $violations[] = sprintf(
                'Minimum order agen level %s adalah %d pcs; keranjang berisi %d pcs.',
                $agent->levelLabel,
                $agent->minOrderQty,
                $totalQty,
            );
        }

        return new AgentOrderCheck(true, $agent->level, $agent->minOrderQty, $totalQty, false, $violations, $agent->levelLabel);
    }
}
