<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamRekapSyncService
{
    public const SCHEMA = 'cbtv3.exam_rekap_package';

    public const VERSION = 1;

    /**
     * Ekspor paket rekap ujian CBT (ujian + exam_attempts selesai) dalam format JSON portabel.
     *
     * @return array<string, mixed>
     */
    public function exportPackage(
        ?int $ujianId = null,
        ?int $mapelId = null,
        ?int $kelasId = null,
        ?string $search = null
    ): array {
        $ujians = Ujian::query()
            ->with(['mataPelajaran:id,kode,nama', 'guru:id,name,email', 'kelas:id,nama'])
            ->when($ujianId !== null, fn ($q) => $q->where('id', $ujianId))
            ->when($mapelId !== null, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->when($kelasId !== null, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $kelasId)))
            ->when($search !== null && trim($search) !== '', function ($q) use ($search): void {
                $term = trim($search);
                $q->whereHas('attempts.user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('nomor_induk', 'like', "%{$term}%"));
            })
            ->orderBy('waktu_mulai')
            ->orderBy('id')
            ->get();

        $serializedUjians = [];

        foreach ($ujians as $ujian) {
            if (! $ujian->mataPelajaran) {
                continue;
            }

            $attemptsQuery = ExamAttempt::query()
                ->with(['user:id,name,nomor_induk,nis,nomor_peserta,kelas_id'])
                ->where('ujian_id', $ujian->id)
                ->whereIn('status', ['selesai', 'waktu_habis']);

            if ($kelasId !== null) {
                $attemptsQuery->whereHas('user', fn ($u) => $u->where('kelas_id', $kelasId));
            }

            if ($search !== null && trim($search) !== '') {
                $term = trim($search);
                $attemptsQuery->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('nomor_induk', 'like', "%{$term}%"));
            }

            $attempts = $attemptsQuery->orderBy('finished_at')->get();
            if ($attempts->isEmpty() && $ujianId === null) {
                continue;
            }

            $serializedAttempts = [];
            foreach ($attempts as $att) {
                $siswa = $att->user;
                if (! $siswa) {
                    continue;
                }

                $serializedAttempts[] = [
                    'nisn' => (string) ($siswa->nomor_induk ?? ''),
                    'nis' => (string) ($siswa->nis ?? ''),
                    'nomor_peserta' => (string) ($siswa->nomor_peserta ?? ''),
                    'nama' => (string) $siswa->name,
                    'status' => (string) $att->status,
                    'score_auto' => (float) ($att->score_auto ?? 0),
                    'score_essay' => (float) ($att->score_essay ?? 0),
                    'score_total' => (float) ($att->score_total ?? 0),
                    'needs_grading' => (bool) $att->needs_grading,
                    'violation_count' => (int) ($att->violation_count ?? 0),
                    'extra_minutes' => (int) ($att->extra_minutes ?? 0),
                    'started_at' => $att->started_at?->toIso8601String(),
                    'finished_at' => $att->finished_at?->toIso8601String(),
                    'token_used' => (string) ($att->token_used ?? 'SYNC'),
                ];
            }

            $serializedUjians[] = [
                'judul' => (string) $ujian->judul,
                'mapel_kode' => (string) ($ujian->mataPelajaran->kode ?? ''),
                'mapel_nama' => (string) $ujian->mataPelajaran->nama,
                'kategori_evaluasi' => (string) ($ujian->kategori_evaluasi ?? 'uh'),
                'deskripsi' => $ujian->deskripsi,
                'durasi_menit' => (int) ($ujian->durasi_menit ?? 90),
                'kkm' => (float) ($ujian->kkm ?? 75),
                'waktu_mulai' => $ujian->waktu_mulai?->toIso8601String(),
                'waktu_selesai' => $ujian->waktu_selesai?->toIso8601String(),
                'is_mapel_agama' => (bool) $ujian->is_mapel_agama,
                'target_agama' => $ujian->target_agama,
                'guru_email' => (string) ($ujian->guru?->email ?? ''),
                'guru_nama' => (string) ($ujian->guru?->name ?? ''),
                'kelas_names' => $ujian->kelas->pluck('nama')->values()->all(),
                'attempts' => $serializedAttempts,
            ];
        }

        return [
            'schema' => self::SCHEMA,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'source_school' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'ujians' => $serializedUjians,
        ];
    }

    /**
     * Preview sinkronisasi paket rekap ujian CBT tanpa mengubah database.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function previewPackage(array $payload, string $conflictMode = 'skip_existing'): array
    {
        $validationError = $this->validatePayload($payload);
        if ($validationError !== null) {
            return $this->emptyPreview([$validationError]);
        }

        $isOverwrite = $conflictMode === 'overwrite';
        $mapels = MataPelajaran::query()->get(['id', 'kode', 'nama']);
        [$mapelByKode, $mapelByNama] = $this->buildMapelLookup($mapels);
        $studentLookup = $this->buildGlobalStudentLookup();

        $totalUjians = 0;
        $newUjians = 0;
        $matchedUjians = 0;
        $unmatchedUjians = 0;
        $totalAttempts = 0;
        $matchedAttempts = 0;
        $unmatchedAttempts = 0;
        $willImportAttempts = 0;
        $skippedAttempts = 0;
        $summaries = [];

        foreach ((array) $payload['ujians'] as $ujianPayload) {
            $totalUjians++;
            $judul = trim((string) ($ujianPayload['judul'] ?? ''));
            $mapelKode = trim((string) ($ujianPayload['mapel_kode'] ?? ''));
            $mapelNama = trim((string) ($ujianPayload['mapel_nama'] ?? ''));
            $kategori = trim((string) ($ujianPayload['kategori_evaluasi'] ?? 'uh'));
            $waktuMulai = ! empty($ujianPayload['waktu_mulai']) ? Carbon::parse((string) $ujianPayload['waktu_mulai']) : null;
            $attempts = (array) ($ujianPayload['attempts'] ?? []);
            $totalAttempts += count($attempts);

            $mapel = $this->findMapel($mapelByKode, $mapelByNama, $mapelKode, $mapelNama);
            if (! $mapel) {
                $unmatchedUjians++;
                $unmatchedAttempts += count($attempts);
                $summaries[] = [
                    'judul' => $judul ?: '-',
                    'mapel_nama' => $mapelNama ?: ($mapelKode ?: '-'),
                    'kategori_evaluasi' => $kategori,
                    'status' => 'unmatched',
                    'status_label' => 'Mapel Tidak Ditemukan',
                    'total_attempts' => count($attempts),
                    'will_import' => 0,
                    'skipped' => 0,
                    'unmatched' => count($attempts),
                ];

                continue;
            }

            $existingUjian = $this->findMatchingUjian($judul, $mapel->id, $kategori, $waktuMulai);
            if ($existingUjian) {
                $matchedUjians++;
                $existingByUser = ExamAttempt::query()
                    ->where('ujian_id', $existingUjian->id)
                    ->whereIn('status', ['selesai', 'waktu_habis'])
                    ->get()
                    ->keyBy('user_id');
            } else {
                $newUjians++;
                $existingByUser = collect();
            }

            $uWillImport = 0;
            $uSkipped = 0;
            $uUnmatched = 0;

            foreach ($attempts as $attPayload) {
                $student = $this->matchStudent(
                    $studentLookup,
                    $this->normIdentifier($attPayload['nisn'] ?? null),
                    $this->normIdentifier($attPayload['nis'] ?? null),
                    $this->normIdentifier($attPayload['nomor_peserta'] ?? null)
                );

                if (! $student) {
                    $uUnmatched++;
                    $unmatchedAttempts++;

                    continue;
                }

                $matchedAttempts++;
                /** @var ExamAttempt|null $existingAtt */
                $existingAtt = $existingByUser->get($student->id);

                if ($existingAtt && ! $isOverwrite) {
                    $uSkipped++;
                    $skippedAttempts++;

                    continue;
                }

                if ($existingAtt && $isOverwrite) {
                    $incomingTotal = (float) ($attPayload['score_total'] ?? 0);
                    $incomingEssay = (float) ($attPayload['score_essay'] ?? 0);
                    if (abs((float) $existingAtt->score_total - $incomingTotal) < 0.001
                        && abs((float) $existingAtt->score_essay - $incomingEssay) < 0.001) {
                        $uSkipped++;
                        $skippedAttempts++;

                        continue;
                    }
                }

                $uWillImport++;
                $willImportAttempts++;
            }

            $summaries[] = [
                'judul' => $judul ?: '-',
                'mapel_nama' => $mapel->nama,
                'kategori_evaluasi' => $kategori,
                'status' => $existingUjian ? 'matched' : 'new',
                'status_label' => $existingUjian ? 'Ujian Sudah Ada' : 'Akan Dibuat Baru',
                'total_attempts' => count($attempts),
                'will_import' => $uWillImport,
                'skipped' => $uSkipped,
                'unmatched' => $uUnmatched,
            ];
        }

        return [
            'schema_ok' => true,
            'source_school' => (string) ($payload['source_school'] ?? '-'),
            'exported_at' => (string) ($payload['exported_at'] ?? '-'),
            'total_ujians' => $totalUjians,
            'new_ujians' => $newUjians,
            'matched_ujians' => $matchedUjians,
            'unmatched_ujians' => $unmatchedUjians,
            'total_attempts' => $totalAttempts,
            'matched_attempts' => $matchedAttempts,
            'unmatched_attempts' => $unmatchedAttempts,
            'will_import_attempts' => $willImportAttempts,
            'skipped_attempts' => $skippedAttempts,
            'ujian_summaries' => $summaries,
            'warnings' => [],
        ];
    }

    /**
     * Terapkan paket rekap ujian CBT ke database (`ujian`, `ujian_kelas`, `exam_attempts`).
     * Tidak menyentuh `gradebooks`, `sumatif_data`, atau `sas_nontes_*`.
     *
     * @param  array<string, mixed>  $payload
     * @return array{created_ujians: int, matched_ujians: int, imported_attempts: int, updated_attempts: int, skipped_attempts: int, unmatched_ujians: int, unmatched_attempts: int}
     */
    public function applyPackage(array $payload, string $conflictMode, ?User $actor): array
    {
        $validationError = $this->validatePayload($payload);
        if ($validationError !== null) {
            throw new \InvalidArgumentException($validationError);
        }

        $isOverwrite = $conflictMode === 'overwrite';
        $mapels = MataPelajaran::query()->get(['id', 'kode', 'nama']);
        [$mapelByKode, $mapelByNama] = $this->buildMapelLookup($mapels);
        $kelasLookup = Kelas::query()->get(['id', 'nama'])->keyBy(fn (Kelas $k) => $this->normText($k->nama));
        $studentLookup = $this->buildGlobalStudentLookup();

        $createdUjians = 0;
        $matchedUjians = 0;
        $importedAttempts = 0;
        $updatedAttempts = 0;
        $skippedAttempts = 0;
        $unmatchedUjians = 0;
        $unmatchedAttempts = 0;

        DB::transaction(function () use (
            $payload,
            $isOverwrite,
            $mapelByKode,
            $mapelByNama,
            $kelasLookup,
            $studentLookup,
            $actor,
            &$createdUjians,
            &$matchedUjians,
            &$importedAttempts,
            &$updatedAttempts,
            &$skippedAttempts,
            &$unmatchedUjians,
            &$unmatchedAttempts
        ): void {
            foreach ((array) $payload['ujians'] as $ujianPayload) {
                $judul = trim((string) ($ujianPayload['judul'] ?? ''));
                $mapelKode = trim((string) ($ujianPayload['mapel_kode'] ?? ''));
                $mapelNama = trim((string) ($ujianPayload['mapel_nama'] ?? ''));
                $kategori = trim((string) ($ujianPayload['kategori_evaluasi'] ?? 'uh'));
                $waktuMulai = ! empty($ujianPayload['waktu_mulai']) ? Carbon::parse((string) $ujianPayload['waktu_mulai']) : now();
                $waktuSelesai = ! empty($ujianPayload['waktu_selesai']) ? Carbon::parse((string) $ujianPayload['waktu_selesai']) : $waktuMulai->copy()->addMinutes(90);
                $kelasNames = (array) ($ujianPayload['kelas_names'] ?? []);
                $attempts = (array) ($ujianPayload['attempts'] ?? []);

                $mapel = $this->findMapel($mapelByKode, $mapelByNama, $mapelKode, $mapelNama);
                if (! $mapel) {
                    $unmatchedUjians++;
                    $unmatchedAttempts += count($attempts);

                    continue;
                }

                $kelasIds = [];
                foreach ($kelasNames as $kName) {
                    $k = $kelasLookup->get($this->normText((string) $kName));
                    if ($k) {
                        $kelasIds[] = $k->id;
                    }
                }

                $ujian = $this->findMatchingUjian($judul, $mapel->id, $kategori, $waktuMulai);
                if (! $ujian) {
                    $guruId = $this->resolveGuruId(
                        trim((string) ($ujianPayload['guru_email'] ?? '')),
                        $mapel->id,
                        $kelasIds,
                        $actor
                    );

                    $ujian = Ujian::create([
                        'guru_id' => $guruId,
                        'mata_pelajaran_id' => $mapel->id,
                        'judul' => $judul !== '' ? $judul : 'Ujian Sinkron '.$mapel->nama,
                        'kategori_evaluasi' => $kategori,
                        'deskripsi' => $ujianPayload['deskripsi'] ?? null,
                        'token' => strtoupper(Str::random(6)),
                        'durasi_menit' => (int) ($ujianPayload['durasi_menit'] ?? 90),
                        'waktu_mulai' => $waktuMulai,
                        'waktu_selesai' => $waktuSelesai,
                        'kkm' => (float) ($ujianPayload['kkm'] ?? 75),
                        'is_active' => false,
                        'is_mapel_agama' => (bool) ($ujianPayload['is_mapel_agama'] ?? false),
                        'target_agama' => $ujianPayload['target_agama'] ?? null,
                    ]);

                    $createdUjians++;
                } else {
                    $matchedUjians++;
                }

                // Pastikan relasi ujian_kelas tersinkron agar ujian terpusat (SAS/STS/SAT) tampil di Guru terkait
                if (! empty($kelasIds)) {
                    $ujian->kelas()->syncWithoutDetaching($kelasIds);
                }

                $existingByUser = ExamAttempt::query()
                    ->where('ujian_id', $ujian->id)
                    ->whereIn('status', ['selesai', 'waktu_habis'])
                    ->get()
                    ->keyBy('user_id');

                foreach ($attempts as $attPayload) {
                    $student = $this->matchStudent(
                        $studentLookup,
                        $this->normIdentifier($attPayload['nisn'] ?? null),
                        $this->normIdentifier($attPayload['nis'] ?? null),
                        $this->normIdentifier($attPayload['nomor_peserta'] ?? null)
                    );

                    if (! $student) {
                        $unmatchedAttempts++;

                        continue;
                    }

                    $status = in_array(($attPayload['status'] ?? 'selesai'), ['selesai', 'waktu_habis'], true)
                        ? (string) $attPayload['status']
                        : 'selesai';
                    $scoreAuto = (float) ($attPayload['score_auto'] ?? 0);
                    $scoreEssay = (float) ($attPayload['score_essay'] ?? 0);
                    $scoreTotal = (float) ($attPayload['score_total'] ?? 0);

                    /** @var ExamAttempt|null $existingAtt */
                    $existingAtt = $existingByUser->get($student->id);
                    if ($existingAtt) {
                        if (! $isOverwrite) {
                            $skippedAttempts++;

                            continue;
                        }

                        if (abs((float) $existingAtt->score_total - $scoreTotal) < 0.001
                            && abs((float) $existingAtt->score_essay - $scoreEssay) < 0.001) {
                            $skippedAttempts++;

                            continue;
                        }

                        $existingAtt->update([
                            'status' => $status,
                            'score_auto' => $scoreAuto,
                            'score_essay' => $scoreEssay,
                            'score_total' => $scoreTotal,
                            'needs_grading' => (bool) ($attPayload['needs_grading'] ?? false),
                            'violation_count' => (int) ($attPayload['violation_count'] ?? $existingAtt->violation_count),
                        ]);

                        $updatedAttempts++;
                    } else {
                        ExamAttempt::create([
                            'ujian_id' => $ujian->id,
                            'user_id' => $student->id,
                            'token_used' => (string) ($attPayload['token_used'] ?? 'SYNC'),
                            'status' => $status,
                            'started_at' => ! empty($attPayload['started_at']) ? Carbon::parse((string) $attPayload['started_at']) : $waktuMulai,
                            'finished_at' => ! empty($attPayload['finished_at']) ? Carbon::parse((string) $attPayload['finished_at']) : $waktuSelesai,
                            'score_auto' => $scoreAuto,
                            'score_essay' => $scoreEssay,
                            'score_total' => $scoreTotal,
                            'needs_grading' => (bool) ($attPayload['needs_grading'] ?? false),
                            'violation_count' => (int) ($attPayload['violation_count'] ?? 0),
                            'extra_minutes' => (int) ($attPayload['extra_minutes'] ?? 0),
                        ]);

                        $importedAttempts++;
                    }
                }
            }
        });

        return [
            'created_ujians' => $createdUjians,
            'matched_ujians' => $matchedUjians,
            'imported_attempts' => $importedAttempts,
            'updated_attempts' => $updatedAttempts,
            'skipped_attempts' => $skippedAttempts,
            'unmatched_ujians' => $unmatchedUjians,
            'unmatched_attempts' => $unmatchedAttempts,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function validatePayload(array $payload): ?string
    {
        if (($payload['schema'] ?? null) !== self::SCHEMA) {
            return 'Format file tidak dikenali. Pastikan file adalah Paket Rekap Ujian resmi (.json) hasil export dari CBTv3.';
        }

        if ((int) ($payload['version'] ?? 0) !== self::VERSION) {
            return 'Versi skema paket rekap ujian tidak kompatibel.';
        }

        if (! isset($payload['ujians']) || ! is_array($payload['ujians'])) {
            return 'Struktur data ujians tidak valid atau kosong.';
        }

        return null;
    }

    /**
     * @param  Collection<int, MataPelajaran>  $mapels
     * @return array{0: array<string, MataPelajaran>, 1: array<string, MataPelajaran>}
     */
    protected function buildMapelLookup($mapels): array
    {
        $byKode = [];
        $byNama = [];
        foreach ($mapels as $m) {
            if (trim((string) $m->kode) !== '') {
                $byKode[$this->normText((string) $m->kode)] = $m;
            }
            $byNama[$this->normText((string) $m->nama)] = $m;
        }

        return [$byKode, $byNama];
    }

    /**
     * @param  array<string, MataPelajaran>  $byKode
     * @param  array<string, MataPelajaran>  $byNama
     */
    protected function findMapel(array $byKode, array $byNama, string $kode, string $nama): ?MataPelajaran
    {
        if ($kode !== '' && isset($byKode[$this->normText($kode)])) {
            return $byKode[$this->normText($kode)];
        }

        return $nama !== '' ? ($byNama[$this->normText($nama)] ?? null) : null;
    }

    protected function findMatchingUjian(string $judul, int $mapelId, string $kategori, ?Carbon $waktuMulai): ?Ujian
    {
        $normJudul = $this->normText($judul);
        $candidates = Ujian::query()
            ->where('mata_pelajaran_id', $mapelId)
            ->where('kategori_evaluasi', $kategori)
            ->get();

        foreach ($candidates as $candidate) {
            if ($this->normText((string) $candidate->judul) !== $normJudul) {
                continue;
            }

            if ($waktuMulai !== null && $candidate->waktu_mulai !== null) {
                if ($candidate->waktu_mulai->toDateString() !== $waktuMulai->toDateString()) {
                    continue;
                }
            }

            return $candidate;
        }

        return null;
    }

    /**
     * @param  array<int, int>  $kelasIds
     */
    protected function resolveGuruId(string $guruEmail, int $mapelId, array $kelasIds, ?User $actor): int
    {
        if ($guruEmail !== '') {
            $byEmail = User::where('email', $guruEmail)->value('id');
            if ($byEmail) {
                return (int) $byEmail;
            }
        }

        $assigned = GuruMapel::query()
            ->where('mata_pelajaran_id', $mapelId)
            ->when(! empty($kelasIds), fn ($q) => $q->where(fn ($sub) => $sub->whereIn('kelas_id', $kelasIds)->orWhereNull('kelas_id')))
            ->value('guru_id');

        if ($assigned) {
            return (int) $assigned;
        }

        return (int) ($actor?->id ?? User::where('role', 'admin')->value('id'));
    }

    /**
     * @return array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}
     */
    protected function buildGlobalStudentLookup(): array
    {
        $lookup = ['nisn' => [], 'nis' => [], 'nomor_peserta' => []];
        $students = User::query()
            ->where('role', 'siswa')
            ->get(['id', 'name', 'nomor_induk', 'nis', 'nomor_peserta']);

        foreach ($students as $student) {
            $nisn = $this->normIdentifier($student->nomor_induk);
            if ($nisn !== '') {
                $lookup['nisn'][$nisn] = $student;
            }
            $nis = $this->normIdentifier($student->nis);
            if ($nis !== '') {
                $lookup['nis'][$nis] = $student;
            }
            $noPeserta = $this->normIdentifier($student->nomor_peserta);
            if ($noPeserta !== '') {
                $lookup['nomor_peserta'][$noPeserta] = $student;
            }
        }

        return $lookup;
    }

    /**
     * @param  array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}  $lookup
     */
    protected function matchStudent(array $lookup, string $nisn, string $nis, string $noPeserta): ?User
    {
        if ($nisn !== '' && isset($lookup['nisn'][$nisn])) {
            return $lookup['nisn'][$nisn];
        }
        if ($nis !== '' && isset($lookup['nis'][$nis])) {
            return $lookup['nis'][$nis];
        }
        if ($noPeserta !== '' && isset($lookup['nomor_peserta'][$noPeserta])) {
            return $lookup['nomor_peserta'][$noPeserta];
        }

        return null;
    }

    protected function normText(string $raw): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $raw) ?? $raw));
    }

    protected function normIdentifier(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }
        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return '';
        }

        return mb_strtolower($str);
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    protected function emptyPreview(array $warnings): array
    {
        return [
            'schema_ok' => false,
            'source_school' => '-',
            'exported_at' => '-',
            'total_ujians' => 0,
            'new_ujians' => 0,
            'matched_ujians' => 0,
            'unmatched_ujians' => 0,
            'total_attempts' => 0,
            'matched_attempts' => 0,
            'unmatched_attempts' => 0,
            'will_import_attempts' => 0,
            'skipped_attempts' => 0,
            'ujian_summaries' => [],
            'warnings' => $warnings,
        ];
    }
}
