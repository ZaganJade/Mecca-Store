<?php

namespace App\Modules\Order\Domain;

/**
 * Matriks transisi order FSD 5.3.2 (BRULE-28).
 *
 * Transisi yang tidak tercantum di sini ditolak server-side. T-O01 dan T-O02
 * membuat order baru, jadi tidak punya status asal.
 */
enum OrderTransition: string
{
    case PlaceOnline = 'T-O01';
    case PlaceCod = 'T-O02';
    case ConfirmPaid = 'T-O03';
    case Expire = 'T-O04';
    case CancelUnpaid = 'T-O05';
    case StartProcessing = 'T-O06';
    case Hold = 'T-O07';
    case Release = 'T-O08';
    case Pack = 'T-O09';
    case Ship = 'T-O10';
    case Deliver = 'T-O11';
    case FailDelivery = 'T-O12';
    case Reship = 'T-O13';
    case ReturnToSender = 'T-O14';
    case ReceiveReturnedPackage = 'T-O15';
    case Complete = 'T-O16';
    case Cancel = 'T-O17';

    /**
     * @return list<OrderStatus>
     */
    public function allowedFrom(): array
    {
        return match ($this) {
            self::PlaceOnline, self::PlaceCod => [],
            self::ConfirmPaid, self::Expire, self::CancelUnpaid => [OrderStatus::PendingPayment],
            self::StartProcessing => [OrderStatus::Confirmed],
            self::Hold => [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed],
            self::Release => [OrderStatus::OnHold],
            self::Pack => [OrderStatus::Processing],
            self::Ship => [OrderStatus::Packed],
            self::Deliver, self::FailDelivery => [OrderStatus::Shipped],
            self::Reship, self::ReturnToSender => [OrderStatus::DeliveryFailed],
            self::ReceiveReturnedPackage => [OrderStatus::ReturningToSender],
            self::Complete => [OrderStatus::Delivered],
            self::Cancel => [OrderStatus::Confirmed, OrderStatus::OnHold, OrderStatus::Processing, OrderStatus::Packed],
        };
    }

    /**
     * Status tujuan. T-O08 kembali ke status asal yang dicatat di held_from,
     * sehingga tujuannya ditentukan oleh order, bukan oleh transisi.
     */
    public function to(?OrderStatus $heldFrom = null): OrderStatus
    {
        return match ($this) {
            self::PlaceOnline => OrderStatus::PendingPayment,
            self::PlaceCod, self::ConfirmPaid => OrderStatus::Confirmed,
            self::Expire => OrderStatus::Expired,
            self::CancelUnpaid, self::Cancel => OrderStatus::Cancelled,
            self::StartProcessing => OrderStatus::Processing,
            self::Hold => OrderStatus::OnHold,
            self::Release => $heldFrom ?? throw new \LogicException('Order on_hold tanpa held_from.'),
            self::Pack => OrderStatus::Packed,
            self::Ship, self::Reship => OrderStatus::Shipped,
            self::Deliver => OrderStatus::Delivered,
            self::FailDelivery => OrderStatus::DeliveryFailed,
            self::ReturnToSender => OrderStatus::ReturningToSender,
            self::ReceiveReturnedPackage => OrderStatus::ReturnedToSender,
            self::Complete => OrderStatus::Completed,
        };
    }

    /**
     * @return list<ActorType>
     */
    public function actors(): array
    {
        return match ($this) {
            self::PlaceOnline, self::PlaceCod, self::ConfirmPaid, self::Expire, self::Complete => [ActorType::System],
            self::CancelUnpaid, self::Cancel => [ActorType::Customer, ActorType::Admin, ActorType::Owner],
            self::Deliver, self::FailDelivery => [ActorType::System, ActorType::Admin, ActorType::Owner],
            default => [ActorType::Admin, ActorType::Owner],
        };
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::CancelUnpaid, self::Hold, self::Release, self::Cancel], true);
    }

    public function createsOrder(): bool
    {
        return $this->allowedFrom() === [];
    }
}
