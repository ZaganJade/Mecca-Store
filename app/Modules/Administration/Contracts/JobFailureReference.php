<?php

namespace App\Modules\Administration\Contracts;

interface JobFailureReference
{
    /**
     * Referensi internal untuk log operasional; jangan mengembalikan resi, email, atau PII.
     *
     * @return array{type: string, id: int}|null
     */
    public function failureReference(): ?array;
}
