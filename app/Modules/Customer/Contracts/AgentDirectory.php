<?php

namespace App\Modules\Customer\Contracts;

use App\Modules\Customer\Domain\ActiveAgent;

/**
 * Status agen untuk modul lain (Pricing, Checkout). Hanya agen active dengan aturan
 * yang sudah efektif dikembalikan; selain itu null sehingga dipakai harga retail (BRULE-11).
 */
interface AgentDirectory
{
    public function activeAgent(?int $userId): ?ActiveAgent;
}
