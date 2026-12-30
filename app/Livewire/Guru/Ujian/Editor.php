<?php

namespace App\Livewire\Guru\Ujian;

use App\Enums\KategoriEvaluasi;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamQualityService;
use App\Services\ExamQuestionCache;
use App\Services\ExamTokenService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guru')]
class Editor extends Component
{
    use AuthorizesRequests;

    public ?int $ujianId = null;

    public string $judul = '';

    public string $kategori_evaluasi = 'LAIN-LAIN';

    public ?int $mata_pelajaran_id = null;

    public string $deskripsi = '';

    public string $token = '';

    public int $durasi_menit = 60;

    public int $min_submit_minutes = 0;

    public string $waktu_mulai = '';

    public string $waktu_selesai = '';

    public float $kkm = 75.00;

    public bool $acak_soal = false;

    public bool $acak_opsi = false;

    public bool $tampilkan_nilai = true;

    public string $nilai_dirilis_pada = '';

    public bool $is_anti_cheat = true;

    public bool $is_active = true;

    public bool $is_mapel_agama = false;

    public string $target_agama = '';

    public ?int $parent_ujian_id = null;

    public bool $is_remedial = false;

    public bool $is_susulan = false;

    /** @var array<int, int> */
    public array $selectedTargetSiswaIds = [];

    public array $selectedKelasIds = [];

    // Soal yang dipilih: array urutan ID soal [soal_id_1, soal_id_2, ...]
    public array $selectedSoalIds = [];

    // Poin override: [soal_id => poin_override]
    public array $soalOverrides = [];

    // State Modal Pemilihan Soal
    public bool $isSoalModalOpen = false;

    public string $modalSearch = '';

    public ?int $modalFilterKategoriId = null;

    public string $modalFilterTipe = '';

    public function selectAllFromKategori(int $kategoriId): void
    {
        $user = $this->currentUser();
        $soalIds = $this->applyBankSoalScope(Soal::query(), $user)
            ->where('kategori_soal_id', $kategoriId)
            ->pluck('id')
            ->toArray();

        foreach ($soalIds as $id) {
            if (! in_array($id, $this->selectedSoalIds)) {
                $this->selectedSoalIds[] = $id;
            }
        }
    }

    public function selectAllFromWacana(int $wacanaId): void
    {
        $user = $this->currentUser();
        $soalIds = $this->applyBankSoalScope(Soal::query(), $user)
            ->where('wacana_id', $wacanaId)
            ->orderBy('wacana_urutan')
            ->orderBy('id')
            ->pluck('id')
            ->toArray();

        foreach ($soalIds as $id) {
            if (! in_array($id, $this->selectedSoalIds)) {
                $this->selectedSoalIds[] = $id;
            }
        }
    }

    public function updatedMataPelajaranId(mixed $value): void
    {
        $mapelId = $value ? (int) $value : null;
        $this->syncTargetAgamaFromMapel($mapelId);

        $allowedKelasIds = $this->resolveAllowedKelasIds($this->currentUser(), $mapelId);
        if ($allowedKelasIds !== null && ! empty($this->selectedKelasIds)) {
            $this->selectedKelasIds = array_values(array_intersect(
                array_map('intval', $this->selectedKelasIds),
                $allowedKelasIds
            ));
        }
    }

    private function syncTargetAgamaFromMapel(?int $mapelId): void
    {
        if (! $mapelId) {
            $this->is_mapel_agama = false;
            $this->target_agama = '';

            return;
        }

        $mapel = MataPelajaran::find($mapelId);
        $resolvedAgama = $mapel?->agama
            ?: ($mapel ? MataPelajaran::detectAgamaFromNameOrCode($mapel->kode, $mapel->nama) : null);

        if ($resolvedAgama !== null && $resolvedAgama !== '') {
            $this->is_mapel_agama = true;
            $this->target_agama = $resolvedAgama;
        } else {
            $this->is_mapel_agama = false;
            $this->target_agama = '';
        }
    }

