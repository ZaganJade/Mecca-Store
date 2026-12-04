<?php

namespace App\Modules\Analytics\Domain;

use Carbon\CarbonImmutable;

/**
 * Periode metrik dalam tanggal Asia/Jakarta (metric dictionary PRD §12A).
 */
final readonly class KpiPeriod
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function fromDates(string $from, string $to): self
    {
        return new self(
            CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay(),
            CarbonImmutable::parse($to, 'Asia/Jakarta')->endOfDay(),
        );
    }

    public static function lastDays(int $days): self
    {
        $today = CarbonImmutable::now('Asia/Jakarta');

        return new self($today->subDays($days - 1)->startOfDay(), $today->endOfDay());
    }

    public function previous(): self
    {
        $days = (int) $this->from->diffInDays($this->to->addSecond());

        return new self($this->from->subDays($days), $this->from->subSecond());
    }
}
