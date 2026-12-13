<?php

namespace App\Services;

use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Support\AdaptiveCache;
use Illuminate\Support\Facades\DB;

/**
 * Cache paket soal & pengumuman ujian untuk meringankan beban query peserta
 * selama sesi ujian berlangsung (terutama saat CACHE_STORE=redis).
 */
class ExamQuestionCache
{
    public static function bundleKey(int $ujianId): string
    {
        return "cbt.ujian.{$ujianId}.question_bundle";
    }

    public static function pengumumanKey(int $ujianId): string
    {
        return "cbt.ujian.{$ujianId}.active_pengumuman";
    }

    /**
     * Ambil paket soal & opsi untuk 1 ujian tanpa menyertakan kunci jawaban.
     *
     * @return array{
     *     ujian: array{id: int, judul: string, mapel_nama: string, acak_opsi: bool},
     *     soals: array<int, array{id: int, tipe: string, pertanyaan: string, gambar: ?string, poin: float, opsis: array<int, array{id: int, label: string, teks: ?string, gambar: ?string}>}>
     * }
     */
    public static function getBundle(int $ujianId): array
    {
        $ttlMinutes = max(5, (int) config('cbt.exam_bundle_ttl_minutes', 180));

        return AdaptiveCache::remember(
            self::bundleKey($ujianId),
            now()->addMinutes($ttlMinutes),
            function () use ($ujianId): array {
                $ujian = Ujian::with([
                    'mataPelajaran',
                    'soals' => fn ($q) => $q->with([
                        'wacana:id,judul,konten,media_path',
                        'opsis' => fn ($oq) => $oq->select(['id', 'soal_id', 'label', 'teks', 'pair_teks', 'media_path', 'is_benar', 'urutan'])->orderBy('urutan'),
                    ]),
                ])->findOrFail($ujianId);

                $soals = [];
                foreach ($ujian->soals as $soal) {
                    $entry = [
                        'id' => (int) $soal->id,
                        'tipe' => (string) $soal->tipe,
                        'is_dynamic' => (bool) $soal->is_dynamic,
                        'param_config' => $soal->param_config,
                        'categories' => array_values(array_filter(array_map('strval', (array) ($soal->param_config['categories'] ?? [])))),
                        'wacana' => $soal->wacana ? [
                            'id' => (int) $soal->wacana->id,
                            'judul' => (string) $soal->wacana->judul,
                            'konten' => (string) $soal->wacana->konten,
                            'gambar' => $soal->wacana->media_path,
                        ] : null,
                        'pertanyaan' => (string) $soal->pertanyaan,
                        'gambar' => $soal->media_path ?? $soal->gambar ?? null,
                        'poin' => (float) ($soal->pivot->poin_override ?? $soal->poin),
                        'opsis' => $soal->opsis->map(fn ($o) => [
                            'id' => (int) $o->id,
                            'label' => (string) $o->label,
                            'teks' => $o->teks,
                            'gambar' => $o->media_path ?? $o->gambar ?? null,
                        ])->values()->all(),
                    ];

                    if ($soal->tipe === 'penjodohan') {
                        $entry['matching'] = [
                            'left' => $soal->opsis
                                ->where('is_benar', true)
                                ->values()
                                ->map(fn ($o, $idx) => [
                                    'id' => (int) $o->id,
                                    'label' => (string) ($idx + 1),
                                    'teks' => (string) $o->teks,
                                    'gambar' => $o->media_path ?? $o->gambar ?? null,
                                ])->all(),
                            'right' => $soal->opsis
                                ->filter(fn ($o) => trim((string) $o->pair_teks) !== '')
                                ->values()
                                ->map(fn ($o) => [
                                    'opsi_id' => (int) $o->id,
                                    'teks' => (string) $o->pair_teks,
                                ])->all(),
                        ];
                    } elseif ($soal->tipe === 'penjodohan_banyak') {
                        $entry['multi_matching'] = [
                            'left' => $soal->opsis
                                ->where('is_benar', true)
                                ->values()
                                ->map(fn ($o, $idx) => [
                                    'id' => (int) $o->id,
                                    'label' => (string) ($idx + 1),
                                    'teks' => (string) $o->teks,
                                    'gambar' => $o->media_path ?? $o->gambar ?? null,
                                ])->all(),
                            'right' => $soal->opsis
                                ->where('is_benar', false)
                                ->values()
                                ->map(fn ($o) => [
                                    'opsi_id' => (int) $o->id,
                                    'teks' => (string) $o->teks,
                                    'gambar' => $o->media_path ?? $o->gambar ?? null,
                                ])->all(),
                        ];
                    }

                    $soals[$soal->id] = $entry;
                }

                return [
                    'ujian' => [
                        'id' => (int) $ujian->id,
                        'judul' => (string) $ujian->judul,
                        'mapel_nama' => (string) ($ujian->mataPelajaran?->nama ?? 'Umum'),
                        'acak_opsi' => (bool) $ujian->acak_opsi,
                    ],
                    'soals' => $soals,
                ];
            }
        );
    }

    public static function getActivePengumuman(int $ujianId): ?UjianPengumuman
    {
        return AdaptiveCache::remember(
            self::pengumumanKey($ujianId),
            now()->addMinutes(5),
            fn () => UjianPengumuman::where('ujian_id', $ujianId)
                ->where('is_active', true)
                ->latest('id')
                ->first(['id', 'ujian_id', 'pesan', 'tipe', 'is_active'])
        );
    }

    public static function forgetUjian(int $ujianId): void
    {
        AdaptiveCache::forget(self::bundleKey($ujianId));
        AdaptiveCache::forget(self::pengumumanKey($ujianId));
    }

    public static function forgetPengumuman(int $ujianId): void
    {
        AdaptiveCache::forget(self::pengumumanKey($ujianId));
    }

    public static function forgetForSoal(int $soalId): void
    {
        if ($soalId <= 0) {
            return;
        }

        $ujianIds = DB::table('ujian_soal')
            ->where('soal_id', $soalId)
            ->pluck('ujian_id');

        foreach ($ujianIds as $ujianId) {
            AdaptiveCache::forget(self::bundleKey((int) $ujianId));
        }
    }

    public static function forgetForWacana(int $wacanaId): void
    {
        if ($wacanaId <= 0) {
            return;
        }

        $ujianIds = DB::table('ujian_soal')
            ->join('soal', 'soal.id', '=', 'ujian_soal.soal_id')
            ->where('soal.wacana_id', $wacanaId)
            ->distinct()
            ->pluck('ujian_soal.ujian_id');

        foreach ($ujianIds as $ujianId) {
            AdaptiveCache::forget(self::bundleKey((int) $ujianId));
        }
    }
}
