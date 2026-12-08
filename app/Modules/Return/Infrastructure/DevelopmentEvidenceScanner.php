<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\EvidenceScanner;
use App\Support\ProviderException;

/** Mock deterministik khusus local/testing, BUKAN antivirus produksi (SEC-08). */
final class DevelopmentEvidenceScanner implements EvidenceScanner
{
    public function assertClean(string $path): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new ProviderException('evidence_scanner_unavailable', false);
        }
        $contents = file_get_contents($path);
        if ($contents === false || str_contains($contents, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE')) {
            throw new ProviderException('evidence_unsafe', false);
        }
    }
}
