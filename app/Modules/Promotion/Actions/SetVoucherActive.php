<?php

namespace App\Modules\Promotion\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Promotion\Domain\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengaktifkan atau menonaktifkan voucher tanpa menghapus riwayatnya
 * (Story 13.1, PBI task "aktif/nonaktif"). Perubahan dicatat ke activity log.
 */
final class SetVoucherActive
{
    public function __construct(private readonly AuditLog $audit) {}

    public function handle(User $actor, Voucher $voucher, bool $isActive, ?string $ipAddress = null): Voucher
    {
        Gate::forUser($actor)->authorize(IdentityAbilities::ACCESS_ADMIN);

        return DB::transaction(function () use ($actor, $voucher, $isActive, $ipAddress): Voucher {
            if ($voucher->is_active === $isActive) {
                return $voucher;
            }

            $before = VoucherSnapshot::of($voucher);

            $voucher->forceFill(['is_active' => $isActive])->save();

            $this->audit->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: $isActive ? 'voucher.activated' : 'voucher.deactivated',
                objectType: 'voucher',
                objectId: (string) $voucher->id,
                before: $before,
                after: VoucherSnapshot::of($voucher->refresh()),
                ipAddress: $ipAddress,
            );

            return $voucher;
        });
    }
}
