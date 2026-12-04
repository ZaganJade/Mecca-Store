<?php

namespace App\Modules\Inventory\Domain\Exceptions;

use App\Modules\Inventory\Domain\StockOpnameStatus;
use DomainException;

/**
 * Pelanggaran aturan stock opname (BRULE-23, FSD 5.3.6).
 */
final class StockOpnameViolation extends DomainException
{
    public static function transition(StockOpnameStatus $from, StockOpnameStatus $to): self
    {
        return new self("Opname berstatus {$from->label()} tidak bisa dipindah ke {$to->label()}.");
    }

    public static function alreadyDecided(): self
    {
        return new self('Opname ini sudah diputuskan.');
    }

    public static function reasonRequired(): self
    {
        return new self('Alasan wajib diisi untuk penolakan atau pembatalan opname.');
    }

    public static function varianceNotReady(): self
    {
        return new self('Perhitungan selisih opname belum selesai.');
    }

    public static function staleBalance(): self
    {
        return new self('Saldo stok berubah sejak opname dihitung. Hitung ulang opname sebelum menerapkan penyesuaian.');
    }

    public static function noLines(): self
    {
        return new self('Opname tanpa baris hitung tidak bisa diajukan.');
    }
}
