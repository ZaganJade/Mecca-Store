<?php

namespace App\Modules\Administration\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Domain\Setting;
use App\Modules\Administration\Domain\SettingsSchema;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Owner mengubah setting PRD §12A secara atomic (AC-15.1, AC-15.7, AC-15.8).
 *
 * Semua perubahan satu kali submit disimpan dalam satu transaksi bersama baris
 * activity log-nya, sehingga konfigurasi dan jejaknya tidak pernah terpisah.
 * Hanya setting yang berubah nilainya yang dicatat (BRULE-26).
 */
final class UpdateSettings
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  array<string, mixed>  $values  nilai per key setting
     * @return list<string> key yang benar-benar berubah
     *
     * @throws AuthorizationException
     */
    public function handle(array $values, User $actor, ?string $ipAddress = null): array
    {
        if ($actor->role !== UserRole::Owner) {
            throw new AuthorizationException('Hanya owner yang boleh mengubah pengaturan toko.');
        }

        return DB::transaction(function () use ($values, $actor, $ipAddress): array {
            $changed = [];

            foreach (SettingsSchema::definitions() as $definition) {
                if (! array_key_exists($definition->key, $values)) {
                    continue;
                }

                $normalized = $definition->normalize($values[$definition->key]);
                $setting = Setting::query()->lockForUpdate()->find($definition->key);
                $before = $setting?->value;

                if ($setting !== null && $before === $normalized) {
                    continue;
                }

                if ($setting === null) {
                    $setting = new Setting(['key' => $definition->key, 'value' => $normalized]);
                } else {
                    $setting->value = $normalized;
                }

                $setting->save();

                $this->auditLog->record(
                    actorId: $actor->id,
                    actorRole: $actor->role->value,
                    action: 'setting.updated',
                    objectType: 'setting',
                    objectId: $definition->key,
                    before: $before === null ? null : ['value' => $before],
                    after: ['value' => $normalized],
                    ipAddress: $ipAddress,
                );

                $changed[] = $definition->key;
            }

            return $changed;
        });
    }
}
