<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\CustomerAccounts;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin menonaktifkan/mengaktifkan akun pelanggan atau agen. Menonaktifkan mencabut
 * sesi aktif (SEC-02); mengaktifkan kembali membuka kunci login. Akun anonim tidak dipulihkan.
 */
final class ChangeCustomerAccountStatus implements CustomerAccounts
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function changeStatus(User $actor, User $customer, UserStatus $status, ?string $reason = null, ?string $ipAddress = null): void
    {
        $reason = $reason === null ? null : trim($reason);

        if (! in_array($customer->role, [UserRole::Customer, UserRole::Agent], true)) {
            throw new DomainException('Status hanya dapat diubah untuk akun pelanggan atau agen.');
        }
        if ($status === UserStatus::Locked) {
            throw new DomainException('Penguncian akun hanya terjadi otomatis setelah gagal login berulang.');
        }
        if ($status === UserStatus::Inactive && ($reason === null || $reason === '')) {
            throw new DomainException('Alasan wajib diisi untuk menonaktifkan akun.');
        }
        if ($status === UserStatus::Active && Str::endsWith($customer->email, '@anonymized.invalid')) {
            throw new DomainException('Akun yang sudah dianonimkan tidak dapat diaktifkan kembali.');
        }

        DB::transaction(function () use ($actor, $customer, $status, $reason, $ipAddress): void {
            $customer = User::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $before = $customer->status;

            // Menonaktifkan juga mengganti remember_token agar cookie "Ingat saya" tidak bisa login ulang.
            $customer->forceFill($status === UserStatus::Active
                ? ['status' => $status, 'failed_login_attempts' => 0, 'locked_until' => null]
                : ['status' => $status, 'remember_token' => Str::random(60)])->save();

            if ($status === UserStatus::Inactive) {
                AuthSession::query()->where('user_id', $customer->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                DB::table(config()->string('session.table', 'sessions'))->where('user_id', $customer->id)->delete();
            }

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'identity.customer_status_changed',
                objectType: 'user',
                objectId: (string) $customer->id,
                before: ['status' => $before->value],
                after: ['status' => $status->value],
                reason: $reason,
                ipAddress: $ipAddress,
            );
        });
    }
}
