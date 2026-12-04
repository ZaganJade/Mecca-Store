<?php

namespace App\Modules\Checkout\Domain;

/**
 * Hasil evaluasi kelayakan COD (FR-013). Dikirim ke halaman checkout sebagai
 * props Inertia; React hanya menampilkan, tidak menghitung ulang aturan.
 */
final class CodEligibility
{
    /**
     * @param  array<int, CodRejectionReason>  $reasons
     */
    private function __construct(
        public readonly bool $available,
        public readonly array $reasons,
        public readonly ?int $maxOrderValue,
    ) {}

    /**
     * @param  array<int, CodRejectionReason>  $reasons
     */
    public static function rejected(array $reasons, ?int $maxOrderValue = null): self
    {
        return new self(false, $reasons, $maxOrderValue);
    }

    public static function allowed(?int $maxOrderValue): self
    {
        return new self(true, [], $maxOrderValue);
    }

    /**
     * @return array{available: bool, reasons: array<int, array{code: string, message: string}>, max_order_value: int|null}
     */
    public function toArray(): array
    {
        return [
            'available' => $this->available,
            'reasons' => array_map(
                fn (CodRejectionReason $reason): array => [
                    'code' => $reason->value,
                    'message' => $reason->message(),
                ],
                $this->reasons,
            ),
            'max_order_value' => $this->maxOrderValue,
        ];
    }
}
