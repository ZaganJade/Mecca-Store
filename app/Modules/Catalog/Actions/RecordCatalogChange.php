<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;

final class RecordCatalogChange
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  array<string, mixed>|null  $before
     */
    public function record(User $actor, string $operation, Category|Product $subject, ?array $before = null): void
    {
        $objectType = $subject instanceof Category ? 'category' : 'product';

        $this->auditLog->record(
            actorId: $actor->id,
            actorRole: $actor->role->value,
            action: "catalog.{$objectType}.{$operation}",
            objectType: $objectType,
            objectId: (string) $subject->id,
            before: $before,
            after: $subject->only($subject->getFillable()),
        );
    }
}
