<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\ReturnableOrders;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Infrastructure\PrivateEvidenceStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SubmitReturn
{
    public function __construct(
        private readonly ReturnableOrders $orders,
        private readonly ReturnEligibility $eligibility,
        private readonly Settings $settings,
        private readonly PrivateEvidenceStore $evidence,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @param  array{items: list<array{order_item_id: int, quantity: int}>, reason_code: string, reason: string, requested_resolution: string}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function handle(User $actor, string $number, array $data, array $photos): ReturnCase
    {
        Gate::forUser($actor)->authorize('shop');
        $order = $this->orders->findOwned($number, $actor->id);
        abort_if($order === null, 404);
        $this->eligibility->assertWithinWindow($order);
        $minPhotos = (int) $this->settings->get('return.min_photos');
        $maxFiles = (int) $this->settings->get('upload.max_files');
        $maxKb = (int) $this->settings->get('upload.max_mb') * 1024;
        if ($maxFiles <= 0 || $maxKb <= 0 || $minPhotos < 0 || $maxFiles < $minPhotos) {
            throw ValidationException::withMessages(['photos' => 'Kebijakan bukti belum dikonfigurasi. Hubungi toko.']);
        }
        validator([...$data, 'photos' => $photos], [
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'reason_code' => ['required', 'in:defective,wrong_item,size,changed_mind'],
            'reason' => ['required', 'string', 'max:2000'],
            'requested_resolution' => ['required', 'in:refund,replacement'],
            'photos' => ['array', 'min:'.$minPhotos, 'max:'.$maxFiles],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ])->validate();
        $stored = [];
        try {
            foreach ($photos as $photo) {
                $stored[] = $this->evidence->store($photo);
            }

            return DB::transaction(function () use ($actor, $number, $data, $stored): ReturnCase {
                // Order lock menyerialisasi semua pengajuan pada order yang sama.
                $order = $this->orders->findOwned($number, $actor->id);
                abort_if($order === null, 404);
                $expires = $this->eligibility->assertWithinWindow($order);
                $eligible = $this->eligibility->quantities($order);
                $items = array_column($order->items, null, 'id');
                $lines = [];
                foreach ($data['items'] as $line) {
                    $item = $items[$line['order_item_id']] ?? null;
                    if ($item === null || $line['quantity'] > ($eligible[$line['order_item_id']] ?? 0)) {
                        throw ValidationException::withMessages(['items.'.$line['order_item_id'] => 'Item bukan milik pesanan ini atau jumlah melebihi sisa yang boleh diretur.']);
                    }
                    // Distribusikan sisa rupiah ke unit pertama; beberapa retur
                    // parsial tetap tidak melebihi nilai snapshot baris asal.
                    $usedQuantity = $item['quantity'] - $eligible[$item['id']];
                    $amount = intdiv($item['line_total'], $item['quantity']) * $line['quantity']
                        + min($line['quantity'], max(0, $item['line_total'] % $item['quantity'] - $usedQuantity));
                    $lines[] = [
                        'order_item_id' => $item['id'], 'product_variant_id' => $item['sku_id'], 'sku' => $item['sku'],
                        'product_name' => $item['name'], 'quantity' => $line['quantity'], 'eligible_item_amount' => $amount,
                    ];
                }
                $case = ReturnCase::query()->create([
                    'return_number' => 'RET-'.now()->format('Ymd').'-'.Str::ulid(),
                    'order_id' => $order->id, 'customer_id' => $actor->id, 'status' => ReturnStatus::Submitted,
                    'reason_code' => $data['reason_code'], 'reason' => $data['reason'],
                    'requested_resolution' => $data['requested_resolution'], 'delivered_at' => $order->deliveredAt,
                    'window_expires_at' => $expires,
                ]);
                $case->items()->createMany($lines);
                $case->evidence()->createMany(array_map(fn (array $photo): array => [
                    ...$photo, 'uploaded_by' => $actor->id, 'created_at' => now(),
                ], $stored));
                $case->history()->create([
                    'transition' => 'T-R01', 'from_status' => null, 'to_status' => ReturnStatus::Submitted->value,
                    'actor_id' => $actor->id, 'created_at' => now(),
                ]);
                $this->audit->record(
                    actorId: $actor->id, actorRole: $actor->role->value, action: 'return.submitted',
                    objectType: 'return', objectId: (string) $case->id,
                    after: ['return_number' => $case->return_number, 'status' => $case->status->value, 'reason_code' => $case->reason_code],
                );

                return $case;
            }, 3);
        } catch (Throwable $exception) {
            foreach ($stored as $photo) {
                Storage::disk('private')->delete($photo['path']);
            }
            throw $exception;
        }
    }
}
