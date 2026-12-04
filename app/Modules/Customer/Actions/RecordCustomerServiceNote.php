<?php

namespace App\Modules\Customer\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Customer\Domain\CustomerServiceNote;
use App\Modules\Identity\Domain\Enums\UserRole;
use DomainException;

/**
 * Admin mencatat catatan layanan untuk seorang pelanggan (FR-032, UC-017).
 * Catatan bersifat append-only dan tercatat di activity log (BRULE-26).
 */
final class RecordCustomerServiceNote
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function handle(User $actor, User $customer, string $note, ?string $orderNumber = null): CustomerServiceNote
    {
        if (! $actor->role->isStaff()) {
            throw new DomainException('Hanya admin atau owner yang boleh mencatat layanan.');
        }

        if ($customer->role !== UserRole::Customer && $customer->role !== UserRole::Agent) {
            throw new DomainException('Catatan layanan hanya untuk pelanggan atau agen.');
        }

        $record = CustomerServiceNote::query()->create([
            'customer_id' => $customer->id,
            'author_id' => $actor->id,
            'note' => trim($note),
            'order_number' => $orderNumber,
        ]);

        $this->auditLog->record(
            actorId: $actor->id,
            actorRole: $actor->role->value,
            action: 'customer.note_recorded',
            objectType: 'customer',
            objectId: (string) $customer->id,
            after: ['note_id' => $record->id, 'order_number' => $orderNumber],
        );

        return $record;
    }
}
