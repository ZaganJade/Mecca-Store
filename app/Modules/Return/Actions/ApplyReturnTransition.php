<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Contracts\ReturnRestocks;
use App\Modules\Return\Domain\Events\ReturnApproved;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnTransition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ApplyReturnTransition
{
    public function __construct(private readonly AuditLog $audit, private readonly Settings $settings, private readonly ReturnRestocks $restocks) {}

    /** @param array<string, mixed> $data */
    public function handle(int $returnId, ReturnTransition $transition, ?User $actor, array $data = []): ReturnCase
    {
        return DB::transaction(function () use ($returnId, $transition, $actor, $data): ReturnCase {
            $case = ReturnCase::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            $kind = $transition->actorKind();
            if ($kind === 'customer') {
                abort_unless($actor !== null && $case->customer_id === $actor->id, 404);
                Gate::forUser($actor)->authorize('shop');
            } elseif ($kind === 'system') {
                abort_unless($actor === null, 403);
            } else {
                if ($actor === null) {
                    abort_unless($kind === 'staff_or_system', 403);
                } else {
                    Gate::forUser($actor)->authorize('access-admin');
                }
            }
            if (! in_array($case->status, $transition->fromStatuses(), true)) {
                throw ValidationException::withMessages(['status' => 'Transisi tidak tersedia dari status '.$case->status->label().'.']);
            }
            validator($data, ['reason' => ['nullable', 'string', 'max:2000']])->validate();
            $reason = isset($data['reason']) ? trim($data['reason']) : null;
            $changes = [];
            if (in_array($transition, [ReturnTransition::RequestInformation, ReturnTransition::Reject], true) && ($reason === null || $reason === '')) {
                throw ValidationException::withMessages(['reason' => 'Alasan keputusan wajib diisi.']);
            }
            switch ($transition) {
                case ReturnTransition::RequestInformation:
                    $changes = [
                        'decision_reason' => $reason, 'response_due_at' => $this->deadline($data['deadline'] ?? null),
                        'info_request_evidence_count' => $case->evidence()->count(),
                    ];
                    break;
                case ReturnTransition::SupplyInformation:
                    if ($case->response_due_at === null || ! $case->response_due_at->isFuture()) {
                        throw ValidationException::withMessages(['status' => 'Batas waktu melengkapi informasi sudah berakhir.']);
                    }
                    if ($case->evidence()->count() < (int) $this->settings->get('return.min_photos')
                        || (($reason === null || $reason === '') && $case->evidence()->count() <= $case->info_request_evidence_count)) {
                        throw ValidationException::withMessages(['photos' => 'Tambahkan bukti atau penjelasan yang diminta toko.']);
                    }
                    $changes['response_due_at'] = null;
                    break;
                case ReturnTransition::Approve:
                    validator($data, [
                        'resolution' => ['required', 'in:refund,replacement'],
                        'requires_physical_return' => ['required', 'boolean'],
                    ])->validate();
                    $physical = (bool) $data['requires_physical_return'];
                    $changes = [
                        'resolution' => $data['resolution'], 'requires_physical_return' => $physical,
                        'ship_back_due_at' => $physical ? $this->deadline($data['deadline'] ?? null) : null,
                        'decision_reason' => $reason,
                    ];
                    break;
                case ReturnTransition::Reject:
                    $changes = ['resolution' => 'rejected', 'decision_reason' => $reason];
                    break;
                case ReturnTransition::ShipBack:
                    validator($data, ['awb' => ['required', 'string', 'max:150']])->validate();
                    if ($case->requires_physical_return !== true || $case->ship_back_due_at === null || ! $case->ship_back_due_at->isFuture()) {
                        throw ValidationException::withMessages(['awb' => 'Pengiriman balik tidak tersedia atau sudah melewati batas waktu.']);
                    }
                    $changes['return_awb'] = trim($data['awb']);
                    break;
                case ReturnTransition::Receive:
                    if ($case->return_awb === null || $case->requires_physical_return !== true) {
                        throw ValidationException::withMessages(['status' => 'Belum ada pengiriman balik fisik yang dapat diterima.']);
                    }
                    break;
                case ReturnTransition::Inspect:
                    if (! in_array($case->inspection_result, ['resellable', 'not_resellable'], true)
                        || ! in_array($case->resolution, ['refund', 'replacement'], true)
                        || $case->inspections()->count() !== $case->items()->count()
                        || (int) $case->inspections()->sum('quantity') !== (int) $case->items()->sum('quantity')) {
                        throw ValidationException::withMessages(['inspection' => 'Hasil inspeksi semua item harus dicatat melalui aksi inspeksi terlebih dahulu.']);
                    }
                    break;
                case ReturnTransition::Complete:
                case ReturnTransition::CompleteWithoutPhysicalReturn:
                    // Hanya aksi finalisasi pemilik resolusi yang mengisi proof ini
                    // setelah transaksi refund/replacement nyata berhasil (12.4/12.5).
                    if ($case->resolution_completed_at === null || $case->resolution_reference === null) {
                        throw ValidationException::withMessages(['resolution' => 'Refund atau replacement belum memiliki hasil transaksi yang terkonfirmasi.']);
                    }
                    foreach ($case->inspections()->where('result', 'resellable')->get() as $inspection) {
                        $receipt = $this->restocks->forInspection($inspection->id);
                        if ($receipt === null || $receipt->productVariantId !== $inspection->product_variant_id || $receipt->quantity !== $inspection->quantity) {
                            throw ValidationException::withMessages(['resolution' => 'Movement RETURN hasil inspeksi masih menunggu pemrosesan.']);
                        }
                    }
                    if ($transition === ReturnTransition::CompleteWithoutPhysicalReturn) {
                        if ($case->requires_physical_return !== false) {
                            throw ValidationException::withMessages(['status' => 'Retur fisik harus diterima dan diinspeksi terlebih dahulu.']);
                        }
                        $changes['restock_decision'] = 'not_restocked';
                    }
                    break;
                case ReturnTransition::ExpireInformation:
                    if ($case->response_due_at === null || $case->response_due_at->isFuture()) {
                        throw ValidationException::withMessages(['status' => 'Batas waktu informasi belum berakhir.']);
                    }
                    break;
                case ReturnTransition::ExpireShipment:
                    if ($case->requires_physical_return !== true || $case->ship_back_due_at === null || $case->ship_back_due_at->isFuture()) {
                        throw ValidationException::withMessages(['status' => 'Batas waktu pengiriman balik belum berakhir.']);
                    }
                    break;
                case ReturnTransition::Cancel:
                    if ($case->return_awb !== null) {
                        throw ValidationException::withMessages(['status' => 'Retur tidak dapat dibatalkan setelah barang dikirim balik.']);
                    }
                    break;
            }
            $before = $case->status;
            $case->forceFill([...$changes, 'status' => $transition->to()])->save();
            $case->history()->create([
                'transition' => $transition->value, 'from_status' => $before->value, 'to_status' => $case->status->value,
                'actor_id' => $actor?->id, 'reason' => $reason, 'created_at' => now(),
            ]);
            $this->audit->record(
                actorId: $actor?->id, actorRole: $actor?->role->value ?? 'system', action: 'return.transition',
                objectType: 'return', objectId: (string) $case->id, before: ['status' => $before->value],
                after: ['status' => $case->status->value, 'transition' => $transition->value, 'resolution' => $case->resolution],
                reason: $reason, reference: $case->return_number,
            );
            if ($transition === ReturnTransition::Approve) {
                ReturnApproved::dispatch(
                    (string) Str::ulid(), $case->id, $case->order_id, $case->return_number,
                    $case->resolution, $case->requires_physical_return, CarbonImmutable::now(),
                );
            }

            return $case->refresh();
        }, 3);
    }

    private function deadline(mixed $value): CarbonImmutable
    {
        validator(['deadline' => $value], ['deadline' => ['required', 'string', 'date']])->validate();
        // Admin menetapkan batas secara eksplisit (WIB), bukan angka kebijakan rekaan.
        $deadline = CarbonImmutable::parse($value, 'Asia/Jakarta')->utc();
        if (! $deadline->isFuture()) {
            throw ValidationException::withMessages(['deadline' => 'Batas waktu harus setelah waktu sekarang (WIB).']);
        }

        return $deadline;
    }
}
