<?php

namespace App\Livewire\Evoting\Panitia;

use App\Exports\SimpleArrayExport;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\PemilosBackupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('layouts.evoting-panitia')]
#[Title('Panel Panitia E-Voting OSIS (Pemilos)')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $activeTab = 'events'; // events | kandidat | dpt

    public ?int $selectedEventId = null;

    // Form Modal Event
    public bool $isEventModalOpen = false;

    public ?int $editingEventId = null;

    public string $event_judul = '';

    public string $event_tahun_pelajaran = '2026/2027';

    public string $event_deskripsi = '';

    public ?string $event_waktu_mulai = null;

    public ?string $event_waktu_selesai = null;

    public string $event_status = 'draft';

    public string $event_target_pemilih = 'siswa';

    public string $event_login_mode = 'token';

    public bool $event_tampilkan_hasil_live = false;

    public bool $event_allow_abstain = false;

    // Form Modal Kandidat
    public bool $isKandidatModalOpen = false;

    public ?int $editingKandidatId = null;

    public int $kandidat_no_urut = 1;

    public string $kandidat_nama_ketua = '';

    public string $kandidat_kelas_ketua = '';

    public string $kandidat_nama_wakil = '';

    public string $kandidat_kelas_wakil = '';

    public string $kandidat_tagline = '';

    public string $kandidat_visi = '';

    public string $kandidat_misi = '';

    /** @var TemporaryUploadedFile|null */
    public $kandidat_foto = null;

    public ?string $kandidat_current_foto = null;

    // Modal Import Backup JSON Pemilos
    public bool $isImportBackupModalOpen = false;

    /** @var TemporaryUploadedFile|null */
    public $backupJsonFile = null;

    // Filter DPT
    public string $dptSearch = '';

    public string $dptKelasId = '';

    public string $dptVoteStatus = '';

    // Filter Log Aktivitas
    public string $auditSearch = '';

    public string $auditAction = '';

    // Gambar Halaman Bilik Suara (/evoting)
    /** @var TemporaryUploadedFile|null */
    public $bilik_image = null;

    public ?string $current_bilik_image = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManagePemilos(), 403, 'Anda tidak memiliki akses ke Panel Panitia E-Voting OSIS.');

        $this->event_tahun_pelajaran = (string) CbtSetting::get('academic_year', '2026/2027');
        $this->current_bilik_image = CbtSetting::get('evoting_bilik_image') ?: null;

        $routeName = request()->route()?->getName();
        $this->activeTab = match ($routeName) {
            'evoting.panitia.paslon' => 'kandidat',
            'evoting.panitia.dpt' => 'dpt',
            'evoting.panitia.hasil' => 'hasil',
            'evoting.panitia.tampilan' => 'tampilan',
            'evoting.panitia.audit-logs' => 'audit',
            default => 'events',
        };

        $eventFromQuery = (int) request()->query('event', 0);
        if ($eventFromQuery > 0 && PemilosEvent::whereKey($eventFromQuery)->exists()) {
            $this->selectedEventId = $eventFromQuery;
        } else {
            $this->selectedEventId = PemilosEvent::latest('id')->value('id');
        }
    }

    public function updatedDptSearch(): void
    {
        $this->resetPage('dptPage');
    }

    public function updatedDptKelasId(): void
    {
        $this->resetPage('dptPage');
    }

    public function updatedDptVoteStatus(): void
    {
        $this->resetPage('dptPage');
    }

    public function updatedAuditSearch(): void
    {
        $this->resetPage('auditPage');
    }

    public function updatedAuditAction(): void
    {
        $this->resetPage('auditPage');
    }

    public function selectEvent(int $eventId, string $tab = 'kandidat'): void
    {
        $this->selectedEventId = $eventId;
        $this->activeTab = $tab;
        $this->resetPage('dptPage');
    }

    // ==================== CRUD EVENT ====================

    public function openCreateEvent(): void
    {
        $this->resetValidation();
        $this->editingEventId = null;
        $this->event_judul = '';
        $this->event_tahun_pelajaran = (string) CbtSetting::get('academic_year', '2026/2027');
        $this->event_deskripsi = '';
        $this->event_waktu_mulai = now()->format('Y-m-d\TH:i');
        $this->event_waktu_selesai = now()->addDays(1)->format('Y-m-d\TH:i');
        $this->event_status = 'draft';
        $this->event_target_pemilih = 'siswa';
        $this->event_login_mode = 'token';
        $this->event_tampilkan_hasil_live = false;
        $this->event_allow_abstain = false;
        $this->isEventModalOpen = true;
    }

    public function editEvent(int $eventId): void
    {
        $event = PemilosEvent::findOrFail($eventId);
        $this->resetValidation();
        $this->editingEventId = $event->id;
        $this->event_judul = $event->judul;
        $this->event_tahun_pelajaran = $event->tahun_pelajaran;
        $this->event_deskripsi = (string) ($event->deskripsi ?? '');
        $this->event_waktu_mulai = $event->waktu_mulai?->format('Y-m-d\TH:i');
        $this->event_waktu_selesai = $event->waktu_selesai?->format('Y-m-d\TH:i');
        $this->event_status = $event->status;
        $this->event_target_pemilih = $event->target_pemilih;
        $this->event_login_mode = $event->login_mode;
        $this->event_tampilkan_hasil_live = (bool) $event->tampilkan_hasil_live;
        $this->event_allow_abstain = (bool) $event->allow_abstain;
        $this->isEventModalOpen = true;
    }

    public function saveEvent(): void
    {
        $validated = $this->validate([
            'event_judul' => ['required', 'string', 'max:180'],
            'event_tahun_pelajaran' => ['required', 'string', 'max:20'],
            'event_deskripsi' => ['nullable', 'string', 'max:1000'],
            'event_waktu_mulai' => ['nullable', 'date'],
            'event_waktu_selesai' => ['nullable', 'date', 'after_or_equal:event_waktu_mulai'],
            'event_status' => ['required', Rule::in(array_keys(PemilosEvent::STATUS_OPTIONS))],
            'event_target_pemilih' => ['required', Rule::in(array_keys(PemilosEvent::TARGET_OPTIONS))],
            'event_login_mode' => ['required', Rule::in(array_keys(PemilosEvent::LOGIN_MODE_OPTIONS))],
            'event_tampilkan_hasil_live' => ['boolean'],
            'event_allow_abstain' => ['boolean'],
        ], [
            'event_judul.required' => 'Judul pemilihan wajib diisi.',
            'event_waktu_selesai.after_or_equal' => 'Waktu selesai harus sama atau setelah waktu mulai.',
        ]);

        $payload = [
            'judul' => trim($validated['event_judul']),
            'tahun_pelajaran' => trim($validated['event_tahun_pelajaran']),
            'deskripsi' => trim((string) ($validated['event_deskripsi'] ?? '')) ?: null,
            'waktu_mulai' => $validated['event_waktu_mulai'] ?: null,
            'waktu_selesai' => $validated['event_waktu_selesai'] ?: null,
            'status' => $validated['event_status'],
            'target_pemilih' => $validated['event_target_pemilih'],
            'login_mode' => $validated['event_login_mode'],
            'tampilkan_hasil_live' => (bool) $validated['event_tampilkan_hasil_live'],
            'allow_abstain' => (bool) $validated['event_allow_abstain'],
        ];

        if ($this->editingEventId) {
            $event = PemilosEvent::findOrFail($this->editingEventId);
            $event->update($payload);
            $msg = 'Event pemilihan berhasil diperbarui.';
            AuditLog::record('pemilos.event_updated', "Memperbarui event Pemilos: {$event->judul}", 'pemilos_event', $event->id);
        } else {
            $payload['created_by'] = Auth::id();
            $event = PemilosEvent::create($payload);
            $this->selectedEventId = $event->id;
            $msg = 'Event pemilihan baru berhasil dibuat.';
            AuditLog::record('pemilos.event_created', "Membuat event Pemilos: {$event->judul}", 'pemilos_event', $event->id);
        }

        $this->isEventModalOpen = false;
        $this->dispatch('swal:alert', ['type' => 'success', 'title' => 'Tersimpan', 'message' => $msg]);
    }

    public function setEventStatus(int $eventId, string $status): void
    {
        if (! array_key_exists($status, PemilosEvent::STATUS_OPTIONS)) {
            return;
        }

        $event = PemilosEvent::findOrFail($eventId);
        $event->update(['status' => $status]);
        AuditLog::record('pemilos.event_status', "Mengubah status event {$event->judul} menjadi {$status}", 'pemilos_event', $event->id);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Status Diperbarui',
            'message' => "Status \"{$event->judul}\" diubah menjadi ".PemilosEvent::STATUS_OPTIONS[$status].'.',
        ]);
    }

    public function cloneEvent(int $eventId): void
    {
        $source = PemilosEvent::findOrFail($eventId);

        $copy = PemilosEvent::create([
            'judul' => $source->judul.' (Salinan)',
            'tahun_pelajaran' => $source->tahun_pelajaran,
            'deskripsi' => $source->deskripsi,
            'waktu_mulai' => $source->waktu_mulai,
            'waktu_selesai' => $source->waktu_selesai,
            'status' => 'draft',
            'target_pemilih' => $source->target_pemilih,
            'login_mode' => $source->login_mode,
            'tampilkan_hasil_live' => $source->tampilkan_hasil_live,
            'allow_abstain' => $source->allow_abstain,
            'created_by' => Auth::id(),
        ]);

        $this->selectedEventId = $copy->id;

        AuditLog::record(
            'pemilos.event_cloned',
            "Menduplikat event Pemilos \"{$source->judul}\" menjadi \"{$copy->judul}\".",
            'pemilos_event',
            $copy->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Event Diduplikat',
            'message' => "Salinan \"{$copy->judul}\" dibuat sebagai Draft (paslon & suara kosong, siap diatur untuk jabatan/pemilihan lain).",
        ]);
    }

    public function createRunoffEvent(): void
    {
        if (! $this->selectedEventId) {
            return;
        }

        $source = PemilosEvent::findOrFail($this->selectedEventId);
        $kandidats = PemilosKandidat::where('event_id', $source->id)
            ->withCount('votes')
            ->orderBy('no_urut')
            ->get();

        $maxVotes = (int) ($kandidats->max('votes_count') ?? 0);
        $tied = $maxVotes > 0 ? $kandidats->where('votes_count', $maxVotes)->values() : collect();

        if ($tied->count() < 2) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Tidak Ada Suara Seri',
                'message' => 'Putaran kedua hanya dapat dibuat jika terdapat minimal 2 paslon dengan suara terbanyak yang sama.',
            ]);

            return;
        }

        $runoffEvent = DB::transaction(function () use ($source, $tied): PemilosEvent {
            // Tutup event putaran pertama agar tetap aman sebagai arsip
            $source->update(['status' => 'selesai']);

            $cleanTitle = preg_replace('/\s*\(Putaran Kedua\)\s*$/i', '', $source->judul) ?? $source->judul;
            $newEvent = PemilosEvent::create([
                'judul' => $cleanTitle.' (Putaran Kedua)',
                'tahun_pelajaran' => $source->tahun_pelajaran,
                'deskripsi' => 'Putaran kedua (run-off) otomatis dari '.$source->judul,
                'waktu_mulai' => now(),
                'waktu_selesai' => now()->addDay(),
                'status' => 'draft',
                'target_pemilih' => $source->target_pemilih,
                'login_mode' => $source->login_mode,
                'tampilkan_hasil_live' => $source->tampilkan_hasil_live,
                'allow_abstain' => $source->allow_abstain,
                'created_by' => Auth::id(),
            ]);

            foreach ($tied as $k) {
                $newFotoPath = null;
                if ($k->foto_path && Storage::disk('public')->exists($k->foto_path)) {
                    $ext = pathinfo($k->foto_path, PATHINFO_EXTENSION) ?: 'webp';
                    $target = 'pemilos/kandidat/runoff-'.$newEvent->id.'-'.$k->no_urut.'-'.uniqid().'.'.$ext;
                    Storage::disk('public')->copy($k->foto_path, $target);
                    $newFotoPath = $target;
                }

                PemilosKandidat::create([
                    'event_id' => $newEvent->id,
                    'no_urut' => $k->no_urut,
                    'nama_ketua' => $k->nama_ketua,
                    'kelas_ketua' => $k->kelas_ketua,
                    'nama_wakil' => $k->nama_wakil,
                    'kelas_wakil' => $k->kelas_wakil,
                    'foto_path' => $newFotoPath,
                    'tagline' => $k->tagline,
                    'visi' => $k->visi,
                    'misi' => $k->misi,
                ]);
            }

            return $newEvent;
        });

        $this->selectedEventId = $runoffEvent->id;
        $this->syncDptAndTokens();

        AuditLog::record(
            'pemilos.runoff_created',
            "Membuat event putaran kedua \"{$runoffEvent->judul}\" dari \"{$source->judul}\" ({$tied->count()} paslon seri) & otomatis menarik DPT + token baru.",
            'pemilos_event',
            $runoffEvent->id
        );

        $this->activeTab = 'dpt';

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Putaran Kedua Siap',
            'message' => "Putaran pertama ditutup & \"{$runoffEvent->judul}\" dibuat dengan {$tied->count()} paslon seri + DPT & token baru otomatis siap cetak!",
        ]);
    }

    public function exportBackupJson(PemilosBackupService $backupService)
    {
        if (! $this->selectedEventId) {
            return null;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);
        $package = $backupService->exportEvent($event);
        $fileName = 'backup-pemilos-'.Str::slug($event->judul).'-'.date('Ymd-His').'.json';

        AuditLog::record(
            'pemilos.backup_exported',
            "Mengekspor backup JSON event Pemilos: {$event->judul}",
            'pemilos_events',
            $event->id
        );

        return response()->streamDownload(function () use ($package): void {
            echo json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $fileName, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function openImportBackupModal(): void
    {
        $this->backupJsonFile = null;
        $this->resetValidation('backupJsonFile');
        $this->isImportBackupModalOpen = true;
    }

    public function closeImportBackupModal(): void
    {
        $this->isImportBackupModalOpen = false;
        $this->backupJsonFile = null;
        $this->resetValidation('backupJsonFile');
    }

    public function importBackupJson(PemilosBackupService $backupService): void
    {
        $this->validate([
            'backupJsonFile' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
        ], [
            'backupJsonFile.required' => 'Pilih file backup Pemilos (.json) terlebih dahulu.',
            'backupJsonFile.mimes' => 'Format file harus .json.',
            'backupJsonFile.max' => 'Ukuran file maksimal 20 MB.',
        ]);

        $raw = (string) file_get_contents($this->backupJsonFile->getRealPath());
        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'File JSON Tidak Valid',
                'message' => 'Isi file backup tidak dapat dibaca sebagai JSON yang sah.',
            ]);

            return;
        }

        /** @var User|null $actor */
        $actor = Auth::user();

        try {
            $result = $backupService->importPackage($payload, $actor);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Impor Backup Gagal',
                'message' => $e->getMessage(),
            ]);

            return;
        }

        AuditLog::record(
            'pemilos.backup_imported',
            "Mengimpor backup Pemilos: {$result['event_title']} ({$result['kandidat_count']} paslon, {$result['dpt_matched']} DPT, {$result['votes_imported']} suara anonim)",
            'pemilos_events',
            $result['event_id']
        );

        $this->selectedEventId = $result['event_id'];
        $this->closeImportBackupModal();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Backup Pemilos Diimpor',
            'message' => "Event \"{$result['event_title']}\" dibuat ({$result['kandidat_count']} paslon, {$result['dpt_matched']} DPT cocok, {$result['dpt_unmatched']} tidak cocok, {$result['votes_imported']} suara anonim).",
        ]);
    }

    public function exportHasilExcel(): ?BinaryFileResponse
    {
        if (! $this->selectedEventId) {
            return null;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);
        $totalVotes = PemilosVote::where('event_id', $event->id)->count();
        $abstainVotes = PemilosVote::where('event_id', $event->id)->whereNull('kandidat_id')->count();

        $rows = PemilosKandidat::where('event_id', $event->id)
            ->withCount('votes')
            ->orderBy('no_urut')
            ->get()
            ->map(function ($k) use ($totalVotes): array {
                /** @var PemilosKandidat $k */
                return [
                    $k->no_urut,
                    $k->displayName(),
                    $k->kelas_ketua ?: '-',
                    (int) $k->votes_count,
                    $totalVotes > 0 ? round(($k->votes_count / $totalVotes) * 100, 2).'%' : '0%',
                ];
            })
            ->all();

        if ($event->allow_abstain || $abstainVotes > 0) {
            $rows[] = [
                '-',
                'Kotak Kosong / Abstain',
                '-',
                $abstainVotes,
                $totalVotes > 0 ? round(($abstainVotes / $totalVotes) * 100, 2).'%' : '0%',
            ];
        }

        $headings = ['No. Urut', 'Nama Pasangan Calon', 'Kelas Ketua', 'Jumlah Suara', 'Persentase'];
        $filename = "pemilos-hasil-event-{$event->id}-".now()->format('Ymd-His').'.xlsx';

        return Excel::download(new SimpleArrayExport($headings, $rows), $filename);
    }

    public function saveBilikImage(): void
    {
        $this->validate([
            'bilik_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'bilik_image.required' => 'Pilih file gambar terlebih dahulu.',
            'bilik_image.image' => 'File harus berupa gambar.',
            'bilik_image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'bilik_image.max' => 'Ukuran gambar maksimal 4 MB.',
        ]);

        if ($this->current_bilik_image && Storage::disk('public')->exists($this->current_bilik_image)) {
            Storage::disk('public')->delete($this->current_bilik_image);
        }

        $optimizer = app(ImageOptimizerService::class);
        $path = $optimizer->convertToWebp($this->bilik_image, 'pemilos/bilik', 1400, 86, 'public');
        CbtSetting::set('evoting_bilik_image', $path, 'pemilos', 'string');

        $this->current_bilik_image = $path;
        $this->bilik_image = null;

        AuditLog::record('pemilos.bilik_image_updated', 'Memperbarui gambar ilustrasi halaman bilik suara /evoting.', 'cbt_setting', null);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Gambar Bilik Diperbarui',
            'message' => 'Gambar halaman masuk /evoting berhasil disimpan.',
        ]);
    }

    public function resetBilikImage(): void
    {
        if ($this->current_bilik_image && Storage::disk('public')->exists($this->current_bilik_image)) {
            Storage::disk('public')->delete($this->current_bilik_image);
        }

        CbtSetting::set('evoting_bilik_image', '', 'pemilos', 'string');
        $this->current_bilik_image = null;
        $this->bilik_image = null;

        AuditLog::record('pemilos.bilik_image_reset', 'Mengembalikan gambar bilik suara /evoting ke default.', 'cbt_setting', null);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Gambar Dikembalikan',
            'message' => 'Gambar halaman /evoting telah dikembalikan ke ilustrasi default.',
        ]);
    }

    public function deleteEvent(int $eventId): void
    {
        $event = PemilosEvent::with('kandidats')->findOrFail($eventId);

        foreach ($event->kandidats as $kandidat) {
            if ($kandidat->foto_path && Storage::disk('public')->exists($kandidat->foto_path)) {
                Storage::disk('public')->delete($kandidat->foto_path);
            }
        }

        $judul = $event->judul;
        $event->delete();

        if ($this->selectedEventId === $eventId) {
            $this->selectedEventId = PemilosEvent::latest('id')->value('id');
        }

        AuditLog::record('pemilos.event_deleted', "Menghapus event Pemilos: {$judul}", 'pemilos_event', $eventId);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Event Dihapus',
            'message' => "Event \"{$judul}\" beserta paslon & DPT terkait telah dihapus.",
        ]);
    }

    // ==================== CRUD KANDIDAT ====================

    public function openCreateKandidat(): void
    {
        if (! $this->selectedEventId) {
            $this->dispatch('swal:alert', ['type' => 'error', 'title' => 'Pilih Event', 'message' => 'Buat atau pilih event pemilihan terlebih dahulu.']);

            return;
        }

        $this->resetValidation();
        $nextNo = ((int) PemilosKandidat::where('event_id', $this->selectedEventId)->max('no_urut')) + 1;

        $this->editingKandidatId = null;
        $this->kandidat_no_urut = max(1, $nextNo);
        $this->kandidat_nama_ketua = '';
        $this->kandidat_kelas_ketua = '';
        $this->kandidat_nama_wakil = '';
        $this->kandidat_kelas_wakil = '';
        $this->kandidat_tagline = '';
        $this->kandidat_visi = '';
        $this->kandidat_misi = '';
        $this->kandidat_foto = null;
        $this->kandidat_current_foto = null;
        $this->isKandidatModalOpen = true;
    }

    public function editKandidat(int $kandidatId): void
    {
        $kandidat = PemilosKandidat::findOrFail($kandidatId);
        $this->resetValidation();
        $this->editingKandidatId = $kandidat->id;
        $this->kandidat_no_urut = $kandidat->no_urut;
        $this->kandidat_nama_ketua = $kandidat->nama_ketua;
        $this->kandidat_kelas_ketua = (string) ($kandidat->kelas_ketua ?? '');
        $this->kandidat_nama_wakil = (string) ($kandidat->nama_wakil ?? '');
        $this->kandidat_kelas_wakil = (string) ($kandidat->kelas_wakil ?? '');
        $this->kandidat_tagline = (string) ($kandidat->tagline ?? '');
        $this->kandidat_visi = (string) ($kandidat->visi ?? '');
        $this->kandidat_misi = (string) ($kandidat->misi ?? '');
        $this->kandidat_foto = null;
        $this->kandidat_current_foto = $kandidat->foto_path;
        $this->isKandidatModalOpen = true;
    }

    public function saveKandidat(): void
    {
        if (! $this->selectedEventId) {
            return;
        }

        $this->validate([
            'kandidat_no_urut' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                Rule::unique('pemilos_kandidat', 'no_urut')
                    ->where('event_id', $this->selectedEventId)
                    ->ignore($this->editingKandidatId),
            ],
            'kandidat_nama_ketua' => ['required', 'string', 'max:150'],
            'kandidat_kelas_ketua' => ['nullable', 'string', 'max:50'],
            'kandidat_nama_wakil' => ['nullable', 'string', 'max:150'],
            'kandidat_kelas_wakil' => ['nullable', 'string', 'max:50'],
            'kandidat_tagline' => ['nullable', 'string', 'max:180'],
            'kandidat_visi' => ['nullable', 'string', 'max:2000'],
            'kandidat_misi' => ['nullable', 'string', 'max:3000'],
            'kandidat_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'kandidat_no_urut.unique' => 'Nomor urut paslon sudah dipakai pada event ini.',
            'kandidat_nama_ketua.required' => 'Nama calon ketua wajib diisi.',
            'kandidat_foto.image' => 'Foto paslon harus berupa gambar.',
            'kandidat_foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fotoPath = $this->kandidat_current_foto;
        if ($this->kandidat_foto) {
            if ($this->kandidat_current_foto && Storage::disk('public')->exists($this->kandidat_current_foto)) {
                Storage::disk('public')->delete($this->kandidat_current_foto);
            }

            $optimizer = app(ImageOptimizerService::class);
            $fotoPath = $optimizer->convertToWebp($this->kandidat_foto, 'pemilos/kandidat', 800, 86, 'public');
            $this->kandidat_foto = null;
        }

        $payload = [
            'event_id' => $this->selectedEventId,
            'no_urut' => $this->kandidat_no_urut,
            'nama_ketua' => trim($this->kandidat_nama_ketua),
            'kelas_ketua' => trim($this->kandidat_kelas_ketua) ?: null,
            'nama_wakil' => trim($this->kandidat_nama_wakil) ?: null,
            'kelas_wakil' => trim($this->kandidat_kelas_wakil) ?: null,
            'tagline' => trim($this->kandidat_tagline) ?: null,
            'visi' => trim($this->kandidat_visi) ?: null,
            'misi' => trim($this->kandidat_misi) ?: null,
            'foto_path' => $fotoPath,
        ];

        if ($this->editingKandidatId) {
            $kandidat = PemilosKandidat::findOrFail($this->editingKandidatId);
            $kandidat->update($payload);
            $msg = "Data Paslon No. {$kandidat->no_urut} berhasil diperbarui.";
        } else {
            $kandidat = PemilosKandidat::create($payload);
            $msg = "Paslon No. {$kandidat->no_urut} berhasil ditambahkan.";
        }

        $this->isKandidatModalOpen = false;
        $this->dispatch('swal:alert', ['type' => 'success', 'title' => 'Paslon Tersimpan', 'message' => $msg]);
    }

    public function deleteKandidat(int $kandidatId): void
    {
        $kandidat = PemilosKandidat::findOrFail($kandidatId);
        if ($kandidat->foto_path && Storage::disk('public')->exists($kandidat->foto_path)) {
            Storage::disk('public')->delete($kandidat->foto_path);
        }
        $no = $kandidat->no_urut;
        $kandidat->delete();

        $this->dispatch('swal:alert', ['type' => 'success', 'title' => 'Paslon Dihapus', 'message' => "Paslon No. {$no} telah dihapus."]);
    }

    // ==================== DPT & TOKEN UNIK ====================

    public function syncDptAndTokens(): void
    {
        if (! $this->selectedEventId) {
            return;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);
        $roles = $event->target_pemilih === 'semua'
            ? ['siswa', 'guru', 'kesiswaan', 'waka_akademik', 'pengawas']
            : ['siswa'];

        $users = User::whereIn('role', $roles)
            ->where('is_active', true)
            ->pluck('id');

        $added = 0;
        $tokensGenerated = 0;

        DB::transaction(function () use ($event, $users, &$added, &$tokensGenerated): void {
            $existingDpts = PemilosDpt::where('event_id', $event->id)->get()->keyBy('user_id');
            $usedTokens = $existingDpts->pluck('token')->filter()->flip()->all();

            foreach ($users as $userId) {
                $existing = $existingDpts->get($userId);
                if (! $existing) {
                    $token = $this->makeUniqueToken($usedTokens);
                    PemilosDpt::create([
                        'event_id' => $event->id,
                        'user_id' => $userId,
                        'token' => $token,
                        'is_eligible' => true,
                    ]);
                    $added++;
                    $tokensGenerated++;
                } elseif (empty($existing->token) && ! $existing->is_voted) {
                    $token = $this->makeUniqueToken($usedTokens);
                    $existing->update(['token' => $token]);
                    $tokensGenerated++;
                }
            }
        });

        AuditLog::record(
            'pemilos.dpt_synced',
            "Sinkronisasi DPT Pemilos \"{$event->judul}\": +{$added} pemilih baru, {$tokensGenerated} token dibuat.",
            'pemilos_event',
            $event->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'DPT & Token Tersinkron',
            'message' => "Berhasil menambahkan {$added} pemilih baru dan membuat {$tokensGenerated} token unik.",
        ]);
    }

    public function regenerateToken(int $dptId): void
    {
        $dpt = PemilosDpt::with('user:id,name')->findOrFail($dptId);
        if ($dpt->is_voted) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Sudah Memilih',
                'message' => 'Token tidak dapat diganti karena pemilih sudah menggunakan hak suaranya.',
            ]);

            return;
        }

        $usedTokens = PemilosDpt::where('event_id', $dpt->event_id)
            ->whereNotNull('token')
            ->pluck('token')
            ->flip()
            ->all();

        $newToken = $this->makeUniqueToken($usedTokens);
        $dpt->update(['token' => $newToken]);

        AuditLog::record(
            'pemilos.token_regenerated',
            'Generate ulang token pemilih '.($dpt->user?->name ?? "#{$dpt->user_id}"),
            'pemilos_dpt',
            $dpt->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token Diperbarui',
            'message' => 'Token baru untuk '.($dpt->user?->name ?? 'pemilih').": {$newToken}",
        ]);
    }

    public function toggleEligible(int $dptId): void
    {
        $dpt = PemilosDpt::findOrFail($dptId);
        if ($dpt->is_voted) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Sudah Memilih',
                'message' => 'Status tidak dapat diubah karena pemilih sudah menggunakan hak suaranya.',
            ]);

            return;
        }

        $dpt->update(['is_eligible' => ! $dpt->is_eligible]);
    }

    public function regenerateAllPendingTokens(): void
    {
        if (! $this->selectedEventId) {
            return;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);
        $updated = 0;

        DB::transaction(function () use ($event, &$updated): void {
            $usedTokens = PemilosDpt::where('event_id', $event->id)
                ->where('is_voted', true)
                ->whereNotNull('token')
                ->pluck('token')
                ->flip()
                ->all();

            $pending = PemilosDpt::where('event_id', $event->id)
                ->where('is_voted', false)
                ->get();

            foreach ($pending as $dpt) {
                $newToken = $this->makeUniqueToken($usedTokens);
                $dpt->update(['token' => $newToken]);
                $updated++;
            }
        });

        AuditLog::record(
            'pemilos.tokens_bulk_regenerated',
            "Generate ulang {$updated} token pemilih belum memilih pada event \"{$event->judul}\".",
            'pemilos_event',
            $event->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token Massal Diperbarui',
            'message' => "{$updated} token pemilih yang belum memilih berhasil digenerate ulang.",
        ]);
    }

    public function resetVotesForSimulation(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Hanya Admin yang dapat mereset suara uji coba.');

        if (! $this->selectedEventId) {
            return;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);

        DB::transaction(function () use ($event): void {
            PemilosVote::where('event_id', $event->id)->delete();
            PemilosVoter::where('event_id', $event->id)->delete();
            PemilosDpt::where('event_id', $event->id)->update([
                'is_voted' => false,
                'voted_at' => null,
                'token_used_at' => null,
            ]);
        });

        AuditLog::record(
            'pemilos.simulation_reset',
            "Mereset seluruh suara & partisipasi uji coba pada event \"{$event->judul}\".",
            'pemilos_event',
            $event->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Data Uji Coba Direset',
            'message' => "Seluruh suara dan status memilih pada \"{$event->judul}\" telah dikosongkan. DPT & token tetap tersimpan.",
        ]);
    }

    public function exportDptExcel(string $mode = 'all'): ?BinaryFileResponse
    {
        if (! $this->selectedEventId) {
            return null;
        }

        $event = PemilosEvent::findOrFail($this->selectedEventId);
        $onlyPending = $mode === 'pending';

        $rows = PemilosDpt::with(['user.kelas:id,nama'])
            ->where('event_id', $event->id)
            ->when($this->dptKelasId !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('kelas_id', (int) $this->dptKelasId)))
            ->when($onlyPending, fn ($q) => $q->where('is_eligible', true)->where('is_voted', false))
            ->get()
            ->sortBy(fn (PemilosDpt $d) => ($d->user?->kelas?->nama ?? 'ZZZ').'|'.($d->user?->name ?? ''))
            ->values()
            ->map(function (PemilosDpt $d, int $idx): array {
                $status = $d->is_voted ? 'Sudah Memilih' : ($d->is_eligible ? 'Belum Memilih' : 'Nonaktif');

                return [
                    $idx + 1,
                    $d->user?->name ?? '-',
                    $d->user?->nis ?: ($d->user?->nomor_induk ?: '-'),
                    $d->user?->kelas?->nama ?? strtoupper((string) $d->user?->role),
                    $d->token ?: '-',
                    $status,
                ];
            })
            ->all();

        $headings = ['No', 'Nama Pemilih', 'NIS / NIP', 'Kelas / Role', 'Token', 'Status'];
        $prefix = $onlyPending ? 'belum-memilih' : 'dpt-token';
        $filename = "pemilos-{$prefix}-event-{$event->id}-".now()->format('Ymd-His').'.xlsx';

        return Excel::download(new SimpleArrayExport($headings, $rows), $filename);
    }

    /**
     * @param  array<string, int|string>  $usedTokens
     */
    private function makeUniqueToken(array &$usedTokens): string
    {
        do {
            $token = PemilosDpt::generateReadableToken(6);
        } while (isset($usedTokens[$token]));

        $usedTokens[$token] = 1;

        return $token;
    }

    public function render()
    {
        $events = PemilosEvent::withCount(['kandidats', 'dpts', 'voters'])
            ->latest('id')
            ->get();

        $selectedEvent = $this->selectedEventId
            ? $events->firstWhere('id', $this->selectedEventId)
            : null;

        $kandidats = $selectedEvent
            ? PemilosKandidat::where('event_id', $selectedEvent->id)
                ->withCount('votes')
                ->orderBy('no_urut')
                ->get()
            : collect();

        $dpts = $selectedEvent ? $this->paginateDpts($selectedEvent->id) : null;
        $dptStats = $this->buildDptStats($selectedEvent?->id);
        $kelasParticipation = $selectedEvent ? $this->buildKelasParticipation($selectedEvent->id) : collect();

        $totalVotes = $selectedEvent ? PemilosVote::where('event_id', $selectedEvent->id)->count() : 0;
        $abstainVotes = $selectedEvent ? PemilosVote::where('event_id', $selectedEvent->id)->whereNull('kandidat_id')->count() : 0;
        $maxKandidatVotes = (int) ($kandidats->max('votes_count') ?? 0);
        $tiedKandidats = $maxKandidatVotes > 0 ? $kandidats->where('votes_count', $maxKandidatVotes)->values() : collect();
        $isHasilTie = $tiedKandidats->count() > 1;

        /** @var User|null $authUser */
        $authUser = Auth::user();
        $canViewResult = $selectedEvent && (
            $selectedEvent->status === 'selesai'
            || $selectedEvent->tampilkan_hasil_live
            || ($authUser?->isAdmin() ?? false)
        );

        $auditData = $this->buildAuditLogData();

        return view('livewire.evoting.panitia.index', [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'kandidats' => $kandidats,
            'dpts' => $dpts,
            'dptStats' => $dptStats,
            'kelasParticipation' => $kelasParticipation,
            'totalVotes' => $totalVotes,
            'abstainVotes' => $abstainVotes,
            'tiedKandidats' => $tiedKandidats,
            'isHasilTie' => $isHasilTie,
            'canViewResult' => $canViewResult,
            'auditLogs' => $auditData['logs'],
            'auditActions' => $auditData['actions'],
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'statusOptions' => PemilosEvent::STATUS_OPTIONS,
            'targetOptions' => PemilosEvent::TARGET_OPTIONS,
            'loginModeOptions' => PemilosEvent::LOGIN_MODE_OPTIONS,
        ]);
    }

    private function paginateDpts(int $eventId): mixed
    {
        return PemilosDpt::with(['user.kelas:id,nama'])
            ->where('event_id', $eventId)
            ->when($this->dptKelasId !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('kelas_id', (int) $this->dptKelasId)))
            ->when($this->dptVoteStatus === 'voted', fn ($q) => $q->where('is_voted', true))
            ->when($this->dptVoteStatus === 'pending', fn ($q) => $q->where('is_voted', false)->where('is_eligible', true))
            ->when($this->dptVoteStatus === 'disabled', fn ($q) => $q->where('is_eligible', false))
            ->when(trim($this->dptSearch) !== '', function ($q): void {
                $s = trim($this->dptSearch);
                $q->where(function ($sub) use ($s): void {
                    $sub->where('token', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%")
                            ->orWhere('nis', 'like', "%{$s}%")
                            ->orWhere('nomor_induk', 'like', "%{$s}%"));
                });
            })
            ->orderBy('id')
            ->paginate(20, ['*'], 'dptPage');
    }

    /**
     * @return array{total: int, voted: int, pending: int, percent: float}
     */
    private function buildDptStats(?int $eventId): array
    {
        $total = $eventId ? PemilosDpt::where('event_id', $eventId)->where('is_eligible', true)->count() : 0;
        $voted = $eventId ? PemilosDpt::where('event_id', $eventId)->where('is_voted', true)->count() : 0;

        return [
            'total' => $total,
            'voted' => $voted,
            'pending' => max(0, $total - $voted),
            'percent' => $total > 0 ? round(($voted / $total) * 100, 1) : 0.0,
        ];
    }

    private function buildKelasParticipation(int $eventId): mixed
    {
        return PemilosDpt::with(['user.kelas:id,nama'])
            ->where('event_id', $eventId)
            ->where('is_eligible', true)
            ->get()
            ->groupBy(function ($d): string {
                /** @var PemilosDpt $d */
                return $d->user?->kelas?->nama ?? 'Guru / Staf';
            })
            ->map(function ($group, string $label): array {
                $total = $group->count();
                $voted = $group->where('is_voted', true)->count();

                return [
                    'label' => $label,
                    'total' => $total,
                    'voted' => $voted,
                    'pending' => max(0, $total - $voted),
                    'percent' => $total > 0 ? round(($voted / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortBy('label')
            ->values();
    }

    /**
     * @return array{logs: mixed, actions: array<int, string>}
     */
    private function buildAuditLogData(): array
    {
        if ($this->activeTab !== 'audit') {
            return ['logs' => null, 'actions' => []];
        }

        $logs = AuditLog::with('user:id,name,role')
            ->where('action', 'like', 'pemilos.%')
            ->when($this->auditAction !== '', fn ($q) => $q->where('action', $this->auditAction))
            ->when(trim($this->auditSearch) !== '', function ($q): void {
                $s = trim($this->auditSearch);
                $q->where(function ($sub) use ($s): void {
                    $sub->where('description', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25, ['*'], 'auditPage');

        $actions = AuditLog::where('action', 'like', 'pemilos.%')
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->all();

        return ['logs' => $logs, 'actions' => $actions];
    }
}
