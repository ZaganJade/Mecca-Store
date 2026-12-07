<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\EvidenceScanner;
use App\Support\ProviderException;

final class UnavailableEvidenceScanner implements EvidenceScanner
{
    public function assertClean(string $path): void
    {
        throw new ProviderException('evidence_scanner_unavailable', false);
    }
}
