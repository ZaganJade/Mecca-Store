<?php

namespace App\Modules\Administration\Infrastructure;

/**
 * Defends free-text audit reasons against accidentally recorded credentials.
 * Existing rows are also masked at presentation time by ActivityLogResource.
 */
final class AuditTextMasker
{
    public static function mask(?string $reason): ?string
    {
        if ($reason === null) {
            return null;
        }

        $masked = preg_replace(
            '/\\b(password|password_confirmation|current_password|token|secret|api[_-]?key|authorization)\\b\\s*[:=]\\s*([^\\s,;]+)/i',
            '$1=[REDACTED]',
            $reason,
        ) ?? $reason;

        return preg_replace('/\\bBearer\\s+[A-Za-z0-9._~+\\/-]+/i', 'Bearer [REDACTED]', $masked) ?? $masked;
    }
}
