<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class SoalPackageSyncService
{
    public const SCHEMA = 'cbtv3.soal_package';

    public const VERSION = 1;

    /**
     * Ekspor bank soal (beserta opsi, kunci jawaban, pembahasan, dan file media) ke file .zip sementara.
     *
     * @return string Path lengkap file .zip yang siap diunduh (hapus setelah terkirim).
     */
    public function exportZip(?int $mataPelajaranId = null, ?int $kategoriSoalId = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP zip tidak aktif di server ini.');
        }

        $soals = Soal::query()
            ->with(['mataPelajaran:id,kode,nama', 'kategoriSoal:id,nama', 'opsi'])
            ->when($mataPelajaranId !== null, fn ($q) => $q->where('mata_pelajaran_id', $mataPelajaranId))
            ->when($kategoriSoalId !== null, fn ($q) => $q->where('kategori_soal_id', $kategoriSoalId))
            ->orderBy('mata_pelajaran_id')
            ->orderBy('id')
            ->get();

        $zipPath = tempnam(sys_get_temp_dir(), 'cbt_soal_').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip ZIP bank soal.');
        }

        $disk = Storage::disk('public');
        $addedMedia = [];
        $serializedSoals = [];

        foreach ($soals as $soal) {
            if (! $soal->mataPelajaran) {
                continue;
            }

            $mediaEntry = $this->packMediaFile($zip, $disk, $soal->media_path, $addedMedia);
            $opsiList = [];
            foreach ($soal->opsi->sortBy('urutan')->values() as $opsi) {
                $opsiMediaEntry = $this->packMediaFile($zip, $disk, $opsi->media_path, $addedMedia);
                $opsiList[] = [
                    'label' => (string) $opsi->label,
                    'teks' => (string) $opsi->teks,
                    'pair_teks' => $opsi->pair_teks,
                    'media_entry' => $opsiMediaEntry,
                    'is_benar' => (bool) $opsi->is_benar,
                    'urutan' => (int) $opsi->urutan,
                ];
            }

            $serializedSoals[] = [
                'mapel_kode' => (string) $soal->mataPelajaran->kode,
                'mapel_nama' => (string) $soal->mataPelajaran->nama,
                'kategori_nama' => (string) ($soal->kategoriSoal?->nama ?? 'Umum'),
                'tipe' => (string) $soal->tipe,
                'is_mapel_agama' => (bool) $soal->is_mapel_agama,
                'agama' => $soal->agama,
                'is_dynamic' => (bool) $soal->is_dynamic,
                'param_config' => $soal->param_config,
                'pertanyaan' => (string) $soal->pertanyaan,
                'poin' => (float) ($soal->poin ?? 1),
                'kunci_jawaban_singkat' => $soal->kunci_jawaban_singkat,
                'media_entry' => $mediaEntry,
                'pembahasan' => $soal->pembahasan,
                'opsi' => $opsiList,
            ];
        }

        $manifest = [
            'schema' => self::SCHEMA,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'source_school' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'soal_count' => count($serializedSoals),
            'media_count' => count($addedMedia),
            'soals' => $serializedSoals,
        ];

        $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->close();

        return $zipPath;
    }

    /**
     * Impor paket bank soal (.zip) beserta media gambar/audio ke server tujuan.
     *
     * @return array{imported: int, skipped_duplicate: int, unmatched_mapel: int, media_restored: int}
     */
    public function importZip(string $zipPath, ?User $actor, bool $skipDuplicates = true): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP zip tidak aktif di server ini.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \InvalidArgumentException('File ZIP tidak valid atau rusak.');
        }

        try {
            $manifestRaw = $zip->getFromName('manifest.json');
            if ($manifestRaw === false) {
                throw new \InvalidArgumentException('manifest.json tidak ditemukan di dalam arsip ZIP.');
            }

            $manifest = json_decode($manifestRaw, true);
            if (! is_array($manifest) || ($manifest['schema'] ?? null) !== self::SCHEMA) {
                throw new \InvalidArgumentException('Format paket Bank Soal tidak dikenali.');
            }
            if ((int) ($manifest['version'] ?? 0) !== self::VERSION) {
                throw new \InvalidArgumentException('Versi paket Bank Soal tidak kompatibel.');
            }

            $disk = Storage::disk('public');
            $mediaRestoredMap = [];
            $mediaRestoredCount = 0;

            $imported = 0;
            $skippedDuplicate = 0;
            $unmatchedMapel = 0;
            $ownerId = $actor?->id ?? User::where('role', 'admin')->value('id');

            DB::transaction(function () use (
                $zip,
                $disk,
                $manifest,
                $ownerId,
                $skipDuplicates,
                &$mediaRestoredMap,
                &$mediaRestoredCount,
                &$imported,
                &$skippedDuplicate,
                &$unmatchedMapel
            ): void {
                foreach ((array) ($manifest['soals'] ?? []) as $item) {
                    $mapelKode = strtoupper(trim((string) ($item['mapel_kode'] ?? '')));
                    $mapelNama = trim((string) ($item['mapel_nama'] ?? ''));

                    $mapel = $mapelKode !== ''
                        ? MataPelajaran::whereRaw('UPPER(kode) = ?', [$mapelKode])->first()
                        : null;
                    if (! $mapel && $mapelNama !== '') {
                        $mapel = MataPelajaran::whereRaw('LOWER(nama) = ?', [mb_strtolower($mapelNama)])->first();
                    }

                    if (! $mapel) {
                        $unmatchedMapel++;

                        continue;
                    }

                    $pertanyaan = (string) ($item['pertanyaan'] ?? '');
                    $tipe = (string) ($item['tipe'] ?? 'pilihan_ganda');

                    if ($skipDuplicates) {
                        $exists = Soal::where('mata_pelajaran_id', $mapel->id)
                            ->where('tipe', $tipe)
                            ->where('pertanyaan', $pertanyaan)
                            ->exists();
                        if ($exists) {
                            $skippedDuplicate++;

                            continue;
                        }
                    }

                    $kategoriNama = trim((string) ($item['kategori_nama'] ?? 'Umum')) ?: 'Umum';
                    $kategori = KategoriSoal::firstOrCreate(
                        ['mata_pelajaran_id' => $mapel->id, 'nama' => $kategoriNama],
                        ['guru_id' => $ownerId]
                    );

                    $mediaPath = $this->restoreMediaFile($zip, $disk, $item['media_entry'] ?? null, $mediaRestoredMap, $mediaRestoredCount);

                    $soal = Soal::create([
                        'guru_id' => $ownerId,
                        'mata_pelajaran_id' => $mapel->id,
                        'kategori_soal_id' => $kategori->id,
                        'tipe' => $tipe,
                        'is_mapel_agama' => (bool) ($item['is_mapel_agama'] ?? false),
                        'agama' => $item['agama'] ?? null,
                        'is_dynamic' => (bool) ($item['is_dynamic'] ?? false),
                        'param_config' => $item['param_config'] ?? null,
                        'pertanyaan' => $pertanyaan,
                        'poin' => (float) ($item['poin'] ?? 1),
                        'kunci_jawaban_singkat' => $item['kunci_jawaban_singkat'] ?? null,
                        'media_path' => $mediaPath,
                        'pembahasan' => $item['pembahasan'] ?? null,
                    ]);

                    foreach ((array) ($item['opsi'] ?? []) as $opsiItem) {
                        $opsiMedia = $this->restoreMediaFile($zip, $disk, $opsiItem['media_entry'] ?? null, $mediaRestoredMap, $mediaRestoredCount);

                        SoalOpsi::create([
                            'soal_id' => $soal->id,
                            'label' => (string) ($opsiItem['label'] ?? 'A'),
                            'teks' => (string) ($opsiItem['teks'] ?? ''),
                            'pair_teks' => $opsiItem['pair_teks'] ?? null,
                            'media_path' => $opsiMedia,
                            'is_benar' => (bool) ($opsiItem['is_benar'] ?? false),
                            'urutan' => (int) ($opsiItem['urutan'] ?? 1),
                        ]);
                    }

                    $imported++;
                }
            });
        } finally {
            $zip->close();
        }

        return [
            'imported' => $imported,
            'skipped_duplicate' => $skippedDuplicate,
            'unmatched_mapel' => $unmatchedMapel,
            'media_restored' => $mediaRestoredCount,
        ];
    }

    /**
     * @param  Filesystem  $disk
     * @param  array<string, string>  $addedMedia
     */
    protected function packMediaFile(ZipArchive $zip, $disk, ?string $mediaPath, array &$addedMedia): ?string
    {
        $clean = trim((string) ($mediaPath ?? ''));
        if ($clean === '' || ! $disk->exists($clean)) {
            return null;
        }

        if (isset($addedMedia[$clean])) {
            return $addedMedia[$clean];
        }

        $safeBase = basename($clean);
        $entryName = 'media/'.substr(sha1($clean), 0, 12).'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $safeBase);
        $content = $disk->get($clean);
        if ($content !== null) {
            $zip->addFromString($entryName, $content);
            $addedMedia[$clean] = $entryName;

            return $entryName;
        }

        return null;
    }

    /**
     * @param  Filesystem  $disk
     * @param  array<string, string>  $restoredMap
     */
    protected function restoreMediaFile(ZipArchive $zip, $disk, ?string $entryName, array &$restoredMap, int &$count): ?string
    {
        $clean = trim((string) ($entryName ?? ''));
        if ($clean === '' || ! str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            return null;
        }

        if (isset($restoredMap[$clean])) {
            return $restoredMap[$clean];
        }

        $content = $zip->getFromName($clean);
        if ($content === false) {
            return null;
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($clean));
        $targetPath = 'soal-sync/'.Str::lower(date('Ym')).'/'.$safeName;
        $disk->put($targetPath, $content);
        $restoredMap[$clean] = $targetPath;
        $count++;

        return $targetPath;
    }
}
