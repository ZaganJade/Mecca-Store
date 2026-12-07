<?php

namespace App\Modules\Return\Infrastructure;

use App\Modules\Return\Contracts\EvidenceScanner;
use App\Support\ProviderException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PrivateEvidenceStore
{
    public function __construct(private readonly EvidenceScanner $scanner) {}

    /** @return array{path: string, mime_type: string, bytes: int} */
    public function store(UploadedFile $file): array
    {
        try {
            $this->scanner->assertClean($file->getPathname());
        } catch (ProviderException) {
            throw ValidationException::withMessages(['photos' => 'Bukti belum dapat diterima: file tidak aman atau pemindai belum tersedia.']);
        }
        $raw = file_get_contents($file->getPathname());
        $size = $raw === false ? false : @getimagesizefromstring($raw);
        // Batas teknis decoder untuk mencegah decompression bomb, bukan aturan bisnis retur.
        if ($size === false || $size[0] > 10000 || $size[1] > 10000 || $size[0] * $size[1] > 25000000) {
            throw ValidationException::withMessages(['photos' => 'Isi atau dimensi gambar tidak didukung.']);
        }
        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            throw ValidationException::withMessages(['photos' => 'Bukti harus berupa foto JPEG, PNG, atau WebP yang valid.']);
        }
        // Re-encode menghilangkan EXIF/lokasi, nama file pengguna tidak disimpan.
        ob_start();
        try {
            $success = imagepng($image);
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $success || ! is_string($encoded) || $encoded === '') {
            throw ValidationException::withMessages(['photos' => 'Bukti gagal diproses. Coba lagi.']);
        }
        $path = 'returns/evidence/'.Str::uuid().'.png';
        if (! Storage::disk('private')->put($path, $encoded)) {
            throw ValidationException::withMessages(['photos' => 'Bukti gagal disimpan. Coba lagi.']);
        }

        return ['path' => $path, 'mime_type' => 'image/png', 'bytes' => strlen($encoded)];
    }
}
