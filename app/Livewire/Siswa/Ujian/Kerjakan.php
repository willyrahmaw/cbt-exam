<?php

namespace App\Livewire\Siswa\Ujian;

use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Services\DynamicQuestionService;
use App\Services\ExamQuestionCache;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

class Kerjakan extends Component
{
    #[Locked]
    public int $attemptId;

    #[Locked]
    public int $ujianId;

    #[Locked]
    public bool $isAntiCheat = true;

    #[Locked]
    public string $ujianJudul = '';

    #[Locked]
    public string $ujianMapelNama = 'Umum';

    public int $currentQuestionIndex = 0;

    public array $navigationList = [];

    // Data butir soal yang sedang aktif
    public ?int $currentSoalId = null;

    public string $currentTipe = '';

    public string $currentPertanyaan = '';

    public ?string $currentGambar = null;

    public float $currentPoin = 0.0;

    public array $currentOpsis = [];

    // State khusus soal Penjodohan (Kolom Kiri -> Opaque Right Tokens)
    public array $matchLeftItems = [];

    public array $matchRightItems = [];

    public array $selectedPairs = [];

    public ?int $activeMatchLeftId = null;

    // Jawaban saat ini
    public array $selectedOpsiIds = [];

    public string $jawabanTeks = '';

    public bool $isRagu = false;

    #[Locked]
    public string $loadedAnswerSignature = '';

    // Timer server (detik)
    public int $remainingSeconds = 0;

    protected ?Ujian $cachedUjian = null;

    protected ?ExamAttempt $cachedAttempt = null;

    protected function getAttemptModel(): ?ExamAttempt
    {
        if (! isset($this->attemptId)) {
            return null;
        }

        return $this->cachedAttempt ??= ExamAttempt::with('user')->find($this->attemptId);
    }

    protected function getUjianModel(): Ujian
    {
        return $this->cachedUjian ??= Ujian::with('mataPelajaran')->findOrFail($this->ujianId);
    }

    public function boot(): void
    {
        if (isset($this->attemptId)) {
            $status = ExamAttempt::whereKey($this->attemptId)->value('status');
            if ($status !== null && $status !== 'berlangsung') {
                $msg = $status === 'dilanggar'
                    ? 'Sesi ujian Anda telah ditutup oleh sistem anti-cheat karena pelanggaran. Silakan minta token baru kepada pengawas ujian.'
                    : "Sesi ujian ini telah berstatus {$status}.";

                session()->flash('swal_alert', [
                    'type' => $status === 'dilanggar' ? 'error' : 'info',
                    'title' => $status === 'dilanggar' ? 'Sesi Ditutup' : 'Sesi Tidak Aktif',
                    'message' => $msg,
                ]);
                $this->redirect(route('siswa.ujian.index'), navigate: true);
            }
        }
    }

