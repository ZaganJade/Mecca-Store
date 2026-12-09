<?php

namespace App\Console\Commands;

use App\Support\Backup\BackupCipher;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;

/**
 * Restore arsip dari backup:run (NFR-06). Arsip SQLite ditulis ke file `--to`;
 * arsip MySQL diputar ke database `--database` (default database aplikasi,
 * wajib `--force`). Prosedur dan target RTO: docs/security-baseline.md.
 */
final class RestoreDatabaseCommand extends Command
{
    protected $signature = 'backup:restore
        {file : Nama arsip di disk backup}
        {--to= : Path file tujuan untuk arsip SQLite}
        {--database= : Database tujuan untuk arsip MySQL}
        {--force : Izinkan menimpa database aplikasi}';

    protected $description = 'Mendekripsi arsip backup dan memulihkannya ke database tujuan';

    public function handle(): int
    {
        $file = (string) $this->argument('file');

        try {
            $plain = BackupCipher::fromConfig()->decrypt(Storage::disk((string) config('backup.disk'))->get($file) ?? '');

            str_contains($file, '.sqlite.') ? $this->restoreSqlite($plain) : $this->restoreMysql($plain);
        } catch (RuntimeException|DecryptException $e) {
            $this->error('Restore gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Restore selesai dari {$file}.");

        return self::SUCCESS;
    }

    private function restoreSqlite(string $plain): void
    {
        $target = (string) $this->option('to');

        if ($target === '') {
            throw new RuntimeException('Arsip SQLite butuh --to=<path file tujuan>.');
        }

        if (file_exists($target) && ! $this->option('force')) {
            throw new RuntimeException("File {$target} sudah ada; pakai --force untuk menimpa.");
        }

        if (file_exists($target)) {
            unlink($target);
        }

        (new PDO('sqlite:'.$target))->exec($plain);
    }

    private function restoreMysql(string $plain): void
    {
        $config = DB::connection()->getConfig();
        $database = (string) ($this->option('database') ?: $config['database']);

        if ($database === $config['database'] && ! $this->option('force')) {
            throw new RuntimeException('Menimpa database aplikasi butuh --force; uji restore ke database lain dengan --database.');
        }

        $result = Process::env(['MYSQL_PWD' => (string) ($config['password'] ?? '')])
            ->input($plain)
            ->timeout(3600)
            ->run(['mysql', '--host='.$config['host'], '--port='.$config['port'], '--user='.$config['username'], $database]);

        if ($result->failed()) {
            throw new RuntimeException('mysql gagal: '.trim($result->errorOutput()));
        }
    }
}
