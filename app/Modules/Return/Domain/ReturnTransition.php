<?php

namespace App\Modules\Return\Domain;

/** Matriks FSD 5.3.5; T-R01 hanya melalui SubmitReturn. */
enum ReturnTransition: string
{
    case RequestInformation = 'T-R02';
    case SupplyInformation = 'T-R03';
    case ExpireInformation = 'T-R04';
    case Approve = 'T-R05';
    case Reject = 'T-R06';
    case ShipBack = 'T-R07';
    case Receive = 'T-R08';
    case Inspect = 'T-R09';
    case Complete = 'T-R10';
    case CompleteWithoutPhysicalReturn = 'T-R11';
    case ExpireShipment = 'T-R12';
    case Cancel = 'T-R13';

    /** @return list<ReturnStatus> */
    public function fromStatuses(): array
    {
        return match ($this) {
            self::RequestInformation, self::Approve, self::Reject => [ReturnStatus::Submitted],
            self::SupplyInformation, self::ExpireInformation => [ReturnStatus::NeedInformation],
            self::ShipBack, self::CompleteWithoutPhysicalReturn, self::ExpireShipment => [ReturnStatus::Approved],
            self::Receive => [ReturnStatus::InTransit],
            self::Inspect => [ReturnStatus::Received],
            self::Complete => [ReturnStatus::Inspected],
            self::Cancel => [ReturnStatus::Submitted, ReturnStatus::NeedInformation, ReturnStatus::Approved],
        };
    }

    public function to(): ReturnStatus
    {
        return match ($this) {
            self::RequestInformation => ReturnStatus::NeedInformation,
            self::SupplyInformation => ReturnStatus::Submitted,
            self::ExpireInformation, self::ExpireShipment => ReturnStatus::Expired,
            self::Approve => ReturnStatus::Approved, self::Reject => ReturnStatus::Rejected,
            self::ShipBack => ReturnStatus::InTransit, self::Receive => ReturnStatus::Received,
            self::Inspect => ReturnStatus::Inspected,
            self::Complete, self::CompleteWithoutPhysicalReturn => ReturnStatus::Completed,
            self::Cancel => ReturnStatus::Cancelled,
        };
    }

    public function actorKind(): string
    {
        return match ($this) {
            self::SupplyInformation, self::ShipBack, self::Cancel => 'customer',
            self::ExpireInformation, self::ExpireShipment => 'system',
            self::Complete => 'staff_or_system',
            default => 'staff',
        };
    }
}
