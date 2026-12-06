<?php

use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Modules\Shipping\Infrastructure\MockTrackingGateway;
use App\Support\ProviderException;

it('returns deterministic picked_up -> in_transit -> delivered sequence for standard awb', function () {
    $gateway = new MockTrackingGateway;
    $events = $gateway->track('jne', 'MOCK-ORD-001');

    expect($events)->toHaveCount(3);
    expect($events[0]->mappedStatus)->toBe(ShipmentStatus::PickedUp);
    expect($events[1]->mappedStatus)->toBe(ShipmentStatus::InTransit);
    expect($events[2]->mappedStatus)->toBe(ShipmentStatus::Delivered);
});

it('returns delivery failed sequence for -FAIL awb and throws ProviderException for -ERR awb', function () {
    $gateway = new MockTrackingGateway;

    $failedEvents = $gateway->track('jnt', 'MOCK-ORD-002-FAIL');
    expect($failedEvents)->toHaveCount(3);
    expect($failedEvents[2]->mappedStatus)->toBe(ShipmentStatus::Failed);

    expect(fn () => $gateway->track('jnt', 'MOCK-ORD-003-ERR'))
        ->toThrow(ProviderException::class);
});
