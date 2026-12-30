<?php

namespace App\Livewire\Admin\Akademik;

use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamRekapSyncService;
use App\Services\GradebookPackageSyncService;
use App\Services\PemilosBackupService;
use App\Services\SoalPackageSyncService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class SinkronNilai extends Component
{
    use WithFileUploads;

    public string $activeTab = 'buku_nilai'; // 'buku_nilai' | 'rekap'

    // Filter Export Paket Buku Nilai
    public string $exportSemester = '';

    public string $exportTahunPelajaran = '';

    public ?int $exportKelasId = null;

    public ?int $exportMapelId = null;

    // State Import Paket JSON
    /** @var TemporaryUploadedFile|null */
    public $packageFile = null;

    public bool $includeSasTes = true;

    public bool $includeSasNonTes = false;

    public bool $includeSumatif = false;

    public string $conflictMode = 'fill_empty'; // 'fill_empty' | 'overwrite'

    public string $reason = '';

    /** @var array<string, mixed>|null */
    public ?array $preview = null;

    // Filter & State Rekap Ujian CBT
    public ?int $rekapExportUjianId = null;

    public ?int $rekapExportMapelId = null;

    public ?int $rekapExportKelasId = null;

    /** @var TemporaryUploadedFile|null */
    public $rekapFile = null;

    public string $rekapConflictMode = 'skip_existing'; // 'skip_existing' | 'overwrite'

    /** @var array<string, mixed>|null */
    public ?array $rekapPreview = null;

    // API Sync Antar Server (Read-Only + Token)
    public bool $showApiPanel = false;

    public string $localApiToken = '';

    public string $localAllowedIps = '';

    public string $remoteUrl = '';

    public string $remoteToken = '';

    public bool $hasRemoteGradebookPayload = false;

    public bool $hasRemoteRekapPayload = false;

    // Tab Bank Soal (.zip)
    public ?int $soalExportMapelId = null;

    /** @var TemporaryUploadedFile|null */
    public $soalZipFile = null;

    public bool $soalSkipDuplicates = true;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Halaman ini khusus Super Admin.');

        if (request()->query('tab') === 'rekap') {
            $this->activeTab = 'rekap';
        }

        $defaultYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $rawSemester = strtolower((string) CbtSetting::get('semester', 'Ganjil'));

        $this->exportTahunPelajaran = $defaultYear !== '' ? $defaultYear : '2026/2027';
        $this->exportSemester = str_contains($rawSemester, 'genap') || $rawSemester === '2'
            ? '2(Genap)'
            : '1(Ganjil)';

        $this->localApiToken = (string) CbtSetting::get('sync_api_token', '');
        $this->localAllowedIps = (string) CbtSetting::get('sync_allowed_ips', '');
        $this->remoteUrl = (string) CbtSetting::get('sync_remote_url', '');
        $this->remoteToken = (string) CbtSetting::get('sync_remote_token', '');
    }

    public function generateLocalApiToken(): void
    {
        $this->localApiToken = Str::random(48);
        CbtSetting::set('sync_api_token', $this->localApiToken);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token API Dibuat',
            'message' => 'Token API sinkronisasi baru berhasil dibuat dan disimpan. Berikan token ini ke Admin server tujuan.',
        ]);
    }

    public function saveLocalApiToken(): void
    {
        CbtSetting::set('sync_api_token', trim($this->localApiToken));
        CbtSetting::set('sync_allowed_ips', trim($this->localAllowedIps));

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengaturan API Disimpan',
            'message' => trim($this->localApiToken) !== ''
                ? 'API Sinkronisasi JWT HS256 aktif di server ini.'
                : 'API Sinkronisasi dinonaktifkan di server ini.',
        ]);
    }

    public function disableLocalApiToken(): void
    {
        $this->localApiToken = '';
        CbtSetting::set('sync_api_token', '');

        $this->dispatch('swal:alert', [
            'type' => 'info',
            'title' => 'API Dinonaktifkan',
            'message' => 'Endpoint /api/v1/sync/* di server ini sekarang terkunci (HTTP 403).',
        ]);
    }

    public function saveRemoteConnection(): void
    {
        $cleanUrl = rtrim(trim($this->remoteUrl), '/');
        $this->remoteUrl = $cleanUrl;
        CbtSetting::set('sync_remote_url', $cleanUrl);
        CbtSetting::set('sync_remote_token', trim($this->remoteToken));

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Koneksi Disimpan',
            'message' => 'URL & Token Server Asal berhasil disimpan.',
        ]);
    }

    public function testRemoteConnection(): void
    {
        $cleanUrl = rtrim(trim($this->remoteUrl), '/');
        $token = trim($this->remoteToken);

        if ($cleanUrl === '' || $token === '') {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Data Belum Lengkap',
                'message' => 'Isi URL Server Asal dan Token API terlebih dahulu.',
            ]);

            return;
        }

        try {
            $jwt = $this->requestRemoteJwt($cleanUrl, $token);
            if ($jwt === null) {
                return;
            }

            $response = Http::timeout(15)
                ->withToken($jwt)
                ->acceptJson()
                ->get($this->resolveRemoteEndpointUrl($cleanUrl, '/sync/ping'));

            if (! $response->successful()) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Koneksi Gagal (HTTP '.$response->status().')',
                    'message' => (string) ($response->json('message') ?? 'Periksa kembali URL dan API Key / Secret.'),
                ]);

                return;
            }

            $data = $response->json();
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Terhubung ke '.($data['school_name'] ?? 'Server Asal'),
                'message' => 'Tersedia '.($data['counts']['ujians'] ?? 0).' ujian selesai, '.($data['counts']['gradebooks'] ?? 0).' buku nilai, dan '.($data['counts']['pemilos'] ?? 0).' event Pemilos.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Tidak Dapat Terhubung',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function fetchRemotePemilos(PemilosBackupService $backupService): void
    {
        $payload = $this->fetchFromRemoteEndpoint('/sync/pemilos');
        if ($payload === null) {
            return;
        }

        $events = (array) ($payload['events'] ?? []);
        if (empty($events)) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Belum Ada Event Pemilos',
                'message' => 'Tidak ditemukan event Pemilos di server asal.',
            ]);

            return;
        }

        /** @var User|null $actor */
        $actor = Auth::user();
        $importedCount = 0;
        $totalVotes = 0;

        foreach ($events as $eventPkg) {
            if (! is_array($eventPkg)) {
                continue;
            }
            $res = $backupService->importPackage($eventPkg, $actor);
            $importedCount++;
            $totalVotes += (int) $res['votes_imported'];
        }

        AuditLog::record(
            'pemilos.api_synced',
            "Menarik {$importedCount} event Pemilos ({$totalVotes} suara anonim) via API JWT dari {$this->remoteUrl}",
            'pemilos_events',
            null
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pemilos Berhasil Ditarik',
            'message' => "{$importedCount} event Pemilos ({$totalVotes} suara anonim LUBERJURDIL) berhasil diimpor sebagai arsip baru.",
        ]);
    }

    public function fetchRemoteRekap(ExamRekapSyncService $syncService): void
    {
        $payload = $this->fetchFromRemoteEndpoint('/sync/rekap');
        if ($payload === null) {
            return;
        }

        $this->rekapFile = null;
        Cache::put($this->remoteCacheKey('rekap'), $payload, now()->addMinutes(30));
        $this->hasRemoteRekapPayload = true;
        $this->activeTab = 'rekap';
        $this->rekapPreview = $syncService->previewPackage($payload, $this->rekapConflictMode);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Data Rekap Ujian Ditarik',
            'message' => 'Preview siap. Periksa ringkasan lalu klik "Terapkan Impor Rekap".',
        ]);
    }

    public function fetchRemoteGradebooks(GradebookPackageSyncService $syncService): void
    {
        $payload = $this->fetchFromRemoteEndpoint('/sync/gradebooks');
        if ($payload === null) {
            return;
        }

        $this->packageFile = null;
        Cache::put($this->remoteCacheKey('gradebooks'), $payload, now()->addMinutes(30));
        $this->hasRemoteGradebookPayload = true;
        $this->activeTab = 'buku_nilai';
        $this->preview = $syncService->previewPackage(
            $payload,
            [
                'sas_tes' => $this->includeSasTes,
                'sas_nontes' => $this->includeSasNonTes,
                'sumatif' => $this->includeSumatif,
            ],
            $this->conflictMode
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Data Buku Nilai Ditarik',
            'message' => 'Preview siap. Periksa kolom yang dicentang lalu klik "Terapkan Sinkron Paket".',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function fetchFromRemoteEndpoint(string $path): ?array
    {
        $cleanUrl = rtrim(trim($this->remoteUrl), '/');
        $token = trim($this->remoteToken);

        if ($cleanUrl === '' || $token === '') {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Data Belum Lengkap',
                'message' => 'Isi URL Server Asal dan Token API terlebih dahulu.',
            ]);

            return null;
        }

        try {
            $jwt = $this->requestRemoteJwt($cleanUrl, $token);
            if ($jwt === null) {
                return null;
            }

            $response = Http::timeout(45)
                ->withToken($jwt)
                ->acceptJson()
                ->get($this->resolveRemoteEndpointUrl($cleanUrl, $path));

            if (! $response->successful()) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Gagal Menarik Data (HTTP '.$response->status().')',
                    'message' => (string) ($response->json('message') ?? 'Periksa kembali URL dan Token API.'),
                ]);

                return null;
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Response Tidak Valid',
                    'message' => 'Server asal tidak mengembalikan format JSON yang sah.',
                ]);

                return null;
            }

            return $payload;
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Menghubungi Server Asal',
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function requestRemoteJwt(string $baseUrl, string $apiKey): ?string
    {
        $tokenResponse = Http::timeout(15)
            ->withHeaders(['X-Sync-Key' => $apiKey])
            ->acceptJson()
            ->post($this->resolveRemoteEndpointUrl($baseUrl, '/sync/token'));

        if (! $tokenResponse->successful()) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Meminta JWT (HTTP '.$tokenResponse->status().')',
                'message' => (string) ($tokenResponse->json('message') ?? 'Periksa kembali URL, API Key / Secret, dan IP Allowlist.'),
            ]);

            return null;
        }

        $jwt = trim((string) $tokenResponse->json('access_token', ''));
        if ($jwt === '') {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'JWT Kosong',
                'message' => 'Server asal tidak mengembalikan access_token JWT.',
            ]);

            return null;
        }

        return $jwt;
    }

    protected function resolveRemoteEndpointUrl(string $baseUrl, string $path): string
    {
        $trimmed = rtrim($baseUrl, '/');
        if (str_ends_with($trimmed, '/api/v1')) {
            return $trimmed.$path;
        }

        return $trimmed.'/api/v1'.$path;
    }

    protected function remoteCacheKey(string $type): string
    {
        return "sync_remote_{$type}_".Auth::id();
    }

    public function updatedPackageFile(): void
    {
        $this->hasRemoteGradebookPayload = false;
        Cache::forget($this->remoteCacheKey('gradebooks'));
        $this->preview = null;
        $this->generatePreview(app(GradebookPackageSyncService::class));
    }

    public function updatedIncludeSasTes(): void
    {
        if ($this->packageFile || $this->hasRemoteGradebookPayload) {
            $this->generatePreview(app(GradebookPackageSyncService::class));
        }
    }

    public function updatedIncludeSasNonTes(): void
    {
        if ($this->packageFile || $this->hasRemoteGradebookPayload) {
            $this->generatePreview(app(GradebookPackageSyncService::class));
        }
    }

    public function updatedIncludeSumatif(): void
    {
        if ($this->packageFile || $this->hasRemoteGradebookPayload) {
            $this->generatePreview(app(GradebookPackageSyncService::class));
        }
    }

    public function updatedConflictMode(): void
    {
        if ($this->packageFile || $this->hasRemoteGradebookPayload) {
            $this->generatePreview(app(GradebookPackageSyncService::class));
        }
    }

    public function generatePreview(GradebookPackageSyncService $syncService): void
    {
        $payload = null;
        if ($this->packageFile) {
            $this->validate([
                'packageFile' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
            ], [
                'packageFile.mimes' => 'File paket harus berformat .json.',
                'packageFile.max' => 'Ukuran file paket maksimal 20 MB.',
            ]);

            $raw = (string) file_get_contents($this->packageFile->getRealPath());
            $payload = json_decode($raw, true);
        } elseif ($this->hasRemoteGradebookPayload) {
            $payload = Cache::get($this->remoteCacheKey('gradebooks'));
        } else {
            return;
        }

        if (! is_array($payload)) {
            $this->preview = null;
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'File JSON Tidak Valid',
                'message' => 'Isi file tidak dapat dibaca sebagai JSON yang sah.',
            ]);

            return;
        }

        $this->preview = $syncService->previewPackage(
            $payload,
            [
                'sas_tes' => $this->includeSasTes,
                'sas_nontes' => $this->includeSasNonTes,
                'sumatif' => $this->includeSumatif,
            ],
            $this->conflictMode
        );
    }

    public function applyPackage(GradebookPackageSyncService $syncService): void
    {
        if (! $this->packageFile && ! $this->hasRemoteGradebookPayload) {
            return;
        }

        if (! $this->includeSasTes && ! $this->includeSasNonTes && ! $this->includeSumatif) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Belum Ada Kolom Dipilih',
                'message' => 'Centang minimal satu kelompok kolom nilai untuk disinkronkan.',
            ]);

            return;
        }

        if ($this->packageFile) {
            $this->validate([
                'packageFile' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
            ]);

            $raw = (string) file_get_contents($this->packageFile->getRealPath());
            $payload = json_decode($raw, true);
        } else {
            $payload = Cache::get($this->remoteCacheKey('gradebooks'));
        }

        if (! is_array($payload)) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Data Tidak Valid',
                'message' => 'Isi paket rusak atau sesi cache telah berakhir. Silakan tarik/upload ulang.',
            ]);

            return;
        }

        /** @var User|null $actor */
        $actor = Auth::user();
        $groups = [
            'sas_tes' => $this->includeSasTes,
            'sas_nontes' => $this->includeSasNonTes,
            'sumatif' => $this->includeSumatif,
        ];

        try {
            $result = $syncService->applyPackage($payload, $groups, $this->conflictMode, $actor, trim($this->reason));
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Sinkronisasi Gagal',
                'message' => $e->getMessage(),
            ]);

            return;
        }

        AuditLog::record(
            'nilai.package_synced',
            "Sinkron paket nilai JSON: {$result['updated_gradebooks']} buku nilai, {$result['updated_students']} siswa ({$result['updated_fields']} sel) diperbarui.",
            'gradebooks',
            null,
            array_merge($result, [
                'source_school' => $payload['source_school'] ?? '-',
                'groups' => $groups,
                'conflict_mode' => $this->conflictMode,
                'reason' => trim($this->reason) !== '' ? trim($this->reason) : null,
            ])
        );

        $this->packageFile = null;
        $this->hasRemoteGradebookPayload = false;
        Cache::forget($this->remoteCacheKey('gradebooks'));
        $this->preview = null;
        $this->reason = '';
        $this->resetValidation('packageFile');

        $this->dispatch('swal:alert', [
            'type' => $result['updated_students'] > 0 ? 'success' : 'info',
            'title' => $result['updated_students'] > 0 ? 'Sinkron Paket Nilai Berhasil' : 'Tidak Ada Nilai Baru',
            'message' => "{$result['updated_gradebooks']} buku nilai & {$result['updated_students']} siswa ({$result['updated_fields']} sel) diperbarui. Terkunci dilewati: {$result['skipped_locked']}, tidak cocok: {$result['unmatched_gradebooks']} mapel / {$result['unmatched_students']} siswa.",
        ]);
    }

    public function updatedRekapFile(): void
    {
        $this->hasRemoteRekapPayload = false;
        Cache::forget($this->remoteCacheKey('rekap'));
        $this->rekapPreview = null;
        $this->generateRekapPreview(app(ExamRekapSyncService::class));
    }

    public function updatedRekapConflictMode(): void
    {
        if ($this->rekapFile || $this->hasRemoteRekapPayload) {
            $this->generateRekapPreview(app(ExamRekapSyncService::class));
        }
    }

    public function generateRekapPreview(ExamRekapSyncService $syncService): void
    {
        $payload = null;
        if ($this->rekapFile) {
            $this->validate([
                'rekapFile' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
            ], [
                'rekapFile.mimes' => 'File paket rekap harus berformat .json.',
                'rekapFile.max' => 'Ukuran file paket rekap maksimal 20 MB.',
            ]);

            $raw = (string) file_get_contents($this->rekapFile->getRealPath());
            $payload = json_decode($raw, true);
        } elseif ($this->hasRemoteRekapPayload) {
            $payload = Cache::get($this->remoteCacheKey('rekap'));
        } else {
            return;
        }

        if (! is_array($payload)) {
            $this->rekapPreview = null;
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'File JSON Tidak Valid',
                'message' => 'Isi file tidak dapat dibaca sebagai JSON yang sah.',
            ]);

            return;
        }

        $this->rekapPreview = $syncService->previewPackage($payload, $this->rekapConflictMode);
    }

    public function applyRekapPackage(ExamRekapSyncService $syncService): void
    {
        if (! $this->rekapFile && ! $this->hasRemoteRekapPayload) {
            return;
        }

        if ($this->rekapFile) {
            $this->validate([
                'rekapFile' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
            ]);

            $raw = (string) file_get_contents($this->rekapFile->getRealPath());
            $payload = json_decode($raw, true);
        } else {
            $payload = Cache::get($this->remoteCacheKey('rekap'));
        }

        if (! is_array($payload)) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Data Tidak Valid',
                'message' => 'Isi paket rekap rusak atau sesi cache telah berakhir. Silakan tarik/upload ulang.',
            ]);

            return;
        }

        /** @var User|null $actor */
        $actor = Auth::user();

        try {
            $result = $syncService->applyPackage($payload, $this->rekapConflictMode, $actor);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Impor Rekap Gagal',
                'message' => $e->getMessage(),
            ]);

            return;
        }

        AuditLog::record(
            'exam.rekap_package_synced',
            "Sinkron paket rekap ujian: {$result['created_ujians']} ujian baru, {$result['imported_attempts']} nilai masuk, {$result['updated_attempts']} diperbarui.",
            'ujian',
            null,
            array_merge($result, [
                'source_school' => $payload['source_school'] ?? '-',
                'conflict_mode' => $this->rekapConflictMode,
            ])
        );

        $this->rekapFile = null;
        $this->hasRemoteRekapPayload = false;
        Cache::forget($this->remoteCacheKey('rekap'));
        $this->rekapPreview = null;
        $this->resetValidation('rekapFile');

        $this->dispatch('swal:alert', [
            'type' => ($result['imported_attempts'] + $result['updated_attempts']) > 0 ? 'success' : 'info',
            'title' => ($result['imported_attempts'] + $result['updated_attempts']) > 0 ? 'Impor Rekap Ujian Berhasil' : 'Tidak Ada Nilai Baru',
            'message' => "{$result['created_ujians']} ujian baru, {$result['imported_attempts']} nilai masuk, {$result['updated_attempts']} diperbarui. Dilewati: {$result['skipped_attempts']}, tidak cocok: {$result['unmatched_ujians']} ujian / {$result['unmatched_attempts']} siswa.",
        ]);
    }

    public function exportSoalZip(SoalPackageSyncService $service)
    {
        try {
            $zipPath = $service->exportZip($this->soalExportMapelId);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Ekspor Bank Soal',
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        $fileName = 'paket-bank-soal-cbtv3-'.date('Ymd-His').'.zip';

        return response()->download($zipPath, $fileName)->deleteFileAfterSend(true);
    }

    public function importSoalZip(SoalPackageSyncService $service): void
    {
        $this->validate([
            'soalZipFile' => ['required', 'file', 'mimes:zip', 'max:51200'],
        ], [
            'soalZipFile.required' => 'Pilih file paket Bank Soal (.zip) terlebih dahulu.',
            'soalZipFile.mimes' => 'Format file harus .zip.',
            'soalZipFile.max' => 'Ukuran file maksimal 50 MB.',
        ]);

        /** @var User|null $actor */
        $actor = Auth::user();

        try {
            $result = $service->importZip($this->soalZipFile->getRealPath(), $actor, $this->soalSkipDuplicates);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Impor Bank Soal Gagal',
                'message' => $e->getMessage(),
            ]);

            return;
        }

        AuditLog::record(
            'soal.package_imported',
            "Mengimpor paket ZIP Bank Soal: {$result['imported']} soal baru, {$result['media_restored']} media, {$result['skipped_duplicate']} duplikat dilewati.",
            'soal',
            null,
            $result
        );

        $this->soalZipFile = null;
        $this->resetValidation('soalZipFile');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Impor Bank Soal Selesai',
            'message' => "{$result['imported']} soal baru diimpor ({$result['media_restored']} file media dipulihkan). Duplikat dilewati: {$result['skipped_duplicate']}, mapel tak cocok: {$result['unmatched_mapel']}.",
        ]);
    }

    public function render()
    {
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);
        $mapels = MataPelajaran::where('is_active', true)->orderBy('nama')->get(['id', 'nama']);
        $ujians = Ujian::with('mataPelajaran:id,nama')->latest('id')->get(['id', 'judul', 'mata_pelajaran_id']);
        $soalExportCount = Soal::query()
            ->when($this->soalExportMapelId !== null, fn ($q) => $q->where('mata_pelajaran_id', $this->soalExportMapelId))
            ->count();
        $tahunOptions = CbtSetting::academicYearOptions(array_merge(
            Gradebook::query()->distinct()->pluck('tahun_pelajaran')->all(),
            [$this->exportTahunPelajaran]
        ));

        $exportCount = Gradebook::query()
            ->when($this->exportSemester !== '', fn ($q) => $q->where('semester', $this->exportSemester))
            ->when($this->exportTahunPelajaran !== '', fn ($q) => $q->where('tahun_pelajaran', $this->exportTahunPelajaran))
            ->when($this->exportKelasId !== null, fn ($q) => $q->where('kelas_id', $this->exportKelasId))
            ->when($this->exportMapelId !== null, fn ($q) => $q->where('mata_pelajaran_id', $this->exportMapelId))
            ->count();

        $rekapExportCount = Ujian::query()
            ->when($this->rekapExportUjianId !== null, fn ($q) => $q->where('id', $this->rekapExportUjianId))
            ->when($this->rekapExportMapelId !== null, fn ($q) => $q->where('mata_pelajaran_id', $this->rekapExportMapelId))
            ->when($this->rekapExportKelasId !== null, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $this->rekapExportKelasId)))
            ->whereHas('attempts', fn ($a) => $a->whereIn('status', ['selesai', 'waktu_habis']))
            ->count();

        /** @var mixed $view */
        $view = view('livewire.admin.akademik.sinkron-nilai', [
            'kelasList' => $kelasList,
            'mapels' => $mapels,
            'ujians' => $ujians,
            'tahunOptions' => $tahunOptions,
            'exportCount' => $exportCount,
            'rekapExportCount' => $rekapExportCount,
            'soalExportCount' => $soalExportCount,
        ]);

        return $view->layout('layouts.admin', [
            'title' => 'Sinkron Paket Nilai Antar Server - CBT Admin',
        ]);
    }
}
