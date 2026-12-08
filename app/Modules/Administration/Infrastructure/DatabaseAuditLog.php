<?php

namespace App\Modules\Administration\Infrastructure;

use App\Modules\Administration\Contracts\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseAuditLog implements AuditLog
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    public function record(
        ?int $actorId,
        ?string $actorRole,
        string $action,
        string $objectType,
        ?string $objectId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $reference = null,
    ): void {
        DB::table('activity_logs')->insert([
            'id' => (string) Str::ulid(),
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'reference' => $reference,
            'before_state' => $before !== null ? json_encode($this->sanitize($before)) : null,
            'after_state' => $after !== null ? json_encode($this->sanitize($after)) : null,
            'reason' => AuditTextMasker::mask($reason),
            'ip_address_masked' => $this->maskIp($ipAddress),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';

                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $clean;
    }

    private function maskIp(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = 'xxx';

            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return '[masked IPv6]';
        }

        return Str::mask($ip, '*', -6);
    }
}
