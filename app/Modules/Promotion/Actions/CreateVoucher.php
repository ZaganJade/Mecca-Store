<?php

namespace App\Modules\Promotion\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherPeriod;
use App\Modules\Promotion\Domain\VoucherRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Membuat voucher diskon item atau subsidi ongkir (Story 13.1, AC-13.1).
 *
 * Owner dan admin operasional boleh membuat promosi (FSD 2.4). Pembuatan
 * voucher dan targetnya berada dalam satu transaksi; perubahan dicatat ke
 * activity log (AC-13.7).
 */
final class CreateVoucher
{
    public function __construct(
        private readonly AuditLog $audit,
        private readonly Settings $settings,
        private readonly SyncVoucherTargets $targets,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data, ?string $ipAddress = null): Voucher
    {
        Gate::forUser($actor)->authorize(IdentityAbilities::ACCESS_ADMIN);

        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));
        $data['per_user_quota'] ??= max(1, (int) $this->settings->get('promo.default_per_user_limit', 1));
        $data = validator($data, VoucherRules::rules())->validate();
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        [$startsAt, $endsAt] = VoucherPeriod::fromInput(
            (string) $data['starts_at'],
            (string) $data['ends_at'],
        );

        return DB::transaction(function () use ($actor, $data, $startsAt, $endsAt, $ipAddress): Voucher {
            $voucher = Voucher::query()->create([
                'code' => (string) $data['code'],
                'name' => (string) $data['name'],
                'type' => (string) $data['type'],
                'value' => (int) $data['value'],
                'min_spend' => (int) $data['min_spend'],
                'total_quota' => (int) $data['total_quota'],
                'per_user_quota' => (int) $data['per_user_quota'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'is_active' => (bool) $data['is_active'],
                'created_by' => $actor->id,
            ]);

            /** @var list<array{target_type: string, target_id: int|string}> $targets */
            $targets = (array) ($data['targets'] ?? []);
            $this->targets->handle($voucher, $targets);

            $this->audit->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'voucher.created',
                objectType: 'voucher',
                objectId: (string) $voucher->id,
                after: VoucherSnapshot::of($voucher->refresh()),
                ipAddress: $ipAddress,
            );

            return $voucher->load('targets');
        });
    }
}
