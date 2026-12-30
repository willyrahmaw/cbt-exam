<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class MediaHelper
{
    /**
     * @var array<int, string>
     */
    public const AUDIO_EXTENSIONS = ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'webm'];

    /**
     * Periksa apakah path media yang tersimpan merupakan berkas audio.
     */
    public static function isAudio(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }

        $cleanPath = parse_url($path, PHP_URL_PATH) ?: $path;
        $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

        return in_array($ext, self::AUDIO_EXTENSIONS, true);
    }

    /**
     * Periksa apakah objek upload sementara Livewire/Laravel merupakan berkas audio.
     */
    public static function isAudioFile(mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (in_array($ext, self::AUDIO_EXTENSIONS, true)) {
            return true;
        }

        $mime = strtolower((string) $file->getMimeType());

        return str_starts_with($mime, 'audio/');
    }

    /**
     * Kembalikan tipe MIME audio untuk tag <source>.
     */
    public static function audioMimeType(?string $path): string
    {
        $cleanPath = parse_url((string) $path, PHP_URL_PATH) ?: (string) $path;
        $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

        return match ($ext) {
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'm4a' => 'audio/mp4',
            'ogg' => 'audio/ogg',
            'aac' => 'audio/aac',
            'webm' => 'audio/webm',
            default => 'audio/mpeg',
        };
    }

    /**
     * Simpan berkas audio ke disk publik. Jika ffmpeg tersedia di server,
     * audio otomatis dikompres ke MP3 mono 64kbps (22.05kHz) agar hemat bandwidth.
     */
    public static function storeAudio(UploadedFile $file, string $directory = 'soal_audio', string $disk = 'public'): string
    {
        $storage = Storage::disk($disk);
        $sourcePath = $file->getRealPath();

        if ($sourcePath && self::ffmpegAvailable()) {
            $filename = trim($directory, '/').'/'.Str::ulid()->toBase32().'.mp3';
            $targetPath = $storage->path($filename);
            $targetDir = dirname($targetPath);

            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }

            $process = new Process([
                'ffmpeg',
                '-y',
                '-i',
                $sourcePath,
                '-vn',
                '-ac',
                '1',
                '-ar',
                '22050',
                '-b:a',
                '64k',
                $targetPath,
            ]);
            $process->setTimeout(60);

            try {
                $process->run();
                if ($process->isSuccessful() && is_file($targetPath) && filesize($targetPath) > 0) {
                    return $filename;
                }
            } catch (\Throwable) {
                if (is_file($targetPath)) {
                    @unlink($targetPath);
                }
            }
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, self::AUDIO_EXTENSIONS, true)) {
            $ext = 'mp3';
        }

        $stored = $file->storeAs(trim($directory, '/'), Str::ulid()->toBase32().'.'.$ext, $disk);

        return $stored !== false ? $stored : '';
    }

    /**
     * Deteksi apakah binary ffmpeg tersedia pada PATH sistem.
     */
    public static function ffmpegAvailable(): bool
    {
        static $available = null;

        if ($available !== null) {
            return $available;
        }

        try {
            $process = new Process(['ffmpeg', '-version']);
            $process->setTimeout(5);
            $process->run();
            $available = $process->isSuccessful();
        } catch (\Throwable) {
            $available = false;
        }

        return $available;
    }

    /**
     * Ambil string versi singkat ffmpeg jika tersedia.
     */
    public static function ffmpegVersion(): ?string
    {
        if (! self::ffmpegAvailable()) {
            return null;
        }

        try {
            $process = new Process(['ffmpeg', '-version']);
            $process->setTimeout(5);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $firstLine = trim(strtok($process->getOutput(), "\r\n") ?: '');
            if (preg_match('/ffmpeg version\s+(\S+)/i', $firstLine, $matches)) {
                return $matches[1];
            }

            return $firstLine !== '' ? $firstLine : 'Tersedia';
        } catch (\Throwable) {
            return null;
        }
    }
}
