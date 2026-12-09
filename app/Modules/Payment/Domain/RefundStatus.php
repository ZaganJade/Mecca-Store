<?php

namespace App\Modules\Payment\Domain;

enum RefundStatus: string
{
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function reservesQuota(): bool
    {
        return in_array($this, [self::Processing, self::Succeeded], true);
    }

    public function isTerminal(): bool
    {
        return $this === self::Succeeded;
    }

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Diproses',
            self::Succeeded => 'Berhasil',
            self::Failed => 'Gagal',
        };
    }
}
