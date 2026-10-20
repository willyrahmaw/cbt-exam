<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

class DocsController extends Controller
{
    /**
     * Sajikan halaman panduan pengguna interaktif, aset gambar, dan dokumen PDF per peran.
     */
    public function showDocs(?string $path = null): Response
    {
        $baseDir = base_path('docs');
        $path = $path ? ltrim($path, '/') : 'index.html';
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.$path);

        if (! $fullPath || ! str_starts_with($fullPath, realpath($baseDir)) || ! file_exists($fullPath)) {
            abort(404, 'Dokumen panduan tidak ditemukan.');
        }

        if (is_dir($fullPath)) {
            $indexPath = $fullPath.DIRECTORY_SEPARATOR.'index.html';
            if (file_exists($indexPath)) {
                $fullPath = $indexPath;
            } else {
                abort(404, 'Halaman direktori tidak ditemukan.');
            }
        }

        return response()->file($fullPath);
    }

    /**
     * Sajikan galeri tangkapan layar antarmuka sistem (Desktop & Mobile).
     */
    public function showScreenshots(?string $path = null): Response
    {
        $baseDir = base_path('screenshots');
        $path = $path ? ltrim($path, '/') : 'index.html';
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.$path);

        if (! $fullPath || ! str_starts_with($fullPath, realpath($baseDir)) || ! file_exists($fullPath)) {
            abort(404, 'Tangkapan layar tidak ditemukan.');
        }

        if (is_dir($fullPath)) {
            $indexPath = $fullPath.DIRECTORY_SEPARATOR.'index.html';
            if (file_exists($indexPath)) {
                $fullPath = $indexPath;
            } else {
                abort(404, 'Galeri tangkapan layar tidak ditemukan.');
            }
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk aset gambar docs jika direquest langsung /assets/{path}.
     */
    public function showDocsAsset(string $path): Response
    {
        $baseDir = base_path('docs/assets');
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.ltrim($path, '/'));

        if (! $fullPath || ! str_starts_with($fullPath, realpath($baseDir)) || ! file_exists($fullPath) || is_dir($fullPath)) {
            abort(404, 'Berkas aset panduan tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk screenshot desktop jika direquest langsung /desktop/{path}.
     */
    public function showScreenshotAssetDesktop(string $path): Response
    {
        $baseDir = base_path('screenshots/desktop');
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.ltrim($path, '/'));

        if (! $fullPath || ! str_starts_with($fullPath, realpath($baseDir)) || ! file_exists($fullPath) || is_dir($fullPath)) {
            abort(404, 'Screenshot desktop tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk screenshot mobile jika direquest langsung /mobile/{path}.
     */
    public function showScreenshotAssetMobile(string $path): Response
    {
        $baseDir = base_path('screenshots/mobile');
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.ltrim($path, '/'));

        if (! $fullPath || ! str_starts_with($fullPath, realpath($baseDir)) || ! file_exists($fullPath) || is_dir($fullPath)) {
            abort(404, 'Screenshot mobile tidak ditemukan.');
        }

        return response()->file($fullPath);
    }
}
