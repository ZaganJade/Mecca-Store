<?php

use App\Modules\Pricing\Domain\PricingMath;

// Story 10.2 — Uji pembulatan basis poin (AD-10, AC-10.3, AC-10.5)

it('menghitung margin bps dengan pembulatan half-up secara akurat', function () {
    // Tepat 30%: (100_000 - 70_000) / 100_000 = 3000 bps
    expect(PricingMath::marginBps(100_000, 70_000))->toBe(3000);

    // Tepat setengah bps (0,5 bps): (20_000 - 19_999) * 10_000 / 20_000 = 0.5 -> 1 bps (half-up)
    expect(PricingMath::marginBps(20_000, 19_999))->toBe(1);

    // Di bawah setengah (3333,33... bps) -> 3333 bps
    expect(PricingMath::marginBps(3, 2))->toBe(3333);

    // Di atas setengah (6666,66... bps) -> 6667 bps
    expect(PricingMath::marginBps(3, 1))->toBe(6667);

    // HPP nol -> margin 100% (10000 bps)
    expect(PricingMath::marginBps(150_000, 0))->toBe(10_000);

    // Harga sama dengan HPP -> 0 bps
    expect(PricingMath::marginBps(150_000, 150_000))->toBe(0);

    // Rugi / margin negatif dengan pembulatan half-away-from-zero:
    // -0.5 bps -> -1 bps
    expect(PricingMath::marginBps(20_000, 20_001))->toBe(-1);
    // -3333.33... bps -> -3333 bps
    expect(PricingMath::marginBps(3, 4))->toBe(-3333);
    // -6666.66... bps -> -6667 bps
    expect(PricingMath::marginBps(3, 5))->toBe(-6667);
});

it('menghitung harga dari markup bps dengan pembulatan half-up', function () {
    // 50% markup (5000 bps) dari 100_000 -> 150_000
    expect(PricingMath::priceFromMarkupBps(100_000, 5000))->toBe(150_000);

    // Tepat setengah rupiah: 1 * 5000 / 10_000 = 0.5 -> dibulatkan ke atas menjadi +1
    expect(PricingMath::priceFromMarkupBps(1, 5000))->toBe(2);

    // Di bawah setengah: 1 * 4999 / 10_000 = 0.4999 -> +0
    expect(PricingMath::priceFromMarkupBps(1, 4999))->toBe(1);
});

it('menghitung harga minimum yang tepat memenuhi floor margin bps', function () {
    // HPP 70_000, floor 3000 bps (30%) -> harga min eksak 100_000
    $minRetail = PricingMath::minimumPriceForFloorBps(70_000, 3000);
    expect($minRetail)->toBe(100_000)
        ->and(PricingMath::marginBps($minRetail, 70_000))->toBe(3000);

    // HPP tidak bulat: 85_400, floor 1500 bps (15%) -> ceil(85_400 / 0.85) = 100_471
    $minAgent = PricingMath::minimumPriceForFloorBps(85_400, 1500);
    expect($minAgent)->toBe(100_471)
        ->and(PricingMath::marginBps($minAgent, 85_400))->toBeGreaterThanOrEqual(1500)
        ->and(($minAgent - 1 - 85_400) * 10_000 < 1500 * ($minAgent - 1))->toBeTrue();
});

it('menolak harga nol atau negatif saat menghitung margin bps', function () {
    expect(fn () => PricingMath::marginBps(0, 10_000))->toThrow(InvalidArgumentException::class)
        ->and(fn () => PricingMath::marginBps(-100, 10_000))->toThrow(InvalidArgumentException::class)
        ->and(fn () => PricingMath::marginBps(100_000, -1))->toThrow(InvalidArgumentException::class);
});