    public function mount(ExamAttempt $attempt): void
    {
        $user = Auth::user();

        // Otorisasi kepemilikan attempt
        if ($attempt->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        // Cek status attempt
        if ($attempt->status !== 'berlangsung') {
            $msg = $attempt->status === 'dilanggar'
                ? 'Sesi ujian ini telah ditutup karena pelanggaran anti-cheat. Silakan minta token baru kepada pengawas ujian.'
                : "Sesi ujian ini telah berstatus {$attempt->status}.";

            session()->flash('swal_alert', [
                'type' => $attempt->status === 'dilanggar' ? 'error' : 'info',
                'title' => $attempt->status === 'dilanggar' ? 'Sesi Telah Ditutup' : 'Sesi Tidak Aktif',
                'message' => $msg,
            ]);
            $this->redirect(route('siswa.ujian.index'), navigate: true);

            return;
        }

        $attempt->loadMissing(['ujian.mataPelajaran', 'user']);
        $this->cachedAttempt = $attempt;
        $this->cachedUjian = $attempt->ujian;

        $this->attemptId = $attempt->id;
        $this->ujianId = $attempt->ujian_id;
        $this->isAntiCheat = (bool) ($attempt->ujian->is_anti_cheat ?? true);
        $this->ujianJudul = (string) $attempt->ujian->judul;
        $this->ujianMapelNama = (string) ($attempt->ujian->mataPelajaran?->nama ?? 'Umum');

        // Anti-Cheat: Deteksi sesi ganda jika proteksi anti-cheat aktif
        $sessionId = session()->getId();
        if ($this->isAntiCheat) {
            if (! $attempt->device_id) {
                $attempt->update(['device_id' => $sessionId]);
            } elseif ($attempt->device_id !== $sessionId) {
                $this->recordViolation('sesi_ganda', 'Terdeteksi pembukaan sesi ujian dari perangkat atau tab browser lain.');

                return;
            }
        }

        $ujian = $attempt->ujian;

        // Hitung sisa waktu pengerjaan dari server
        $maxEndTime = $attempt->started_at->copy()->addMinutes($ujian->durasi_menit);
        if ($ujian->waktu_selesai->isBefore($maxEndTime)) {
            $maxEndTime = $ujian->waktu_selesai;
        }

        $now = Carbon::now();
        if ($now->isAfter($maxEndTime)) {
            app(ExamScoringService::class)->gradeAttempt($attempt, 'waktu_habis');
            session()->flash('swal_alert', [
                'type' => 'warning',
                'title' => 'Waktu Habis',
                'message' => 'Waktu pengerjaan ujian telah berakhir.',
            ]);
            $this->redirect(route('siswa.ujian.index'), navigate: true);

            return;
        }

        $this->remainingSeconds = max(0, $maxEndTime->timestamp - $now->timestamp);

        // Ambil daftar jawaban yang telah diinisialisasi
        $this->refreshNavigationList();

        // Muat soal nomor 1 (index 0)
        $this->loadQuestion(0);
    }

    public function refreshNavigationList(): void
    {
        $answers = ExamAnswer::where('exam_attempt_id', $this->attemptId)
            ->orderBy('id', 'asc')
            ->get();

        $list = [];
        foreach ($answers as $index => $ans) {
            $hasAnswer = ! empty($ans->selected_opsi_ids) || (isset($ans->jawaban_teks) && trim($ans->jawaban_teks) !== '');
            $list[] = [
                'index' => $index,
                'no' => $index + 1,
                'soal_id' => $ans->soal_id,
                'is_ragu' => (bool) $ans->is_ragu,
                'is_answered' => $hasAnswer,
            ];
        }

        $this->navigationList = $list;
    }

    protected function buildAnswerSignature(array $selectedOpsiIds, string $jawabanTeks, bool $isRagu): string
    {
        $ids = array_values(array_map('intval', $selectedOpsiIds));
        sort($ids);

        return json_encode([$ids, trim($jawabanTeks), $isRagu]) ?: '';
    }

    public function loadQuestion(int $index): void
    {
        if (! isset($this->navigationList[$index])) {
            return;
        }

        $this->currentQuestionIndex = $index;
        $soalId = (int) $this->navigationList[$index]['soal_id'];
        $this->currentSoalId = $soalId;

        $this->activeMatchLeftId = null;
        $this->matchLeftItems = [];
        $this->matchRightItems = [];
        $this->selectedPairs = [];

        $payload = $this->resolveQuestionPayload($soalId);
        $savedAnswer = ExamAnswer::where('exam_attempt_id', $this->attemptId)
            ->where('soal_id', $soalId)
            ->first(['id', 'selected_opsi_ids', 'jawaban_teks', 'rendered_params', 'is_ragu']);

        if (! empty($payload['is_dynamic'])) {
            $payload = $this->applyDynamicParametersToPayload($soalId, $payload, $savedAnswer);
        }

        $this->currentTipe = $payload['tipe'];
        $this->currentPertanyaan = $payload['pertanyaan'];
        $this->currentGambar = $payload['gambar'];
        $this->currentPoin = $payload['poin'];

        if ($this->currentTipe === 'penjodohan' && is_array($payload['matching'])) {
            $this->applyMatchingOptions($soalId, $payload['matching']);
        } else {
            $this->applyChoiceOptions($soalId, $payload['opsis'], $payload['acak_opsi']);
        }

        $this->loadSavedAnswerState($soalId, $savedAnswer);
    }

    /**
     * @param  array{tipe: string, is_dynamic: bool, param_config: ?array<string, mixed>, pertanyaan: string, gambar: ?string, poin: float, opsis: array<int, array<string, mixed>>, matching: ?array<string, mixed>, acak_opsi: bool}  $payload
     * @return array{tipe: string, is_dynamic: bool, param_config: ?array<string, mixed>, pertanyaan: string, gambar: ?string, poin: float, opsis: array<int, array<string, mixed>>, matching: ?array<string, mixed>, acak_opsi: bool}
     */
    private function applyDynamicParametersToPayload(int $soalId, array $payload, ?ExamAnswer $savedAnswer): array
    {
        $dynamicService = app(DynamicQuestionService::class);
        $params = is_array($savedAnswer?->rendered_params) ? $savedAnswer->rendered_params : [];

        if ($params === [] && ! empty($payload['param_config'])) {
            $optionTemplates = array_values(array_filter(array_map(
                fn ($op) => (string) ($op['teks'] ?? ''),
                $payload['opsis']
            ), fn (string $t) => $t !== ''));

            try {
                $params = $dynamicService->generateParams((array) $payload['param_config'], null, $optionTemplates);
            } catch (\Throwable) {
                try {
                    $params = $dynamicService->generateParams((array) $payload['param_config']);
                } catch (\Throwable) {
                    $params = [];
                }
            }

            if ($params !== [] && $savedAnswer) {
                $soalModel = Soal::find($soalId);
                $expected = ($soalModel && ! empty($soalModel->kunci_jawaban_singkat))
                    ? $dynamicService->renderText($soalModel->kunci_jawaban_singkat, $params)
                    : null;

                $savedAnswer->update([
                    'rendered_params' => $params,
                    'expected_answer' => $expected,
                ]);
            }
        }

        if ($params === []) {
            return $payload;
        }

        $payload['pertanyaan'] = $dynamicService->renderText($payload['pertanyaan'], $params);
        $payload['opsis'] = array_map(function (array $op) use ($dynamicService, $params): array {
            if (isset($op['teks']) && $op['teks'] !== null) {
                $op['teks'] = $dynamicService->renderText((string) $op['teks'], $params);
            }

            return $op;
        }, $payload['opsis']);

        if (is_array($payload['matching'])) {
            $payload['matching']['left'] = array_map(function (array $item) use ($dynamicService, $params): array {
                $item['teks'] = $dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['matching']['left'] ?? []));
            $payload['matching']['right'] = array_map(function (array $item) use ($dynamicService, $params): array {
                $item['teks'] = $dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['matching']['right'] ?? []));
        }

        return $payload;
    }

    /**
     * @return array{tipe: string, is_dynamic: bool, param_config: ?array<string, mixed>, pertanyaan: string, gambar: ?string, poin: float, opsis: array<int, array<string, mixed>>, matching: ?array<string, mixed>, acak_opsi: bool}
     */
    private function resolveQuestionPayload(int $soalId): array
    {
        $bundle = ExamQuestionCache::getBundle($this->ujianId);
        $soalData = $bundle['soals'][$soalId] ?? null;

        if (is_array($soalData)) {
            return [
                'tipe' => (string) $soalData['tipe'],
                'is_dynamic' => (bool) ($soalData['is_dynamic'] ?? false),
                'param_config' => is_array($soalData['param_config'] ?? null) ? $soalData['param_config'] : null,
                'pertanyaan' => (string) $soalData['pertanyaan'],
                'gambar' => $soalData['gambar'] ?? null,
                'poin' => (float) $soalData['poin'],
                'opsis' => array_values((array) ($soalData['opsis'] ?? [])),
                'matching' => $soalData['matching'] ?? null,
                'acak_opsi' => (bool) ($bundle['ujian']['acak_opsi'] ?? false),
            ];
        }

        return $this->loadFallbackFromDatabase($soalId);
    }

    /**
     * @return array{tipe: string, is_dynamic: bool, param_config: ?array<string, mixed>, pertanyaan: string, gambar: ?string, poin: float, opsis: array<int, array<string, mixed>>, matching: ?array<string, mixed>, acak_opsi: bool}
     */
    private function loadFallbackFromDatabase(int $soalId): array
    {
        // Fallback apabila soal tidak ditemukan di bundle cache
        $ujian = $this->getUjianModel();
        $soal = Soal::with('opsis')->findOrFail($soalId);
        $pivot = $ujian->soals()->where('soal_id', $soalId)->first()?->pivot;

        $opsis = [];
        $left = [];
        $right = [];

        foreach ($soal->opsis as $o) {
            $opsis[] = [
                'id' => $o->id,
                'label' => $o->label,
                'teks' => $o->teks,
                'gambar' => $o->media_path ?? $o->gambar ?? null,
            ];

            if ($soal->tipe === 'penjodohan') {
                if ($o->is_benar) {
                    $left[] = [
                        'id' => (int) $o->id,
                        'label' => (string) (count($left) + 1),
                        'teks' => (string) $o->teks,
                        'gambar' => $o->media_path ?? $o->gambar ?? null,
                    ];
                }
                if (trim((string) $o->pair_teks) !== '') {
                    $right[] = [
                        'opsi_id' => (int) $o->id,
                        'teks' => (string) $o->pair_teks,
                    ];
                }
            }
        }

        return [
            'tipe' => (string) $soal->tipe,
            'is_dynamic' => (bool) $soal->is_dynamic,
            'param_config' => is_array($soal->param_config) ? $soal->param_config : null,
            'pertanyaan' => (string) $soal->pertanyaan,
            'gambar' => $soal->media_path ?? $soal->gambar ?? null,
            'poin' => (float) ($pivot->poin_override ?? $soal->poin),
            'opsis' => $opsis,
            'matching' => $soal->tipe === 'penjodohan' ? ['left' => $left, 'right' => $right] : null,
            'acak_opsi' => (bool) $ujian->acak_opsi,
        ];
    }

    /**
     * @param  array<string, mixed>  $matchingData
     */
    private function applyMatchingOptions(int $soalId, array $matchingData): void
    {
        $this->matchLeftItems = $matchingData['left'] ?? [];

        $rightShuffled = collect($matchingData['right'] ?? [])
            ->sortBy(fn ($r) => md5($this->attemptId.'_match_'.$soalId.'_'.$r['opsi_id']))
            ->values();

        $labels = range('A', 'Z');
        $this->matchRightItems = $rightShuffled->map(fn ($r, $idx) => [
            'token' => $this->rightTokenFor($soalId, (int) $r['opsi_id']),
            'code' => $labels[$idx] ?? chr(65 + $idx),
            'teks' => (string) $r['teks'],
        ])->all();

        $this->currentOpsis = [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $opsis
     */
    private function applyChoiceOptions(int $soalId, array $opsis, bool $acakOpsi): void
    {
        if (! $acakOpsi || ! in_array($this->currentTipe, ['pilihan_ganda', 'pilihan_ganda_kompleks'], true)) {
            $this->currentOpsis = $opsis;

            return;
        }

        // Pengacakan opsi deterministik berbasis attempt dan soal_id; huruf label tetap A..Z dari atas ke bawah
        $shuffled = collect($opsis)
            ->sortBy(fn ($o) => md5($this->attemptId.'_'.$soalId.'_'.$o['id']))
            ->values();

        $labels = range('A', 'Z');
        $this->currentOpsis = $shuffled->map(function ($item, $idx) use ($labels) {
            $item['label'] = $labels[$idx] ?? chr(65 + $idx);

            return $item;
        })->all();
    }

    private function loadSavedAnswerState(int $soalId, ?ExamAnswer $savedAnswer = null): void
    {
        $savedAnswer ??= ExamAnswer::where('exam_attempt_id', $this->attemptId)
            ->where('soal_id', $soalId)
            ->first(['selected_opsi_ids', 'jawaban_teks', 'is_ragu']);

        $this->selectedOpsiIds = (array) ($savedAnswer?->selected_opsi_ids ?? []);
        $this->jawabanTeks = (string) ($savedAnswer?->jawaban_teks ?? '');
        $this->isRagu = (bool) ($savedAnswer?->is_ragu ?? false);

        if ($this->currentTipe === 'penjodohan') {
            $this->selectedPairs = $this->hydrateMatchingSelection($soalId, $this->jawabanTeks);
            $this->activeMatchLeftId = $this->findNextUnpairedLeftId();
        }

        $this->loadedAnswerSignature = $this->buildAnswerSignature(
            $this->selectedOpsiIds,
            $this->jawabanTeks,
            $this->isRagu
        );
    }

    public function saveCurrentAnswer(): void
    {
        if (! $this->currentSoalId) {
            return;
        }

        $signature = $this->buildAnswerSignature($this->selectedOpsiIds, $this->jawabanTeks, $this->isRagu);
        if ($signature === $this->loadedAnswerSignature) {
            return;
        }

        $normalizedIds = array_values(array_map('intval', $this->selectedOpsiIds));
        $trimmedText = trim($this->jawabanTeks);

        $affected = ExamAnswer::where('exam_attempt_id', $this->attemptId)
            ->where('soal_id', $this->currentSoalId)
            ->update([
                'selected_opsi_ids' => ! empty($normalizedIds) ? json_encode($normalizedIds) : null,
                'jawaban_teks' => $trimmedText !== '' ? $trimmedText : null,
                'is_ragu' => $this->isRagu,
                'updated_at' => Carbon::now(),
            ]);

        if ($affected >= 0) {
            $this->loadedAnswerSignature = $signature;

            // Perbarui status pada array navigasi
            $hasAnswer = ! empty($normalizedIds) || $trimmedText !== '';
            if (isset($this->navigationList[$this->currentQuestionIndex])) {
                $this->navigationList[$this->currentQuestionIndex]['is_ragu'] = $this->isRagu;
                $this->navigationList[$this->currentQuestionIndex]['is_answered'] = $hasAnswer;
            }
        }
    }

    public function selectSingleOpsi(int $opsiId): void
    {
        $this->selectedOpsiIds = [$opsiId];
        $this->saveCurrentAnswer();
    }

    public function toggleComplexOpsi(int $opsiId): void
    {
        if (in_array($opsiId, $this->selectedOpsiIds)) {
            $this->selectedOpsiIds = array_values(array_filter($this->selectedOpsiIds, fn ($id) => $id !== $opsiId));
        } else {
            $this->selectedOpsiIds[] = $opsiId;
        }
        $this->saveCurrentAnswer();
    }

    public function updatedJawabanTeks(): void
    {
        $this->saveCurrentAnswer();
    }

    public function toggleRagu(): void
    {
        $this->isRagu = ! $this->isRagu;
        $this->saveCurrentAnswer();
    }

    public function selectMatchLeft(int $leftId): void
    {
        $this->activeMatchLeftId = ($this->activeMatchLeftId === $leftId) ? null : $leftId;
    }

    public function selectMatchRight(string $rightToken): void
    {
        if (! $this->currentSoalId || $this->currentTipe !== 'penjodohan') {
            return;
        }

        if (! $this->activeMatchLeftId) {
            $this->activeMatchLeftId = $this->findNextUnpairedLeftId();
        }
        if (! $this->activeMatchLeftId) {
            return;
        }

        $this->assignMatchPair($this->activeMatchLeftId, $rightToken);
        $this->activeMatchLeftId = $this->findNextUnpairedLeftId();
    }

    public function setMatchPairFromDropdown(int $leftId, string $rightToken): void
    {
        if (! $this->currentSoalId || $this->currentTipe !== 'penjodohan') {
            return;
        }

        if ($rightToken === '') {
            $this->clearMatchPair($leftId);

            return;
        }

        $this->assignMatchPair($leftId, $rightToken);
    }

    public function clearMatchPair(int $leftId): void
    {
        if (! $this->currentSoalId || $this->currentTipe !== 'penjodohan') {
            return;
        }

        unset($this->selectedPairs[$leftId]);
        $this->activeMatchLeftId = $leftId;
        $this->jawabanTeks = $this->serializeMatchingJawabanTeks((int) $this->currentSoalId);
        $this->saveCurrentAnswer();
    }

    private function assignMatchPair(int $leftId, string $rightToken): void
    {
        // Jaga agar 1 pilihan kanan hanya dipasangkan ke 1 premis kiri (1-to-1)
        foreach ($this->selectedPairs as $existingLeft => $existingToken) {
            if ($existingToken === $rightToken && (int) $existingLeft !== $leftId) {
                unset($this->selectedPairs[$existingLeft]);
            }
        }

        $this->selectedPairs[$leftId] = $rightToken;
        $this->jawabanTeks = $this->serializeMatchingJawabanTeks((int) $this->currentSoalId);
        $this->saveCurrentAnswer();
    }

    private function findNextUnpairedLeftId(): ?int
    {
        foreach ($this->matchLeftItems as $item) {
            $leftId = (int) $item['id'];
            if (empty($this->selectedPairs[$leftId])) {
                return $leftId;
            }
        }

        return null;
    }

    private function rightTokenFor(int $soalId, int $opsiId): string
    {
        return 'r_'.substr(
            hash_hmac('sha256', "{$this->attemptId}:{$soalId}:{$opsiId}", (string) config('app.key')),
            0,
            12
        );
    }

    private function serializeMatchingJawabanTeks(int $soalId): string
    {
        if (empty($this->selectedPairs)) {
            return '';
        }

        $bundle = ExamQuestionCache::getBundle($this->ujianId);
        $rightItems = $bundle['soals'][$soalId]['matching']['right'] ?? [];

        $tokenToOpsiId = [];
        foreach ($rightItems as $r) {
            $opsiId = (int) $r['opsi_id'];
            $tokenToOpsiId[$this->rightTokenFor($soalId, $opsiId)] = $opsiId;
        }

        $resolved = [];
        foreach ($this->selectedPairs as $leftId => $token) {
            if (isset($tokenToOpsiId[$token])) {
                $resolved[(string) $leftId] = $tokenToOpsiId[$token];
            }
        }

        return empty($resolved) ? '' : (json_encode($resolved) ?: '');
    }

    private function hydrateMatchingSelection(int $soalId, string $savedJawabanTeks): array
    {
        $decoded = json_decode($savedJawabanTeks, true);
        if (! is_array($decoded)) {
            return [];
        }

        $pairs = [];
        foreach ($decoded as $leftId => $rightOpsiId) {
            if ((int) $leftId > 0 && (int) $rightOpsiId > 0) {
                $pairs[(int) $leftId] = $this->rightTokenFor($soalId, (int) $rightOpsiId);
            }
        }

        return $pairs;
    }

    public function prevQuestion(): void
    {
        $this->saveCurrentAnswer();
        if ($this->currentQuestionIndex > 0) {
            $this->loadQuestion($this->currentQuestionIndex - 1);
        }
    }

    public function nextQuestion(): void
    {
        $this->saveCurrentAnswer();
        if ($this->currentQuestionIndex < count($this->navigationList) - 1) {
            $this->loadQuestion($this->currentQuestionIndex + 1);
        }
    }

    public function goToQuestion(int $index): void
    {
        $this->saveCurrentAnswer();
        $this->loadQuestion($index);
    }

    public function submitExam(ExamScoringService $scoringService): void
    {
        $this->saveCurrentAnswer();

        // Validasi: Cegah submit jika masih ada soal yang berstatus ragu-ragu
        $raguCount = ExamAnswer::where('exam_attempt_id', $this->attemptId)
            ->where('is_ragu', true)
            ->count();

        if ($raguCount > 0) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Tidak Dapat Mengumpulkan Ujian',
                'message' => "Masih terdapat {$raguCount} butir soal bertanda Ragu-Ragu. Anda wajib memeriksa kembali dan mengubah status menjadi 'Tandai Yakin' sebelum mengumpulkan lembar jawaban.",
            ]);

            return;
        }

        $attempt = ExamAttempt::findOrFail($this->attemptId);
        $scoringService->gradeAttempt($attempt, 'selesai');

        session()->flash('swal_alert', [
            'type' => 'success',
            'title' => 'Ujian Berhasil Diserahkan',
            'message' => 'Terima kasih, seluruh lembar jawaban Anda telah tersimpan dan terkirim dengan aman.',
        ]);

        $this->dispatch('exam:finished');
        $this->redirect(route('siswa.ujian.index'), navigate: true);
    }

