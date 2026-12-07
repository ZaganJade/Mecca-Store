<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Promotion\Contracts\OrderAttribution;
use App\Modules\Promotion\Domain\CampaignAttribution;
use App\Modules\Promotion\Http\Middleware\CaptureCampaignAttribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SessionOrderAttribution implements OrderAttribution
{
    public function __construct(private readonly Request $request) {}

    public function current(): CampaignAttribution
    {
        $data = $this->request->hasSession()
            ? $this->request->session()->get(CaptureCampaignAttribution::SESSION_KEY, [])
            : [];
        $data = is_array($data) ? $data : [];

        return new CampaignAttribution(
            source: CampaignAttribution::clean($data['source'] ?? null) ?? 'Direct/Unknown',
            medium: CampaignAttribution::clean($data['medium'] ?? null),
            campaign: CampaignAttribution::clean($data['campaign'] ?? null),
            referral: CampaignAttribution::clean($data['referral'] ?? null),
        );
    }

    public function record(int $orderId, CampaignAttribution $snapshot, array $voucherCodes = []): void
    {
        // Append-only per order: kunjungan campaign berikutnya tidak menulis ulang.
        DB::table('attributions')->insertOrIgnore([
            'order_id' => $orderId,
            ...$snapshot->toArray(),
            'voucher_codes' => json_encode($voucherCodes, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
