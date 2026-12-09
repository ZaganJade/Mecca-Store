<?php

use App\Modules\Payment\Domain\Exceptions\InvalidRefundTransition;
use App\Modules\Payment\Domain\RefundStatus;
use App\Modules\Payment\Domain\RefundTransition;

it('only defines FSD 5.3.3 refund statuses without pending', function () {
    $values = array_map(
        static fn (RefundStatus $status): string => $status->value,
        RefundStatus::cases(),
    );

    expect($values)->toBe(['processing', 'succeeded', 'failed']);
});

it('allows valid refund transitions according to FSD 5.3.3', function (RefundStatus $from, RefundStatus $to) {
    expect(RefundTransition::canTransition($from, $to))->toBeTrue();
    RefundTransition::assertAllowed($from, $to);
})->with([
    'processing to succeeded' => [RefundStatus::Processing, RefundStatus::Succeeded],
    'processing to failed' => [RefundStatus::Processing, RefundStatus::Failed],
    'failed to processing (retry)' => [RefundStatus::Failed, RefundStatus::Processing],
]);

it('rejects invalid refund transitions server-side', function (RefundStatus $from, RefundStatus $to) {
    expect(RefundTransition::canTransition($from, $to))->toBeFalse();

    expect(fn () => RefundTransition::assertAllowed($from, $to))
        ->toThrow(InvalidRefundTransition::class);
})->with([
    'succeeded to processing' => [RefundStatus::Succeeded, RefundStatus::Processing],
    'succeeded to failed' => [RefundStatus::Succeeded, RefundStatus::Failed],
    'succeeded to succeeded' => [RefundStatus::Succeeded, RefundStatus::Succeeded],
    'failed to succeeded directly' => [RefundStatus::Failed, RefundStatus::Succeeded],
    'processing to processing' => [RefundStatus::Processing, RefundStatus::Processing],
]);
