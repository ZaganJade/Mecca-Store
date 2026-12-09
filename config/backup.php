<?php

/*
| Backup database (SEC-12, NFR-06): harian, terenkripsi, retensi 14 hari
| (PRD §12A: RPO <= 24 jam, RTO <= 4 jam). Kunci terpisah dari APP_KEY agar
| kebocoran salah satunya tidak membuka keduanya; simpan salinannya di luar server.
*/

return [
    'disk' => env('BACKUP_DISK', 'backups'),

    // 32 byte acak, format "base64:...". Buat dengan:
    // php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
    'key' => env('BACKUP_ENCRYPTION_KEY'),

    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),
];