    public function mount(?Ujian $ujian, ExamTokenService $tokenService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isEdit = $ujian && $ujian->exists;
        abort_unless($user && $user->canModule('ujian', $isEdit ? 'update' : 'create'), 403, 'Peran Anda tidak memiliki izin mengelola Ujian.');
        if ($ujian && $ujian->exists) {
            $this->authorize('update', $ujian);
            $this->ujianId = $ujian->id;
            $this->judul = $ujian->judul;
            $this->kategori_evaluasi = $ujian->kategori_evaluasi ?: KategoriEvaluasi::LainLain->value;
            $this->mata_pelajaran_id = $ujian->mata_pelajaran_id;
            $this->deskripsi = $ujian->deskripsi ?? '';
            $this->token = $ujian->token ?? '';
            $this->durasi_menit = $ujian->durasi_menit;
            $this->min_submit_minutes = (int) ($ujian->min_submit_minutes ?? 0);
            $this->waktu_mulai = $ujian->waktu_mulai ? $ujian->waktu_mulai->format('Y-m-d\TH:i') : '';
            $this->waktu_selesai = $ujian->waktu_selesai ? $ujian->waktu_selesai->format('Y-m-d\TH:i') : '';
            $this->kkm = (float) $ujian->kkm;
            $this->acak_soal = (bool) $ujian->acak_soal;
            $this->acak_opsi = (bool) $ujian->acak_opsi;
            $this->tampilkan_nilai = (bool) $ujian->tampilkan_nilai;
            $this->nilai_dirilis_pada = $ujian->nilai_dirilis_pada ? $ujian->nilai_dirilis_pada->format('Y-m-d\TH:i') : '';
            $this->is_anti_cheat = (bool) ($ujian->is_anti_cheat ?? true);
            $this->is_active = (bool) $ujian->is_active;
            $this->target_agama = (string) ($ujian->target_agama ?? '');
            $this->is_mapel_agama = (bool) $ujian->is_mapel_agama || $this->target_agama !== '';
            if ($this->target_agama === '' && $this->mata_pelajaran_id) {
                $this->syncTargetAgamaFromMapel($this->mata_pelajaran_id);
            }

            $this->selectedKelasIds = $ujian->kelas()->pluck('kelas.id')->toArray();
            $this->parent_ujian_id = $ujian->parent_ujian_id;
            $this->is_remedial = (bool) $ujian->is_remedial;
            $this->is_susulan = (bool) $ujian->is_susulan;
            $this->selectedTargetSiswaIds = $ujian->targetSiswa()->pluck('users.id')->map(fn ($id) => (int) $id)->all();

            // Load soal-soal yang sudah dipilih dengan urutan
            $attachedSoals = $ujian->soals()->get();
            $this->selectedSoalIds = $attachedSoals->pluck('id')->toArray();
            foreach ($attachedSoals as $soal) {
                $this->soalOverrides[$soal->id] = $soal->pivot->poin_override ?? $soal->poin;
            }
        } else {
            // Nilai default untuk ujian baru
            $this->token = $tokenService->generateUniqueToken();
            $this->is_anti_cheat = (bool) CbtSetting::get('enable_anti_cheat', true);
            $now = Carbon::now()->addHour()->startOfHour();
            $this->waktu_mulai = $now->format('Y-m-d\TH:i');
            $this->waktu_selesai = $now->copy()->addDays(2)->format('Y-m-d\TH:i');

            // Auto-select mata pelajaran jika guru memiliki penugasan
            $guruId = Auth::id();
            $assignedMapels = MataPelajaran::where('is_active', true)
                ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
                ->get();
            if ($assignedMapels->count() === 1) {
                $this->mata_pelajaran_id = $assignedMapels->first()->id;
                $this->syncTargetAgamaFromMapel($this->mata_pelajaran_id);
            }

            // Pre-fill otomatis jika dibuat dari tombol "Jadwalkan Remidi" atau "Buat Ujian Susulan"
            $remedialFromId = (int) request()->query('remedial_from', 0);
            $susulanFromId = (int) request()->query('susulan_from', 0);
            if ($remedialFromId > 0) {
                $this->prefillFromRemedialSource($remedialFromId, (int) request()->query('kelas_id', 0));
            } elseif ($susulanFromId > 0) {
                $this->prefillFromSusulanSource($susulanFromId, (int) request()->query('kelas_id', 0));
            }
        }
    }

