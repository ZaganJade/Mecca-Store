<?php

namespace App\Modules\Promotion\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Promotion\Contracts\SocialPublicationRequest;
use App\Modules\Promotion\Contracts\SocialPublisherPort;
use App\Modules\Promotion\Domain\Campaign;
use App\Modules\Promotion\Domain\CampaignPublication;
use App\Modules\Promotion\Jobs\PublishCampaign;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateManualCampaign
{
    public function __construct(private readonly SocialPublisherPort $publisher, private readonly AuditLog $audit) {}

    /** @param array{name: string, source: string, medium: string, destination_path: string, caption?: string|null, idempotency_key: string} $data */
    public function handle(User $actor, array $data): Campaign
    {
        Gate::forUser($actor)->authorize('publish-campaign');
        // Server-side guard juga berlaku untuk pemanggil service (bukan hanya form).
        validator($data, [
            'name' => ['required', 'string', 'max:120'],
            'source' => ['required', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,99}\z/'],
            'medium' => ['required', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,99}\z/'],
            'destination_path' => ['required', 'regex:/\A\/[a-zA-Z0-9\/_-]*\z/', 'max:255'],
            'caption' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'uuid'],
        ])->validate();
        if (str_starts_with($data['destination_path'], '//')) {
            throw ValidationException::withMessages(['destination_path' => 'Gunakan path dalam toko, bukan URL eksternal.']);
        }
        $existing = Campaign::query()->where('idempotency_key', $data['idempotency_key'])->first();
        if ($existing !== null) {
            abort_unless($existing->created_by === $actor->id, 409);

            return $existing;
        }

        $campaign = new Campaign([
            ...$data, 'code' => (string) Str::ulid(), 'created_by' => $actor->id,
        ]);

        // Tanpa kredensial owner: port manual dipanggil di luar transaksi DB dan tidak
        // mengirim jaringan. Dengan kredensial: publikasi diantrekan (Story 16.2).
        $queued = CampaignPublication::apiEnabled();
        $result = $queued ? null : $this->publisher->publish(new SocialPublicationRequest(
            channel: $data['source'], caption: $data['caption'] ?? '',
            mediaPaths: [], campaignUrl: $campaign->link(), idempotencyKey: $data['idempotency_key'],
        ));

        try {
            return DB::transaction(function () use ($campaign, $result, $actor): Campaign {
                $campaign->forceFill(['mode' => $result->mode ?? 'manual', 'post_ref' => $result?->postRef])->save();
                if ($result === null) {
                    $publication = $campaign->publications()->create([
                        'channel' => $campaign->source, 'status' => CampaignPublication::STATUS_QUEUED,
                    ]);
                    PublishCampaign::dispatch($publication->id)->afterCommit();
                }
                $this->audit->record(
                    actorId: $actor->id, actorRole: $actor->role->value,
                    action: 'campaign.manual_link_created', objectType: 'campaign', objectId: (string) $campaign->id,
                    after: ['code' => $campaign->code, 'source' => $campaign->source, 'mode' => $campaign->mode],
                );

                return $campaign;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = Campaign::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing === null) {
                throw $exception;
            }
            abort_unless($existing->created_by === $actor->id, 409);

            return $existing;
        }
    }
}
