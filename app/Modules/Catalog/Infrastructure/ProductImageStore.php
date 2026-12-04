<?php

namespace App\Modules\Catalog\Infrastructure;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan gambar produk ke disk public dengan nama acak dan re-encode
 * untuk membuang metadata EXIF (SEC-08).
 */
final class ProductImageStore
{
    public function store(int $productId, UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages(['file' => 'Isi file bukan gambar yang didukung.']);
        }

        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        ob_start();
<<<<<<< HEAD
        match ($extension) {
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, 85),
            default => imagejpeg($image, null, 85),
        };
        $encoded = ob_get_clean();
        imagedestroy($image);

        if ($encoded === false) {
=======

        try {
            $encodedSuccessfully = match ($extension) {
                'png' => imagepng($image, null, 6),
                'webp' => imagewebp($image, null, 85),
                default => imagejpeg($image, null, 85),
            };

            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $encodedSuccessfully || $encoded === false || $encoded === '') {
>>>>>>> origin/main
            throw ValidationException::withMessages(['file' => 'Gambar gagal diproses.']);
        }

        $path = "catalog/products/{$productId}/".Str::uuid().'.'.$extension;
<<<<<<< HEAD
        Storage::disk('public')->put($path, $encoded);
=======

        if (! Storage::disk('public')->put($path, $encoded)) {
            throw ValidationException::withMessages(['file' => 'Gambar gagal disimpan. Coba unggah kembali.']);
        }
>>>>>>> origin/main

        return $path;
    }

    public function delete(string $path): void
    {
        Storage::disk('public')->delete($path);
    }
}
