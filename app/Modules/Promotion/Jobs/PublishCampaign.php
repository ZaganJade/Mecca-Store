<?php

namespace App\Modules\Promotion\Jobs;

use App\Modules\Promotion\Contracts\SocialPublicationRequest;
use App\Modules\Promotion\Contracts\SocialPublisherPort;
use App\Modules\Promotion\Domain\CampaignPublication;
use App\Support\ProviderException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Publikasi campaign ke sosial di background (AC-16.2, ARC-P04). Error provider
 * hanya mengubah status riwayat; campaign dan tautannya tetap berlaku.
 */
final class PublishCampaign implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $publicationId) {}

    public function handle(SocialPublisherPort $publisher): void
    {
        $publication = CampaignPublication::query()->with('campaign')->find($this->publicationId);

        if ($publication === null || $publication->status !== CampaignPublication::STATUS_QUEUED) {
            return;
        }

        $publication->increment('attempts');
        $campaign = $publication->campaign;

        try {
            // Di luar transaksi DB (AD-2); kunci idempotensi sama untuk setiap percobaan.
            $result = $publisher->publish(new SocialPublicationRequest(
                channel: $publication->channel,
                caption: (string) $campaign->caption,
                mediaPaths: [],
                campaignUrl: $campaign->link(),
                idempotencyKey: $campaign->idempotency_key,
            ));
        } catch (ProviderException $e) {
            if ($e->retryable && $this->attempts() < $this->tries) {
                $this->release(60 * $this->attempts());

                return;
            }

            $this->markFailed($e->errorCode);

            return;
        }

        DB::transaction(function () use ($publication, $campaign, $result): void {
            $publication->update([
                'status' => CampaignPublication::STATUS_PUBLISHED,
                'mode' => $result->mode,
                'post_ref' => $result->postRef,
                'error_code' => null,
                'published_at' => now(),
            ]);
            $campaign->forceFill(['mode' => $result->mode, 'post_ref' => $result->postRef])->save();
        });
    }

    public function failed(Throwable $exception): void
    {
        $this->markFailed($exception instanceof ProviderException ? $exception->errorCode : 'unexpected_error');
    }

    private function markFailed(string $errorCode): void
    {
        CampaignPublication::query()
            ->whereKey($this->publicationId)
            ->where('status', CampaignPublication::STATUS_QUEUED)
            ->update(['status' => CampaignPublication::STATUS_FAILED, 'error_code' => $errorCode]);
    }
}