    private function prefillFromSource(int $sourceUjianId, int $filterKelasId, string $mode): ?array
    {
        $user = $this->currentUser();
        $source = Ujian::accessibleForGuru($user)->with(['kelas', 'soals'])->find($sourceUjianId);
        if (! $source) {
            return null;
        }

        $isSusulan = $mode === 'susulan';
        $this->parent_ujian_id = $source->id;
        $this->is_remedial = ! $isSusulan;
        $this->is_susulan = $isSusulan;
        $this->mata_pelajaran_id = $source->mata_pelajaran_id;
        $this->judul = ($isSusulan ? '[SUSULAN] ' : '[REMIDI] ').$source->judul;
        $this->kategori_evaluasi = $user->canManageCentralExam()
            ? ($source->kategori_evaluasi ?: KategoriEvaluasi::LainLain->value)
            : KategoriEvaluasi::LainLain->value;
        $this->deskripsi = $isSusulan
            ? 'Ujian susulan untuk peserta yang belum mengikuti ujian: '.$source->judul
            : 'Ujian remidi untuk peserta di bawah KKTP ('.$source->kkm.') dari ujian: '.$source->judul;
        $this->durasi_menit = $source->durasi_menit;
        $this->min_submit_minutes = (int) ($source->min_submit_minutes ?? 0);
        $this->kkm = (float) $source->kkm;
        $this->acak_soal = (bool) $source->acak_soal;
        $this->acak_opsi = (bool) $source->acak_opsi;
        $this->is_anti_cheat = (bool) ($source->is_anti_cheat ?? true);
        $this->is_mapel_agama = (bool) $source->is_mapel_agama;
        $this->target_agama = (string) ($source->target_agama ?? '');

        $allowedKelasIds = $source->assignedKelasIdsForGuru($user);
        $sourceKelasIds = $source->kelas->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($allowedKelasIds !== null) {
            $sourceKelasIds = array_values(array_intersect($sourceKelasIds, $allowedKelasIds));
        }
        if ($filterKelasId > 0 && in_array($filterKelasId, $sourceKelasIds, true)) {
            $sourceKelasIds = [$filterKelasId];
        }
        $this->selectedKelasIds = $sourceKelasIds;

        // Salin daftar soal dari bank soal ujian asal (guru masih bisa mengubah/menambah)
        $this->selectedSoalIds = $source->soals->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($source->soals as $soal) {
            $this->soalOverrides[$soal->id] = $soal->pivot->poin_override ?? $soal->poin;
        }

        return ['source' => $source, 'sourceKelasIds' => $sourceKelasIds];
    }

