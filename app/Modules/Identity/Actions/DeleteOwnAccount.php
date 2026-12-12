<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Checkout\Contracts\CustomerCarts;
use App\Modules\Customer\Contracts\CustomerPersonalData;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use App\Modules\Order\Contracts\CustomerOrderHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Hapus akun sendiri dari pengaturan profil. Hanya pelanggan/agen: staf
 * ditolak agar akses owner terakhir tidak hilang (SEC-03). Akun yang
 * direferensikan order dianonimkan, bukan dihapus; snapshot di order tetap
 * disimpan untuk kepentingan transaksi (SEC-09).
 */
final class DeleteOwnAccount
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly CustomerOrderHistory $orders,
        private readonly CustomerCarts $carts,
        private readonly CustomerPersonalData $personalData,
    ) {}

    public function handle(User $user, ?string $ipAddress = null): void
    {
        Gate::forUser($user)->authorize(IdentityAbilities::SHOP);

        DB::transaction(function () use ($user, $ipAddress): void {
            $before = $user->status->value;
            $anonymize = $this->orders->exists($user->id);

            // Sesi di database bisa menyimpan draft checkout berisi nama dan alamat.
            DB::table(config()->string('session.table', 'sessions'))->where('user_id', $user->id)->delete();

            if ($anonymize) {
                $this->anonymize($user);
            } else {
                $this->carts->forget($user->id);
                $user->delete();
            }

            $this->auditLog->record(
                // Baris user yang dihapus tidak bisa dirujuk FK actor_id.
                actorId: $anonymize ? $user->id : null,
                actorRole: $user->role->value,
                action: $anonymize ? 'identity.account_anonymized' : 'identity.account_deleted',
                objectType: 'user',
                objectId: (string) $user->id,
                before: ['status' => $before],
                after: $anonymize ? ['status' => UserStatus::Inactive->value] : null,
                ipAddress: $ipAddress,
            );
        });
    }

    private function anonymize(User $user): void
    {
        $user->forceFill([
            'name' => 'Pelanggan terhapus',
            'email' => sprintf('deleted-%d-%s@anonymized.invalid', $user->id, Str::lower(Str::random(10))),
            'phone' => null,
            'email_verified_at' => null,
            'password' => Str::random(64),
            'remember_token' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'status' => UserStatus::Inactive,
        ])->save();

        // Login passkey tidak memeriksa status akun, jadi passkey ikut dicabut.
        $user->passkeys()->delete();
        AuthSession::query()->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $this->personalData->erase($user->id);
    }
}