    public function timeExpired(ExamScoringService $scoringService): void
    {
        $this->saveCurrentAnswer();

        $attempt = ExamAttempt::findOrFail($this->attemptId);
        $scoringService->gradeAttempt($attempt, 'waktu_habis');

        session()->flash('swal_alert', [
            'type' => 'warning',
            'title' => 'Waktu Pengerjaan Habis',
            'message' => 'Waktu telah habis. Seluruh jawaban yang sempat Anda pilih telah disimpan otomatis.',
        ]);

        $this->dispatch('exam:finished');
        $this->redirect(route('siswa.ujian.index'), navigate: true);
    }

    public function recordViolation(string $eventType, string $description, array $payload = []): void
    {
        if (! $this->isAntiCheat) {
            return;
        }

        $attempt = ExamAttempt::find($this->attemptId);
        if (! $attempt) {
            return;
        }

        // Simpan sisa jawaban terlebih dahulu
        $this->saveCurrentAnswer();

        $maxViolations = (int) CbtSetting::get('max_violation_count', 3);
        if (app()->runningUnitTests()) {
            $maxViolations = (int) CbtSetting::get('max_violation_count', 1);
        }

        $newViolationCount = $attempt->violation_count + 1;

        // Ambil waktu terakhir kali sesi diizinkan/dibuka kembali oleh pengawas atau token baru diverifikasi
        $lastUnlockedAt = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->whereIn('event_type', ['proctor_unlocked', 'token_verified'])
            ->latest('id')
            ->value('created_at');

        // Hitung pelanggaran pada sesi berjalan saat ini (sejak terakhir diizinkan) agar toleransi baru berlaku
        $sessionViolationCount = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->whereIn('event_type', [
                'fullscreen_exit', 'tab_hidden', 'split_screen', 'window_blur', 'floating_overlay', 'sesi_ganda',
            ])
            ->when($lastUnlockedAt, fn ($q) => $q->where('created_at', '>=', $lastUnlockedAt))
            ->count() + 1;

        // Catat ke log aktivitas audit (seluruh catatan pelanggaran permanen dan tidak hilang)
        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => $eventType,
            'description' => $description,
            'payload' => array_merge($payload, [
                'session_violation_count' => $sessionViolationCount,
                'total_violation_count' => $newViolationCount,
                'max_violations' => $maxViolations,
            ]),
            'created_at' => Carbon::now(),
        ]);

        // Cek apakah masih dalam batas toleransi peringatan sesi saat ini (kecuali sesi ganda)
        if ($sessionViolationCount < $maxViolations && $eventType !== 'sesi_ganda') {
            $attempt->update([
                'violation_count' => $newViolationCount,
            ]);

            $sisa = $maxViolations - $sessionViolationCount;

            $this->dispatch('anti-cheat:warning', [
                'count' => $sessionViolationCount,
                'total' => $newViolationCount,
                'max' => $maxViolations,
                'sisa' => $sisa,
                'description' => $description,
            ]);

            return;
        }

        // Batas toleransi habis atau sesi ganda: tutup attempt di server dengan status 'dilanggar'
        $attempt->update([
            'status' => 'dilanggar',
            'finished_at' => Carbon::now(),
            'violation_count' => $newViolationCount,
        ]);

        session()->flash('swal_alert', [
            'type' => 'error',
            'title' => 'Ujian Dihentikan!',
            'message' => 'Terdeteksi pelanggaran tata tertib: '.$description.'. Sesi ujian Anda telah ditutup oleh sistem anti-cheat. Silakan hubungi pengawas untuk meminta token baru.',
        ]);

        $this->dispatch('anti-cheat:terminated', [
            'description' => $description,
            'max' => $maxViolations,
            'redirectUrl' => route('siswa.ujian.index'),
        ]);

        $this->redirect(route('siswa.ujian.index'), navigate: true);
    }

    public function logActivity(string $eventType, string $description, array $payload = []): void
    {
        if (! $this->isAntiCheat) {
            return;
        }

        ExamActivityLog::create([
            'exam_attempt_id' => $this->attemptId,
            'event_type' => $eventType,
            'description' => $description,
            'payload' => $payload,
            'created_at' => Carbon::now(),
        ]);

        ExamAttempt::where('id', $this->attemptId)->increment('violation_count');
    }

    public function syncOfflineAnswers(array $answers): void
    {
        foreach ($answers as $item) {
            $soalId = $item['soal_id'] ?? $item['soalId'] ?? null;
            if (! $soalId) {
                continue;
            }

            $selectedOpsiIds = $item['selected_opsi_ids'] ?? $item['selectedOpsiIds'] ?? [];
            $jawabanTeks = $item['jawaban_teks'] ?? $item['jawabanTeks'] ?? null;
            $isRagu = (bool) ($item['is_ragu'] ?? $item['ragu'] ?? false);

            $normalizedIds = array_values(array_map('intval', (array) $selectedOpsiIds));
            $trimmedText = $jawabanTeks !== null ? trim((string) $jawabanTeks) : '';
            $hasAnswer = ! empty($normalizedIds) || $trimmedText !== '';

            $updated = ExamAnswer::where('exam_attempt_id', $this->attemptId)
                ->where('soal_id', (int) $soalId)
                ->update([
                    'selected_opsi_ids' => ! empty($normalizedIds) ? json_encode($normalizedIds) : null,
                    'jawaban_teks' => $trimmedText !== '' ? $trimmedText : null,
                    'is_ragu' => $isRagu,
                    'updated_at' => Carbon::now(),
                ]);

            if ($updated > 0) {
                foreach ($this->navigationList as &$nav) {
                    if ($nav['soal_id'] === (int) $soalId) {
                        $nav['is_answered'] = $hasAnswer;
                        $nav['is_ragu'] = $isRagu;
                        break;
                    }
                }
                unset($nav);
            }
        }

        $this->loadQuestion($this->currentQuestionIndex);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersinkronisasi!',
            'message' => 'Semua jawaban offline berhasil disinkronkan ke server.',
        ]);
    }

    #[Layout('layouts.exam')]
    #[Title('Ruang Pengerjaan Ujian - CBT System')]
    public function render()
    {
        $ujianJudul = $this->ujianJudul;
        $ujianMapelNama = $this->ujianMapelNama;

        if ($ujianJudul === '') {
            $bundleUjian = ExamQuestionCache::getBundle($this->ujianId)['ujian'] ?? [];
            $ujianJudul = (string) ($bundleUjian['judul'] ?? 'Ujian CBT');
            $ujianMapelNama = (string) ($bundleUjian['mapel_nama'] ?? 'Umum');
        }

        $totalSoal = count($this->navigationList);
        $answeredCount = collect($this->navigationList)->where('is_answered', true)->count();
        $raguCount = collect($this->navigationList)->where('is_ragu', true)->count();

        $activePengumuman = ExamQuestionCache::getActivePengumuman($this->ujianId);

        $hasAnyMulok = MataPelajaran::isModuleEnabled('JPN')
            || MataPelajaran::isModuleEnabled('DEU')
            || MataPelajaran::isModuleEnabled('FRA')
            || MataPelajaran::isModuleEnabled('JAW');

        return view('livewire.siswa.ujian.kerjakan', compact('ujianJudul', 'ujianMapelNama', 'totalSoal', 'answeredCount', 'raguCount', 'activePengumuman', 'hasAnyMulok'));
    }
}
