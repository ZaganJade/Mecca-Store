<?php

namespace App\Modules\Pricing\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Domain\Events\HppVersionPublished;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\HppVersion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menerbitkan versi HPP baru untuk satu SKU (FR-026, FR-027).
 *
 * Versi lama tidak pernah diubah; perubahan komponen selalu menjadi versi baru
 * dengan tanggal efektif, sehingga snapshot order lama tetap (BRULE-14, AC-04).
 */
final class PublishHppVersion
{
    public function __construct(
        private readonly Settings $settings,
        private readonly AuditLog $auditLog,
    ) {}

    /**
     * @param  list<array{component: HppComponentType, amount: int, label?: string|null}>  $components
     */
    public function handle(
        ProductVariant $variant,
        array $components,
        CarbonImmutable $effectiveFrom,
        User $actor,
        ?string $notes = null,
    ): HppVersion {
        /** @var list<string> $required */
        $required = $this->settings->get('hpp.required_components', []);
        $present = array_map(fn (array $row): string => $row['component']->value, $components);
        $isComplete = array_diff($required, $present) === [];
        $total = array_sum(array_map(fn (array $row): int => $row['amount'], $components));

        return DB::transaction(function () use ($variant, $components, $effectiveFrom, $actor, $notes, $isComplete, $total): HppVersion {
            ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->first();

            $previous = HppVersion::query()
                ->where('product_variant_id', $variant->id)
                ->orderByDesc('version_no')
                ->first();

            $version = HppVersion::query()->create([
                'product_variant_id' => $variant->id,
                'version_no' => ($previous->version_no ?? 0) + 1,
                'effective_from' => $effectiveFrom->utc(),
                'total' => $total,
                'is_complete' => $isComplete,
                'notes' => $notes,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $version->components()->createMany(array_map(fn (array $row): array => [
                'component' => $row['component'],
                'label' => $row['label'] ?? $row['component']->label(),
                'amount' => $row['amount'],
            ], $components));

            $this->auditLog->record(
                actorRole: $actor->role->value,
                actorId: $actor->id,
                action: 'hpp.version_published',
                objectType: 'sku',
                objectId: $variant->sku,
                before: $previous !== null ? ['version_no' => $previous->version_no, 'total' => $previous->total] : null,
                after: [
                    'version_no' => $version->version_no,
                    'total' => $total,
                    'is_complete' => $isComplete,
                    'effective_from' => $version->effective_from->toIso8601String(),
                    'components' => array_map(fn (array $row): array => [
                        'component' => $row['component']->value,
                        'amount' => $row['amount'],
                    ], $components),
                ],
                reason: $notes,
            );

            event(new HppVersionPublished(
                eventId: (string) Str::ulid(),
                hppVersionId: $version->id,
                skuId: $variant->id,
                total: $total,
                isComplete: $isComplete,
                effectiveFrom: $version->effective_from,
                occurredAt: now(),
            ));

            return $version->load('components');
        });
    }
}
