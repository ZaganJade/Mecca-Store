<?php

namespace App\Modules\Shipping\Infrastructure;

use App\Modules\Shipping\Contracts\Data\TrackingEvent;
use App\Modules\Shipping\Contracts\TrackingPort;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;

final class MockTrackingGateway implements TrackingPort
{
    /**
     * @return list<TrackingEvent>
     */
    public function track(string $courier, string $awb): array
    {
        $normalizedAwb = strtoupper(trim($awb));
        $normalizedCourier = strtolower(trim($courier));

        if (str_ends_with($normalizedAwb, '-ERR')) {
            throw new ProviderException(
                errorCode: 'tracking_unavailable',
                retryable: true,
                message: 'Simulasi layanan tracking provider sedang tidak tersedia.',
            );
        }

        $baseTime = CarbonImmutable::parse('2026-12-06 08:00:00', 'UTC');

        $events = [
            new TrackingEvent(
                rawStatus: 'PICKED_UP',
                mappedStatus: ShipmentStatus::PickedUp,
                description: 'Paket telah diserahkan dan dijemput oleh kurir.',
                location: 'Gudang Mecca Store, Surabaya',
                occurredAt: $baseTime,
                rawPayload: [
                    'courier' => $normalizedCourier,
                    'awb' => $normalizedAwb,
                    'code' => 'PICKED_UP',
                ],
            ),
            new TrackingEvent(
                rawStatus: 'IN_TRANSIT',
                mappedStatus: ShipmentStatus::InTransit,
                description: 'Paket sedang dalam perjalanan menuju kota tujuan.',
                location: 'Hub Sortir Surabaya',
                occurredAt: $baseTime->addHours(4),
                rawPayload: [
                    'courier' => $normalizedCourier,
                    'awb' => $normalizedAwb,
                    'code' => 'IN_TRANSIT',
                ],
            ),
        ];

        if (str_ends_with($normalizedAwb, '-FAIL')) {
            $events[] = new TrackingEvent(
                rawStatus: 'DELIVERY_FAILED',
                mappedStatus: ShipmentStatus::Failed,
                description: 'Pengiriman gagal: penerima tidak berada di lokasi atau menolak paket.',
                location: 'Kota Tujuan',
                occurredAt: $baseTime->addHours(10),
                rawPayload: [
                    'courier' => $normalizedCourier,
                    'awb' => $normalizedAwb,
                    'code' => 'DELIVERY_FAILED',
                ],
            );

            return $events;
        }

        $events[] = new TrackingEvent(
            rawStatus: 'DELIVERED',
            mappedStatus: ShipmentStatus::Delivered,
            description: 'Paket telah diterima oleh penerima di alamat tujuan.',
            location: 'Alamat Penerima',
            occurredAt: $baseTime->addHours(12),
            rawPayload: [
                'courier' => $normalizedCourier,
                'awb' => $normalizedAwb,
                'code' => 'DELIVERED',
            ],
        );

        return $events;
    }
}
