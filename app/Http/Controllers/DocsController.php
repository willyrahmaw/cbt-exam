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
        $fullPath = $this->resolveSafeFile(base_path('docs'), $path ?: 'index.html', true);
        if (! $fullPath) {
            abort(404, 'Dokumen panduan tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Sajikan galeri tangkapan layar antarmuka sistem (Desktop & Mobile).
     */
    public function showScreenshots(?string $path = null): Response
    {
        $fullPath = $this->resolveSafeFile(base_path('screenshots'), $path ?: 'index.html', true);
        if (! $fullPath) {
            abort(404, 'Tangkapan layar tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk aset gambar docs jika direquest langsung /assets/{path}.
     */
    public function showDocsAsset(string $path): Response
    {
        $fullPath = $this->resolveSafeFile(base_path('docs/assets'), $path, false);
        if (! $fullPath) {
            abort(404, 'Berkas aset panduan tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk screenshot desktop jika direquest langsung /desktop/{path}.
     */
    public function showScreenshotAssetDesktop(string $path): Response
    {
        $fullPath = $this->resolveSafeFile(base_path('screenshots/desktop'), $path, false);
        if (! $fullPath) {
            abort(404, 'Screenshot desktop tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Fallback untuk screenshot mobile jika direquest langsung /mobile/{path}.
     */
    public function showScreenshotAssetMobile(string $path): Response
    {
        $fullPath = $this->resolveSafeFile(base_path('screenshots/mobile'), $path, false);
        if (! $fullPath) {
            abort(404, 'Screenshot mobile tidak ditemukan.');
        }

        return response()->file($fullPath);
    }

    /**
     * Validasi path dengan pemisah direktori agar tidak lolos prefix directory traversal.
     */
    protected function resolveSafeFile(string $baseDir, string $relativePath, bool $allowDirectoryIndex): ?string
    {
        $realBase = realpath($baseDir);
        if (! $realBase) {
            return null;
        }

        $safePrefix = rtrim($realBase, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $fullPath = realpath($realBase.DIRECTORY_SEPARATOR.ltrim($relativePath, '/\\'));

        if (! $fullPath || ! str_starts_with($fullPath, $safePrefix) || ! file_exists($fullPath)) {
            return null;
        }

        if (is_dir($fullPath)) {
            if (! $allowDirectoryIndex) {
                return null;
            }
            $indexPath = realpath($fullPath.DIRECTORY_SEPARATOR.'index.html');
            if (! $indexPath || ! str_starts_with($indexPath, $safePrefix) || ! is_file($indexPath)) {
                return null;
            }

            return $indexPath;
        }

        return is_file($fullPath) ? $fullPath : null;
    }
}
