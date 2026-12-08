<?php

namespace App\Modules\Pricing\Domain\Exceptions;

use App\Modules\Pricing\Domain\PriceApprovalStatus;
use DomainException;

final class PriceApprovalViolation extends DomainException
{
    public static function notBelowFloor(): self
    {
        return new self('Harga simulasi memenuhi batas floor margin sehingga tidak memerlukan approval price_below_floor.');
    }

    public static function missingHpp(): self
    {
        return new self('SKU belum memiliki versi HPP aktif sehingga margin guard belum dapat mengevaluasi harga.');
    }

    public static function ownerOnly(): self
    {
        return new self('Hanya owner yang boleh memutuskan approval harga di bawah floor.');
    }

    public static function reasonRequired(): self
    {
        return new self('Alasan wajib diisi.');
    }

    public static function alreadyDecided(PriceApprovalStatus $status): self
    {
        return new self("Approval sudah berstatus final ({$status->value}) dan tidak dapat diubah.");
    }
}
