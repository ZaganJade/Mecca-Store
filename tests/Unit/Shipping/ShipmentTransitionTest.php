<?php

use App\Modules\Shipping\Domain\Exceptions\InvalidShipmentTransition;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Modules\Shipping\Domain\ShipmentTransition;

it('allows valid shipment status transitions', function (ShipmentStatus $from, ShipmentStatus $to) {
    expect(ShipmentTransition::canTransition($from, $to))->toBeTrue();
    ShipmentTransition::assertAllowed($from, $to);
})->with([
    'label_created -> picked_up' => [ShipmentStatus::LabelCreated, ShipmentStatus::PickedUp],
    'picked_up -> delivered' => [ShipmentStatus::PickedUp, ShipmentStatus::Delivered],
    'picked_up -> failed' => [ShipmentStatus::PickedUp, ShipmentStatus::Failed],
    'failed -> picked_up (reship)' => [ShipmentStatus::Failed, ShipmentStatus::PickedUp],
    'failed -> returning_to_sender' => [ShipmentStatus::Failed, ShipmentStatus::ReturningToSender],
    'returning_to_sender -> returned_to_sender' => [ShipmentStatus::ReturningToSender, ShipmentStatus::ReturnedToSender],
]);

it('rejects invalid shipment status transitions server-side', function (ShipmentStatus $from, ShipmentStatus $to) {
    expect(ShipmentTransition::canTransition($from, $to))->toBeFalse();

    expect(fn () => ShipmentTransition::assertAllowed($from, $to))
        ->toThrow(InvalidShipmentTransition::class);
})->with([
    'label_created -> delivered (skip handover)' => [ShipmentStatus::LabelCreated, ShipmentStatus::Delivered],
    'delivered -> failed' => [ShipmentStatus::Delivered, ShipmentStatus::Failed],
    'returned_to_sender -> picked_up' => [ShipmentStatus::ReturnedToSender, ShipmentStatus::PickedUp],
]);
