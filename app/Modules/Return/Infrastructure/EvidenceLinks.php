<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Return\Domain\ReturnEvidence;
use Illuminate\Support\Facades\URL;

final class EvidenceLinks
{
    public function __construct(private readonly Settings $settings) {}

    public function temporary(ReturnEvidence $evidence): ?string
    {
        $minutes = $this->settings->get('security.evidence_url_minutes');
        // Hanya default teknis prototipe lokal; tidak di-seed sebagai kebijakan
        // produksi. Produksi wajib memiliki nilai yang ditetapkan owner.
        if ($minutes === null && app()->environment('local', 'testing')) {
            $minutes = 5;
        }
        if (! is_int($minutes) || $minutes <= 0) {
            return null;
        }

        return URL::temporarySignedRoute('returns.evidence', now()->addMinutes($minutes), ['evidence' => $evidence->id]);
    }
}
