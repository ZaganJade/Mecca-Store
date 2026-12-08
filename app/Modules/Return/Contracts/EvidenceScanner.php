<?php

namespace App\Modules\Return\Contracts;

interface EvidenceScanner
{
    /** Tolak file tidak aman atau scanner tidak tersedia; tidak boleh gagal terbuka. */
    public function assertClean(string $path): void;
}
