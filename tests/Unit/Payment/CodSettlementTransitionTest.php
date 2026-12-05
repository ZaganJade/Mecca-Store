<?php

use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\CodSettlementTransition;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;

it('allows valid COD settlement transitions according to FSD 5.3.3', function (
    CodSettlementStatus $from,
    CodSettlementStatus $to,
) {
    expect(CodSettlementTransition::canTransition($from, $to))->toBeTrue();
    CodSettlementTransition::assertAllowed($from, $to);
})->with([
    'awaiting_collection -> collected' => [CodSettlementStatus::AwaitingCollection, CodSettlementStatus::Collected],
    'awaiting_collection -> failed' => [CodSettlementStatus::AwaitingCollection, CodSettlementStatus::Failed],
    'collected -> settled' => [CodSettlementStatus::Collected, CodSettlementStatus::Settled],
    'collected -> discrepancy' => [CodSettlementStatus::Collected, CodSettlementStatus::Discrepancy],
    'discrepancy -> settled' => [CodSettlementStatus::Discrepancy, CodSettlementStatus::Settled],
]);

it('rejects invalid COD settlement transitions server-side', function (
    CodSettlementStatus $from,
    CodSettlementStatus $to,
) {
    expect(CodSettlementTransition::canTransition($from, $to))->toBeFalse();

    expect(fn () => CodSettlementTransition::assertAllowed($from, $to))
        ->toThrow(InvalidCodSettlementTransition::class);
})->with([
    'awaiting_collection -> settled (skip collected)' => [CodSettlementStatus::AwaitingCollection, CodSettlementStatus::Settled],
    'awaiting_collection -> discrepancy' => [CodSettlementStatus::AwaitingCollection, CodSettlementStatus::Discrepancy],
    'collected -> failed' => [CodSettlementStatus::Collected, CodSettlementStatus::Failed],
    'discrepancy -> failed' => [CodSettlementStatus::Discrepancy, CodSettlementStatus::Failed],
    'settled -> discrepancy' => [CodSettlementStatus::Settled, CodSettlementStatus::Discrepancy],
    'failed -> settled' => [CodSettlementStatus::Failed, CodSettlementStatus::Settled],
]);
