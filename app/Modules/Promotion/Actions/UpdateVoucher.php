<?php

namespace App\Modules\Promotion\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherPeriod;
use App\Modules\Promotion\Domain\VoucherRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengubah kebijakan voucher yang sudah ada (Story 13.1, AC-13.7).
 *
 * Kode voucher tidak diubah agar referensi redemption/order tetap stabil.
 * Perubahan field dan target dicatat lengkap (before/after) di activity log.
 */
final class UpdateVoucher
{
    public function __construct(
        private readonly AuditLog $audit,
        private readonly SyncVoucherTargets $targets,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Voucher $voucher, array $data, ?string $ipAddress = null): Voucher
    {
        Gate::forUser($actor)->authorize(IdentityAbilities::ACCESS_ADMIN);

        $data['per_user_quota'] ??= $voucher->per_user_quota;
        $data = validator($data, VoucherRules::rules($voucher, includeCode: false))->validate();
        $data['is_active'] = (bool) ($data['is_active'] ?? $voucher->is_active);

        [$startsAt, $endsAt] = VoucherPeriod::fromInput(
            (string) $data['starts_at'],
            (string) $data['ends_at'],
        );

        return DB::transaction(function () use ($actor, $voucher, $data, $startsAt, $endsAt, $ipAddress): Voucher {
            $before = VoucherSnapshot::of($voucher);

            $voucher->fill([
                'name' => (string) $data['name'],
                'type' => (string) $data['type'],
                'value' => (int) $data['value'],
                'min_spend' => (int) $data['min_spend'],
                'total_quota' => (int) $data['total_quota'],
                'per_user_quota' => (int) $data['per_user_quota'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'is_active' => (bool) $data['is_active'],
            ])->save();

            /** @var list<array{target_type: string, target_id: int|string}> $targets */
            $targets = (array) ($data['targets'] ?? []);
            $this->targets->handle($voucher, $targets);

            $this->audit->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'voucher.updated',
                objectType: 'voucher',
                objectId: (string) $voucher->id,
                before: $before,
                after: VoucherSnapshot::of($voucher->refresh()),
                ipAddress: $ipAddress,
            );

            return $voucher->load('targets');
        });
    }
}
