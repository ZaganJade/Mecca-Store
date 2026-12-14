<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Owner mengubah role/status pengguna internal (UC-023, AKS-09). Safeguard SEC-03:
 * owner tidak mengubah akunnya sendiri dan owner aktif terakhir tidak boleh hilang.
 * Perubahan role atau penonaktifan mencabut sesi terkait (SEC-02).
 */
final class UpdateInternalUser
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function handle(User $owner, User $target, UserRole $role, UserStatus $status, string $reason, ?string $ipAddress = null): bool
    {
        Gate::forUser($owner)->authorize(IdentityAbilities::OWNER_ONLY);

        if (! in_array($target->role, [UserRole::Admin, UserRole::Owner], true) || ! in_array($role, [UserRole::Admin, UserRole::Owner], true)) {
            throw new DomainException('Hanya akun internal (admin/owner) yang dapat diatur di sini.');
        }
        if ($status === UserStatus::Locked) {
            throw new DomainException('Penguncian akun hanya terjadi otomatis setelah gagal login berulang.');
        }
        if (trim($reason) === '') {
            throw new DomainException('Alasan wajib diisi.');
        }
        if ($target->is($owner) && ($role !== $owner->role || $status !== UserStatus::Active)) {
            throw new DomainException('Owner tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.');
        }

        return DB::transaction(function () use ($owner, $target, $role, $status, $reason, $ipAddress): bool {
            $target = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $before = ['role' => $target->role->value, 'status' => $target->status->value];
            $after = ['role' => $role->value, 'status' => $status->value];

            if ($before === $after) {
                return false;
            }

            $losesOwner = $target->role === UserRole::Owner && ($role !== UserRole::Owner || $status !== UserStatus::Active);
            $otherActiveOwners = User::query()
                ->where('role', UserRole::Owner)
                ->where('status', UserStatus::Active)
                ->whereKeyNot($target->id)
                ->lockForUpdate()
                ->count();
            if ($losesOwner && $otherActiveOwners === 0) {
                throw new DomainException('Owner aktif terakhir tidak boleh diturunkan atau dinonaktifkan.');
            }

            // Sesi dicabut di bawah; remember_token diganti agar cookie "Ingat saya" ikut batal.
            $target->forceFill(['role' => $role, 'status' => $status, 'remember_token' => Str::random(60)]
                + ($status === UserStatus::Active ? ['failed_login_attempts' => 0, 'locked_until' => null] : []))->save();

            AuthSession::query()->where('user_id', $target->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table(config()->string('session.table', 'sessions'))->where('user_id', $target->id)->delete();

            $this->auditLog->record(
                actorId: $owner->id,
                actorRole: $owner->role->value,
                action: 'identity.internal_user_updated',
                objectType: 'user',
                objectId: (string) $target->id,
                before: $before,
                after: $after,
                reason: trim($reason),
                ipAddress: $ipAddress,
            );

            return true;
        });
    }
}
