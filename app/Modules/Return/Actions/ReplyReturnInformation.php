<?php

namespace App\Modules\Return\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use App\Modules\Return\Infrastructure\PrivateEvidenceStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ReplyReturnInformation
{
    public function __construct(
        private readonly Settings $settings,
        private readonly PrivateEvidenceStore $files,
        private readonly ApplyReturnTransition $transitions,
    ) {}

    /** @param list<UploadedFile> $photos */
    public function handle(User $actor, int $returnId, ?string $reason, array $photos): ReturnCase
    {
        Gate::forUser($actor)->authorize('shop');
        $case = ReturnCase::query()->where('customer_id', $actor->id)->whereKey($returnId)->firstOrFail();
        if ($case->status !== ReturnStatus::NeedInformation) {
            throw ValidationException::withMessages(['status' => 'Retur tidak sedang meminta informasi tambahan.']);
        }
        if ($case->response_due_at === null || ! $case->response_due_at->isFuture()) {
            throw ValidationException::withMessages(['status' => 'Batas waktu melengkapi informasi sudah berakhir.']);
        }
        $maxFiles = (int) $this->settings->get('upload.max_files');
        $maxKb = (int) $this->settings->get('upload.max_mb') * 1024;
        if ($maxFiles <= 0 || $maxKb <= 0) {
            throw ValidationException::withMessages(['photos' => 'Kebijakan bukti belum dikonfigurasi. Hubungi toko.']);
        }
        validator(['reason' => $reason, 'photos' => $photos], [
            'reason' => ['nullable', 'string', 'max:2000'], 'photos' => ['array', 'max:'.$maxFiles],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ])->validate();
        $stored = [];
        try {
            foreach ($photos as $photo) {
                $stored[] = $this->files->store($photo);
            }

            return DB::transaction(function () use ($actor, $returnId, $reason, $stored, $maxFiles): ReturnCase {
                $case = ReturnCase::query()->where('customer_id', $actor->id)->whereKey($returnId)->lockForUpdate()->firstOrFail();
                if ($case->evidence()->count() + count($stored) > $maxFiles) {
                    throw ValidationException::withMessages(['photos' => 'Jumlah seluruh foto melebihi batas bukti retur.']);
                }
                $case->evidence()->createMany(array_map(fn (array $file): array => [
                    ...$file, 'uploaded_by' => $actor->id, 'created_at' => now(),
                ], $stored));

                return $this->transitions->handle($case->id, ReturnTransition::SupplyInformation, $actor, ['reason' => $reason]);
            }, 3);
        } catch (Throwable $exception) {
            foreach ($stored as $file) {
                Storage::disk('private')->delete($file['path']);
            }
            throw $exception;
        }
    }
}
