<?php

namespace App\Modules\Payment\Domain;

enum RefundChannel: string
{
    case Gateway = 'gateway';
    case ManualTransfer = 'manual_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Gateway => 'Gateway Pembayaran',
            self::ManualTransfer => 'Transfer Manual (COD)',
        };
    }
}
