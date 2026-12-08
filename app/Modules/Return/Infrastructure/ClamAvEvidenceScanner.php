<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\EvidenceScanner;
use App\Support\ProviderException;
use Illuminate\Support\Facades\Process;
use Throwable;

final class ClamAvEvidenceScanner implements EvidenceScanner
{
    public function assertClean(string $path): void
    {
        try {
            $result = Process::timeout(30)->run([(string) config('services.evidence_scanner.binary', 'clamscan'), '--no-summary', $path]);
        } catch (Throwable) {
            throw new ProviderException('evidence_scanner_unavailable', true);
        }
        if (! $result->successful()) {
            throw new ProviderException($result->exitCode() === 1 ? 'evidence_unsafe' : 'evidence_scanner_unavailable', $result->exitCode() !== 1);
        }
    }
}
