<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Return\Domain\InspectionResult;
use App\Modules\Return\Domain\ReturnCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class InspectReturnItems
{
    public function __construct(private readonly InspectReturnedItem $inspect) {}

    /** @param list<array{return_item_id: int, result: string, notes?: string|null}> $lines */
    public function handle(User $actor, int $returnId, array $lines): ReturnCase
    {
        Gate::forUser($actor)->authorize('access-admin');
        validator(['items' => $lines], [
            'items' => ['required', 'array', 'min:1'],
            'items.*.return_item_id' => ['required', 'integer', 'distinct'],
            'items.*.result' => ['required', Rule::enum(InspectionResult::class)],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $returnId, $lines): ReturnCase {
            $case = ReturnCase::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            $items = $case->items()->get()->keyBy('id');
            if (count($lines) !== $items->count()) {
                throw ValidationException::withMessages(['inspection' => 'Catat hasil inspeksi seluruh item pengajuan.']);
            }
            foreach ($lines as $line) {
                $item = $items->get($line['return_item_id']);
                if ($item === null || $item->product_variant_id === null) {
                    throw ValidationException::withMessages(['inspection' => 'Item bukan milik retur ini atau SKU tidak tersedia.']);
                }
                $this->inspect->handle(
                    $actor, $case->id, $case->return_number, $item->product_variant_id, $item->quantity,
                    InspectionResult::from($line['result']), $line['notes'] ?? null, $item->id,
                );
            }

            return $case->refresh();
        }, 3);
    }
}
