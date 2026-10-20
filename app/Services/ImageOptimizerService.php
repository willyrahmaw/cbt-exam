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
            // 1. Baca dan decode berkas gambar via Intervention Image
            $image = $this->manager->decode($file->getRealPath());

            // 2. Skala turun (resize down) jika lebar melebihi batas maksimal agar hemat memori
            $image->scaleDown(width: $maxWidth);

            // 3. Encode ke format WebP dengan kualitas kompresi teroptimasi
            $encoded = $image->encodeUsingFileExtension('webp', quality: $quality);

            // 4. Generate nama berkas acak yang aman dengan ekstensi .webp
            $filename = trim($directory, '/').'/'.Str::random(40).'.webp';

            // 5. Simpan ke Storage disk
            Storage::disk($disk)->put($filename, $encoded->toString());

            return $filename;
        } catch (\Throwable $e) {
            // Fallback: Jika terjadi kegagalan decoding, simpan berkas asli secara aman
            return $file->store($directory, $disk);
        }
    }
}