    private function prefillFromRemedialSource(int $sourceUjianId, int $filterKelasId = 0): void
    {
        $ctx = $this->prefillFromSource($sourceUjianId, $filterKelasId, 'remedial');
        if (! $ctx) {
            return;
        }

        $source = $ctx['source'];
        $sourceKelasIds = $ctx['sourceKelasIds'];

        // Ambil daftar siswa yang nilainya di bawah KKTP pada ujian asal
        $this->selectedTargetSiswaIds = ExamAttempt::query()
            ->where('ujian_id', $source->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->where('score_total', '<', (float) $source->kkm)
            ->when(! empty($sourceKelasIds), function ($q) use ($sourceKelasIds): void {
                $q->whereHas('user', fn ($uq) => $uq->whereIn('kelas_id', $sourceKelasIds));
            })
            ->pluck('user_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function prefillFromSusulanSource(int $sourceUjianId, int $filterKelasId = 0): void
    {
        $ctx = $this->prefillFromSource($sourceUjianId, $filterKelasId, 'susulan');
        if (! $ctx) {
            return;
        }

        $source = $ctx['source'];
        $sourceKelasIds = $ctx['sourceKelasIds'];

        $attemptedUserIds = ExamAttempt::query()
            ->where('ujian_id', $source->id)
            ->pluck('user_id')
            ->all();

        // Ambil seluruh siswa aktif di kelas sasaran yang BELUM pernah mengikuti ujian asal
        $this->selectedTargetSiswaIds = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when(! empty($sourceKelasIds), fn ($q) => $q->whereIn('kelas_id', $sourceKelasIds))
            ->when($source->is_mapel_agama && ! empty($source->target_agama), fn ($q) => $q->where('agama', $source->target_agama))
            ->when(! empty($attemptedUserIds), fn ($q) => $q->whereNotIn('id', $attemptedUserIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function generateNewToken(ExamTokenService $tokenService): void
    {
        $this->token = $tokenService->generateUniqueToken(excludeToken: $this->token);
    }

    public function openSoalModal(): void
    {
        $this->isSoalModalOpen = true;
    }

    public function closeSoalModal(): void
    {
        $this->isSoalModalOpen = false;
    }

    public function toggleSelectSoal(int $soalId): void
    {
        if (in_array($soalId, $this->selectedSoalIds)) {
            $this->selectedSoalIds = array_values(array_filter($this->selectedSoalIds, fn ($id) => $id !== $soalId));
            unset($this->soalOverrides[$soalId]);
        } else {
            $this->selectedSoalIds[] = $soalId;
            $soal = Soal::find($soalId);
            if ($soal) {
                $this->soalOverrides[$soalId] = $soal->poin;
            }
        }
    }

    public function removeSelectedSoal(int $soalId): void
    {
        $this->selectedSoalIds = array_values(array_filter($this->selectedSoalIds, fn ($id) => $id !== $soalId));
        unset($this->soalOverrides[$soalId]);
    }

    public function clearSelectedSoals(): void
    {
        $this->selectedSoalIds = [];
        $this->soalOverrides = [];
    }

    public function moveSoalUp(int $index): void
    {
        if ($index > 0 && isset($this->selectedSoalIds[$index])) {
            $prev = $this->selectedSoalIds[$index - 1];
            $this->selectedSoalIds[$index - 1] = $this->selectedSoalIds[$index];
            $this->selectedSoalIds[$index] = $prev;
        }
    }

    public function moveSoalDown(int $index): void
    {
        if ($index < count($this->selectedSoalIds) - 1 && isset($this->selectedSoalIds[$index])) {
            $next = $this->selectedSoalIds[$index + 1];
            $this->selectedSoalIds[$index + 1] = $this->selectedSoalIds[$index];
            $this->selectedSoalIds[$index] = $next;
        }
    }

    public function selectAllBankSoal(): void
    {
        $user = $this->currentUser();
        $query = $this->applyBankSoalScope(Soal::query(), $user);
        if ($this->mata_pelajaran_id) {
            $query->where('mata_pelajaran_id', $this->mata_pelajaran_id);
        }

        $allIds = $query->pluck('id')->toArray();
        foreach ($allIds as $soalId) {
            if (! in_array($soalId, $this->selectedSoalIds)) {
                $this->selectedSoalIds[] = $soalId;
                $soal = Soal::find($soalId);
                if ($soal) {
                    $this->soalOverrides[$soalId] = $soal->poin;
                }
            }
        }
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('ujian', $this->ujianId ? 'update' : 'create'), 403, 'Peran Anda tidak memiliki izin menyimpan Ujian.');
        $user = $this->currentUser();
        $guruId = $user->id;

        $allowedKategori = $user->canManageCentralExam()
            ? KategoriEvaluasi::values()
            : KategoriEvaluasi::dailyValues();

        $this->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori_evaluasi' => ['required', Rule::in($allowedKategori)],
            'mata_pelajaran_id' => [
                'required',
                'exists:mata_pelajaran,id',
                function ($attribute, $value, $fail) use ($guruId, $user) {
                    if ($user->canAccessAllMapel()) {
                        return;
                    }
                    $hasAssignment = GuruMapel::where('guru_id', $guruId)->exists();
                    if ($hasAssignment) {
                        $isAssigned = GuruMapel::where('guru_id', $guruId)
                            ->where('mata_pelajaran_id', $value)
                            ->exists();
                        if (! $isAssigned) {
                            $fail('Anda hanya dapat membuat ujian untuk mata pelajaran yang Anda ampu.');
                        }
                    }
                },
            ],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
            'min_submit_minutes' => ['required', 'integer', 'min:0', 'lte:durasi_menit'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_dirilis_pada' => ['nullable', 'date'],
            'token' => ['required', 'string', 'min:4', 'max:10'],
            'selectedKelasIds' => ['required', 'array', 'min:1'],
            'selectedSoalIds' => ['required', 'array', 'min:1'],
            'target_agama' => ['nullable', 'in:'.implode(',', User::AGAMA_OPTIONS)],
            'is_remedial' => ['boolean'],
            'is_susulan' => ['boolean'],
            'selectedTargetSiswaIds' => ['array'],
            'selectedTargetSiswaIds.*' => ['integer', 'exists:users,id'],
        ], [
            'judul.required' => 'Judul ujian wajib diisi.',
            'mata_pelajaran_id.required' => 'Pilih mata pelajaran untuk ujian ini.',
            'durasi_menit.required' => 'Durasi pengerjaan wajib diisi.',
            'durasi_menit.min' => 'Durasi ujian minimal 1 menit.',
            'durasi_menit.max' => 'Durasi ujian maksimal 600 menit.',
            'min_submit_minutes.required' => 'Batas minimal waktu submit wajib diisi (isi 0 jika tanpa batas).',
            'min_submit_minutes.min' => 'Batas minimal waktu submit tidak boleh bernilai negatif.',
            'min_submit_minutes.lte' => 'Batas minimal submit tidak boleh melebihi durasi ujian.',
            'waktu_mulai.required' => 'Waktu mulai ujian wajib diisi.',
            'waktu_selesai.required' => 'Waktu selesai ujian wajib diisi.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
            'kkm.required' => 'Nilai KKM wajib diisi.',
            'kkm.min' => 'Nilai KKM minimal 0.',
            'kkm.max' => 'Nilai KKM maksimal 100.',
            'token.required' => 'Token ujian wajib diisi (4–10 karakter).',
            'token.min' => 'Token ujian minimal 4 karakter.',
            'token.max' => 'Token ujian maksimal 10 karakter.',
            'selectedKelasIds.required' => 'Pilih minimal satu kelas peserta ujian.',
            'selectedKelasIds.min' => 'Pilih minimal satu kelas peserta ujian.',
            'selectedSoalIds.required' => 'Pilih minimal satu butir soal dari daftar bank soal untuk ujian ini.',
            'selectedSoalIds.min' => 'Pilih minimal satu butir soal dari daftar bank soal untuk ujian ini.',
        ]);

        $selectedMapel = $this->mata_pelajaran_id ? MataPelajaran::find($this->mata_pelajaran_id) : null;
        $autoMapelAgama = $selectedMapel?->agama
            ?: ($selectedMapel ? MataPelajaran::detectAgamaFromNameOrCode($selectedMapel->kode, $selectedMapel->nama) : null);
        $effectiveTargetAgama = $autoMapelAgama ?: (trim($this->target_agama) !== '' ? trim($this->target_agama) : null);
        $this->is_mapel_agama = $effectiveTargetAgama !== null;
        $this->target_agama = $effectiveTargetAgama ?? '';

        DB::transaction(function () use ($guruId, $effectiveTargetAgama) {
            $data = [
                'guru_id' => $guruId,
                'mata_pelajaran_id' => $this->mata_pelajaran_id,
                'judul' => $this->judul,
                'kategori_evaluasi' => $this->kategori_evaluasi,
                'deskripsi' => $this->deskripsi,
                'token' => strtoupper(trim($this->token)),
                'durasi_menit' => $this->durasi_menit,
                'min_submit_minutes' => $this->min_submit_minutes,
                'waktu_mulai' => Carbon::parse($this->waktu_mulai),
                'waktu_selesai' => Carbon::parse($this->waktu_selesai),
                'kkm' => $this->kkm,
                'acak_soal' => $this->acak_soal,
                'acak_opsi' => $this->acak_opsi,
                'tampilkan_nilai' => $this->tampilkan_nilai,
                'nilai_dirilis_pada' => ($this->tampilkan_nilai && trim($this->nilai_dirilis_pada) !== '') ? Carbon::parse($this->nilai_dirilis_pada) : null,
                'is_anti_cheat' => $this->is_anti_cheat,
                'is_active' => $this->is_active,
                'is_mapel_agama' => $effectiveTargetAgama !== null,
                'target_agama' => $effectiveTargetAgama,
                'parent_ujian_id' => ($this->is_remedial || $this->is_susulan) ? $this->parent_ujian_id : null,
                'is_remedial' => $this->is_remedial,
                'is_susulan' => $this->is_susulan && ! $this->is_remedial,
            ];

            if ($this->ujianId) {
                $ujian = Ujian::findOrFail($this->ujianId);
                $this->authorize('update', $ujian);
                $ujian->update($data);
            } else {
                $ujian = Ujian::create($data);
                $this->ujianId = $ujian->id;
            }

            // Sync kelas target
            $ujian->kelas()->sync($this->selectedKelasIds);

            // Sync target siswa khusus remidi / susulan (kosongkan jika ujian reguler)
            $ujian->targetSiswa()->sync(($this->is_remedial || $this->is_susulan) ? array_values(array_unique(array_map('intval', $this->selectedTargetSiswaIds))) : []);

            // Sync butir soal beserta urutan dan bobot poin override
            $syncSoal = [];
            foreach ($this->selectedSoalIds as $index => $soalId) {
                $rawPoin = isset($this->soalOverrides[$soalId])
                    ? str_replace(',', '.', trim((string) $this->soalOverrides[$soalId]))
                    : '';
                $poin = ($rawPoin !== '' && is_numeric($rawPoin))
                    ? (float) $rawPoin
                    : null;

                $syncSoal[$soalId] = [
                    'urutan' => $index + 1,
                    'poin_override' => $poin,
                ];
            }
            $ujian->soals()->sync($syncSoal);

            ExamQuestionCache::forgetUjian($ujian->id);
        });

        session()->flash('swal_alert', [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => 'Jadwal dan pengaturan butir soal ujian berhasil disimpan.',
        ]);

        $redirectRoute = $this->currentUser()->isAdmin() ? route('admin.ujian.index') : route('guru.ujian.index');
        $this->redirect($redirectRoute, navigate: true);
    }

    public function render()
    {
        $user = $this->currentUser();
        $guruId = $user->id;

        if ($user->canAccessAllMapel()) {
            $mapels = MataPelajaran::where('is_active', true)->orderBy('nama')->get();
            $assignedMapels = collect();
        } else {
            // Ambil hanya mata pelajaran yang aktif dan diampu oleh guru ini
            $assignedMapels = MataPelajaran::where('is_active', true)
                ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
                ->orderBy('nama')
                ->get();

            $mapels = $assignedMapels->isNotEmpty()
                ? $assignedMapels
                : MataPelajaran::where('is_active', true)->orderBy('nama')->get();
        }

        if ($assignedMapels->count() === 1 && ! $this->mata_pelajaran_id) {
            $this->mata_pelajaran_id = $assignedMapels->first()->id;
            $this->syncTargetAgamaFromMapel($this->mata_pelajaran_id);
        }

        $selectedMapel = $mapels->firstWhere('id', (int) $this->mata_pelajaran_id);
        $selectedMapelAgama = $selectedMapel?->agama
            ?: ($selectedMapel ? MataPelajaran::detectAgamaFromNameOrCode($selectedMapel->kode, $selectedMapel->nama) : null);

        $allowedKelasIds = $this->resolveAllowedKelasIds($user, $this->mata_pelajaran_id);
        $kelasList = Kelas::query()
            ->when($allowedKelasIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedKelasIds ?: [0]))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        // Ambil data soal terpilih
        $selectedSoals = empty($this->selectedSoalIds)
            ? collect()
            : Soal::with(['kategoriSoal', 'mataPelajaran', 'wacana'])
                ->whereIn('id', $this->selectedSoalIds)
                ->get()
                ->sortBy(function ($soal) {
                    return array_search($soal->id, $this->selectedSoalIds);
                });

        // Hitung total poin
        $totalPoin = 0;
        foreach ($selectedSoals as $soal) {
            $rawOverride = $this->soalOverrides[$soal->id] ?? null;
            $normalizedOverride = $rawOverride !== null ? str_replace(',', '.', trim((string) $rawOverride)) : '';
            $totalPoin += ($normalizedOverride !== '' && is_numeric($normalizedOverride))
                ? (float) $normalizedOverride
                : (float) $soal->poin;
        }

        // Ambil daftar bank soal untuk modal pemilih soal (Admin & Koordinator bisa akses bank soal ujian bersama lintas guru)
        $isAdmin = $user->isAdmin();
        $bankSoalQuery = $this->applyBankSoalScope(
            Soal::with(['kategoriSoal', 'mataPelajaran', 'wacana']),
            $user
        );

        if ($this->mata_pelajaran_id) {
            $bankSoalQuery->where('mata_pelajaran_id', $this->mata_pelajaran_id);
        }

        if ($this->modalSearch) {
            $bankSoalQuery->where('pertanyaan', 'like', '%'.$this->modalSearch.'%');
        }

        if ($this->modalFilterKategoriId) {
            $bankSoalQuery->where('kategori_soal_id', $this->modalFilterKategoriId);
        }

        if ($this->modalFilterTipe) {
            $bankSoalQuery->where('tipe', $this->modalFilterTipe);
        }

        $bankSoals = $bankSoalQuery->latest('id')->get();

        $kategoris = $this->applyBankSoalScope(KategoriSoal::query(), $user, true)
            ->when($this->mata_pelajaran_id, fn ($q) => $q->where('mata_pelajaran_id', $this->mata_pelajaran_id))
            ->orderBy('nama')
            ->get();

        $kategoriEvaluasiOptions = $user->canManageCentralExam()
            ? KategoriEvaluasi::values()
            : KategoriEvaluasi::dailyValues();

        $remedialStudents = (($this->is_remedial || $this->is_susulan) && ! empty($this->selectedKelasIds))
            ? User::with('kelas:id,nama')
                ->where('role', 'siswa')
                ->where('is_active', true)
                ->whereIn('kelas_id', $this->selectedKelasIds)
                ->orderBy('kelas_id')
                ->orderBy('name')
                ->get(['id', 'name', 'nomor_induk', 'kelas_id'])
            : collect();

        $qualityReport = app(ExamQualityService::class)->analyzeSoalIds($this->selectedSoalIds);

        return view('livewire.guru.ujian.editor', array_merge(
            compact('mapels', 'kelasList', 'selectedSoals', 'totalPoin', 'bankSoals', 'kategoris', 'selectedMapelAgama', 'kategoriEvaluasiOptions', 'remedialStudents', 'qualityReport'),
            ['title' => ($this->ujianId ? 'Edit Ujian' : 'Buat Ujian Baru').' - CBT']
        ));
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Daftar ID kelas yang boleh dipilih pada editor ujian (null = semua kelas).
     *
     * @return array<int, int>|null
     */
    private function resolveAllowedKelasIds(User $user, ?int $mapelId): ?array
    {
        if ($user->isAdmin() || $user->canAccessAllMapel()) {
            return null;
        }

        $hasAnyAssignment = GuruMapel::where('guru_id', $user->id)->exists();
        if (! $hasAnyAssignment) {
            return null;
        }

        $rows = GuruMapel::where('guru_id', $user->id)
            ->when($mapelId, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->get(['kelas_id']);

        if ($rows->contains(fn ($r): bool => $r->kelas_id === null)) {
            return null;
        }

        return $rows->pluck('kelas_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    private function applyBankSoalScope(Builder $query, User $user, bool $forKategori = false): Builder
    {
        if ($user->isAdmin() || $user->canAccessAllMapel()) {
            return $query;
        }

        if ($user->canManageCentralExam()) {
            return $query->where(function ($q) use ($user, $forKategori): void {
                $q->where('guru_id', $user->id);
                if ($forKategori) {
                    $q->orWhereIn('kategori_evaluasi', KategoriEvaluasi::centralValues());
                } else {
                    $q->orWhereHas('kategoriSoal', fn ($kq) => $kq->whereIn('kategori_evaluasi', KategoriEvaluasi::centralValues()));
                }
            });
        }

        // Guru non-koordinator tetap bisa memakai butir soal Ujian Bersama sesuai mapel ampuannya
        $assignedMapelIds = GuruMapel::where('guru_id', $user->id)
            ->pluck('mata_pelajaran_id')
            ->unique()
            ->values()
            ->all();

        return $query->where(function (Builder $q) use ($user, $forKategori, $assignedMapelIds): void {
            $q->where('guru_id', $user->id);

            if (! empty($assignedMapelIds)) {
                $q->orWhere(function (Builder $central) use ($forKategori, $assignedMapelIds): void {
                    $central->whereIn('mata_pelajaran_id', $assignedMapelIds);
                    if ($forKategori) {
                        $central->whereIn('kategori_evaluasi', KategoriEvaluasi::centralValues());
                    } else {
                        $central->whereHas('kategoriSoal', fn (Builder $kq) => $kq->whereIn('kategori_evaluasi', KategoriEvaluasi::centralValues()));
                    }
                });
            }
        });
    }
}
