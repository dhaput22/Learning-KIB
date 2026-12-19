<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Simpan gambar upload sebagai WebP (lebih kecil untuk HP siswa).
 * Gambar diperkecil maks. 1600px. GIF/SVG atau jika GD tidak mendukung → disimpan apa adanya.
 */
class ImageOptimizer
{
    public const MAX_WIDTH = 1600;

    public static function storeAsWebp(UploadedFile $file, string $directory, string $disk = 'public', int $quality = 80): string
    {
        $image = self::load($file);

        if ($image === null) {
            return $file->store($directory, $disk)
                ?: throw new \RuntimeException('Gagal menyimpan gambar.');
        }

        if (imagesx($image) > self::MAX_WIDTH) {
            $scaled = imagescale($image, self::MAX_WIDTH);
            if ($scaled !== false) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, $quality);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        $path = trim($directory, '/').'/'.Str::ulid()->toBase32().'.webp';
        Storage::disk($disk)->put($path, $bytes, 'public');

        return $path;
    }

    private static function load(UploadedFile $file): ?\GdImage
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $path = $file->getRealPath();

        $image = match ($file->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        return $image ?: null;
    }
}
