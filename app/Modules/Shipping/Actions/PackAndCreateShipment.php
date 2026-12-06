<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Shipping\Contracts\ShipmentRequest;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\ShippingRate;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PackAndCreateShipment
{
    public function __construct(
        private readonly ShippingPort $shippingPort,
        private readonly OrderTransitions $orderTransitions,
        private readonly AuditLog $auditLog,
        private readonly Settings $settings,
    ) {}

    public function handle(
        Order $order,
        string $courier,
        string $service,
        ?string $packingNotes,
        Actor $actor,
        ?string $ipAddress = null,
    ): Shipment {
        // Tolak lompatan status sebelum menyentuh provider pengiriman (ARC-P02).
        if ($order->status !== OrderStatus::Processing) {
            throw InvalidOrderTransition::notAllowedFrom(OrderTransition::Pack, $order->status);
        }

        $idempotencyKey = sprintf('ship-order-%d', $order->id);
        $courierCode = strtolower(trim($courier));
        $serviceCode = strtoupper(trim($service));
        $address = $order->shipping_address ?? [];
        $recipientPhone = $address['phone'] ?? $order->customer_phone;
        $postalCode = $address['postal_code'] ?? null;
        $addressLine = implode(', ', array_values(array_filter([
            $address['address_line'] ?? null, $address['district'] ?? null,
            $address['city'] ?? null, $address['province'] ?? null, $postalCode,
        ], static fn (mixed $value): bool => is_string($value) && trim($value) !== '')));
        $areaCode = $address['area_code'] ?? (is_string($postalCode) ? 'postal-'.$postalCode : null);
        if (! is_string($recipientPhone) || trim($recipientPhone) === '' || $addressLine === ''
            || ! is_string($postalCode) || preg_match('/\A\d{5}\z/', $postalCode) !== 1
            || ! is_string($areaCode) || trim($areaCode) === '') {
            throw FulfillmentNotAllowed::shippingAddressIncomplete($order->order_number);
        }

        $rateSettings = $this->settings->get('shipping.mock_rates', []);
        $etdKey = $serviceCode === 'EXPRESS' ? 'express_etd_days' : 'regular_etd_days';
        $etdDays = is_array($rateSettings) ? ($rateSettings[$etdKey] ?? null) : null;
        if (! is_string($etdDays) || trim($etdDays) === '') {
            throw new ProviderException('shipping_not_configured', false);
        }

        $order->loadMissing('items');

        $itemsPayload = [];
        foreach ($order->items as $item) {
            $itemsPayload[] = [
                'sku' => $item->sku,
                'name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ];
        }

        // Panggilan provider di luar DB transaction (AD-2 / ARC-P02).
        $providerResult = $this->shippingPort->createShipment(new ShipmentRequest(
            orderNumber: $order->order_number,
            rate: new ShippingRate(
                courier: $courierCode,
                service: $serviceCode,
                cost: $order->shipping_fee,
                etdDays: $etdDays,
            ),
            recipient: [
                'name' => $address['recipient_name'] ?? $order->customer_name,
                'phone' => $recipientPhone,
                'address' => $addressLine,
                'area_code' => $areaCode,
                'postal_code' => $postalCode,
            ],
            items: $itemsPayload,
            idempotencyKey: $idempotencyKey,
        ));

        return DB::transaction(function () use (
            $order,
            $courierCode,
            $serviceCode,
            $packingNotes,
            $idempotencyKey,
            $providerResult,
            $actor,
            $ipAddress,
        ): Shipment {
            $before = ['status' => $order->status->value];
            $now = CarbonImmutable::now();

            $updatedOrder = $this->orderTransitions->apply(
                orderId: $order->id,
                transition: OrderTransition::Pack,
                actor: $actor,
                reason: $packingNotes,
            );

            /** @var Shipment $shipment */
            $shipment = Shipment::query()->firstOrCreate(
                ['idempotency_key' => $idempotencyKey],
                [
                    'order_id' => $updatedOrder->id,
                    'courier' => $courierCode,
                    'service' => $serviceCode,
                    'awb' => $providerResult->awb,
                    'label_url' => $providerResult->labelUrl,
                    'status' => ShipmentStatus::LabelCreated,
                    'packing_notes' => $packingNotes !== null && trim($packingNotes) !== '' ? trim($packingNotes) : null,
                    'packed_at' => $now,
                    'label_created_at' => $now,
                    'packed_by' => $actor->id,
                ],
            );

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: 'shipping.order_packed_and_label_created',
                objectType: 'shipment',
                objectId: (string) $shipment->id,
                before: $before,
                after: [
                    'order_status' => $updatedOrder->status->value,
                    'shipment_status' => $shipment->status->value,
                    'courier' => $shipment->courier,
                    'awb' => $shipment->awb,
                    'label_url' => $shipment->label_url,
                ],
                reason: $packingNotes,
                ipAddress: $ipAddress,
                reference: $shipment->awb ?? $updatedOrder->order_number,
            );

            ShipmentCreated::dispatch(
                eventId: (string) Str::ulid(),
                shipmentId: $shipment->id,
                orderId: $updatedOrder->id,
                orderNumber: $updatedOrder->order_number,
                paymentMethod: $updatedOrder->payment_method->value,
                courier: $shipment->courier,
                awb: $shipment->awb ?? $providerResult->awb,
                occurredAt: $now,
            );

            return $shipment;
        });
    }
}
