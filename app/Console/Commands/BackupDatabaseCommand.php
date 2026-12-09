<?php

namespace App\Console\Commands;

use App\Support\Backup\BackupCipher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;

/**
 * Backup database terenkripsi + retensi (SEC-12, NFR-06). Dijadwalkan harian.
 *
 * ponytail: dump dienkripsi di memori; pindah ke enkripsi streaming bila database > ~200 MB.
 */
final class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Membuat backup database terenkripsi dan menghapus arsip yang melewati masa retensi';

    public function handle(): int
    {
        try {
            $cipher = BackupCipher::fromConfig();
            [$dump, $extension] = $this->dump();
        } catch (RuntimeException $e) {
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $disk = Storage::disk((string) config('backup.disk'));
        $name = sprintf('db-%s.%s.enc', now()->format('Ymd-His'), $extension);
        $disk->put($name, $cipher->encrypt($dump));

        $cutoff = now()->subDays((int) config('backup.retention_days'))->getTimestamp();
        foreach ($disk->files() as $file) {
            if ($file !== $name && str_starts_with($file, 'db-') && $disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }

        $this->info("Backup tersimpan: {$name}");

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string} isi dump dan ekstensi format
     */
    private function dump(): array
    {
        $connection = DB::connection();
        $config = $connection->getConfig();

        return match ($connection->getDriverName()) {
            'sqlite' => [$this->dumpSqlite(), 'sqlite.sql'],
            'mysql', 'mariadb' => [$this->dumpMysql($config), 'mysql.sql'],
            default => throw new RuntimeException("Driver {$connection->getDriverName()} belum didukung."),
        };
    }

    /**
     * Dump SQL lewat koneksi aktif: tetap konsisten di dalam transaksi dan
     * bekerja untuk database :memory: (dev/test). Production memakai MySQL.
     *
     * ponytail: nilai biner dengan byte NUL tidak didukung; aplikasi hanya menyimpan teks.
     */
    private function dumpSqlite(): string
    {
        $pdo = DB::connection()->getPdo();
        $objects = $pdo->query("select type, name, sql from sqlite_master where sql is not null and name not like 'sqlite_%' order by type = 'table' desc, name");
        $sql = 'PRAGMA foreign_keys=OFF;
BEGIN;
';

        foreach ($objects === false ? [] : $objects->fetchAll(PDO::FETCH_ASSOC) as $object) {
            $sql .= $object['sql'].';
';

            if ($object['type'] !== 'table') {
                continue;
            }

            $rows = $pdo->query('select * from "'.str_replace('"', '""', $object['name']).'"', PDO::FETCH_ASSOC);
            foreach ($rows === false ? [] : $rows as $row) {
                $values = array_map(
                    fn (mixed $value): string => match (true) {
                        $value === null => 'NULL',
                        is_int($value), is_float($value) => (string) $value,
                        default => $pdo->quote((string) $value),
                    },
                    $row,
                );
                $sql .= 'INSERT INTO "'.str_replace('"', '""', $object['name']).'" VALUES ('.implode(',', $values).');
';
            }
        }

        return $sql.'COMMIT;
';
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config): string
    {
        // Password lewat env MYSQL_PWD agar tidak tampak di daftar proses (SEC-07).
        $result = Process::env(['MYSQL_PWD' => (string) ($config['password'] ?? '')])
            ->timeout(3600)
            ->run([
                'mysqldump', '--single-transaction', '--routines', '--no-tablespaces',
                '--host='.$config['host'], '--port='.$config['port'], '--user='.$config['username'],
                (string) $config['database'],
            ]);

        if ($result->failed()) {
            throw new RuntimeException('mysqldump gagal: '.trim($result->errorOutput()));
        }

        return $result->output();
    }
}
