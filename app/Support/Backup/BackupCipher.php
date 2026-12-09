<?php

namespace App\Support\Backup;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/** Enkripsi arsip backup dengan kunci khusus `BACKUP_ENCRYPTION_KEY` (AES-256-GCM). */
final class BackupCipher
{
    private function __construct(private readonly Encrypter $encrypter) {}

    public static function fromConfig(): self
    {
        $key = (string) config('backup.key');
        $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : false;

        if ($raw === false || strlen($raw) !== 32) {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY kosong atau bukan 32 byte base64.');
        }

        return new self(new Encrypter($raw, 'aes-256-gcm'));
    }

    public function encrypt(string $plain): string
    {
        return $this->encrypter->encryptString($plain);
    }

    public function decrypt(string $payload): string
    {
        return $this->encrypter->decryptString($payload);
    }
}
