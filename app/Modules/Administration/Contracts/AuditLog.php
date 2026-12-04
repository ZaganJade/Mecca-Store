<?php

namespace App\Modules\Administration\Contracts;

interface AuditLog
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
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
    ): void;
}
