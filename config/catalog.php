<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Jumlah produk per halaman katalog
    |--------------------------------------------------------------------------
    |
    | PRD §12A tidak menetapkan jumlah item per halaman sebagai kebijakan bisnis,
    | sehingga nilai ini adalah konfigurasi teknis (NFR-04), bukan policy setting.
    | Bila nanti Product Owner menetapkannya di Settings, baca lewat kontrak
    | Settings dan jadikan nilai ini fallback.
    |
    */
    'per_page' => (int) env('CATALOG_PER_PAGE', 12),
];
