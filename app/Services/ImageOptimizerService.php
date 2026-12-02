<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageOptimizerService
{
    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver);
    }

    /**
     * Konversi berkas gambar yang diunggah ke format WebP teroptimasi dan simpan ke Storage disk.
     *
     * @param  UploadedFile  $file  Berkas gambar yang diunggah
     * @param  string  $directory  Direktori tujuan (misal: 'soal_images')
     * @param  int  $maxWidth  Batas lebar maksimal gambar (default: 1200px)
     * @param  int  $quality  Kualitas kompresi WebP (default: 82)
     * @param  string  $disk  Disk penyimpanan Laravel (default: 'public')
     * @return string Path relatif berkas yang tersimpan (misal: 'soal_images/xxx.webp')
     */
    public function convertToWebp(
        UploadedFile $file,
        string $directory = 'soal_images',
        int $maxWidth = 1200,
        int $quality = 82,
        string $disk = 'public'
    ): string {
        try {
            $binary = file_get_contents($file->getRealPath());
            if ($binary !== false) {
                $path = $this->encodeAndStoreWebp($binary, $directory, $maxWidth, $quality, $disk);
                if ($path !== null) {
                    return $path;
                }
            }

            return $file->store($directory, $disk);
        } catch (\Throwable $e) {
            // Fallback: Jika terjadi kegagalan decoding, simpan berkas asli secara aman
            return $file->store($directory, $disk);
        }
    }

    /**
     * Validasi dan konversi data biner gambar mentah (mis. hasil ekstrak .docx) ke WebP di Storage disk.
     */
    public function convertBinaryToWebp(
        string $binary,
        string $directory = 'soal_images',
        int $maxWidth = 1200,
        int $quality = 82,
        string $disk = 'public'
    ): ?string {
        $info = @getimagesizefromstring($binary);
        if ($info === false || empty($info['mime'])) {
            return null;
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        if (! in_array(strtolower($info['mime']), $allowedMimes, true)) {
            return null;
        }

        try {
            return $this->encodeAndStoreWebp($binary, $directory, $maxWidth, $quality, $disk);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function encodeAndStoreWebp(
        string $binary,
        string $directory,
        int $maxWidth,
        int $quality,
        string $disk
    ): ?string {
        $image = $this->manager->decode($binary);
        $image->scaleDown(width: $maxWidth);
        $encoded = $image->encodeUsingFileExtension('webp', quality: $quality);

        $filename = trim($directory, '/').'/'.Str::random(40).'.webp';
        Storage::disk($disk)->put($filename, $encoded->toString());

        return $filename;
    }
}
