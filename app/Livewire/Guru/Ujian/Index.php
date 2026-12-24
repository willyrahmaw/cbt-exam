<?php

namespace App\Livewire\Guru\Ujian;

use App\Enums\KategoriEvaluasi;
use App\Models\AuditLog;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
#[Title('Jadwal & Token Ujian - CBT Guru')]
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public ?int $filterMapelId = null;

    public string $filterStatus = '';

    public string $filterKategoriEvaluasi = '';

    public int $perPage = 10;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('ujian', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Jadwal & Ujian.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMapelId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKategoriEvaluasi(): void
    {
        $this->resetPage();
    }

    public function regenerateToken(int $id, ExamTokenService $tokenService): void
    {
        $ujian = Ujian::findOrFail($id);
        $this->authorize('manage', $ujian);

        $newToken = $tokenService->regenerateForUjian($ujian);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token Diperbarui',
            'message' => "Token ujian '{$ujian->judul}' berhasil diperbarui menjadi {$newToken}.",
        ]);
    }

    public function duplicateUjian(int $id, ExamTokenService $tokenService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('ujian', 'create'), 403, 'Peran Anda tidak memiliki izin menyalin Ujian.');

        $source = Ujian::with(['kelas', 'soals'])->findOrFail($id);
        $this->authorize('view', $source);

        $copy = DB::transaction(function () use ($source, $user, $tokenService): Ujian {
            $newUjian = $source->replicate(['token', 'created_at', 'updated_at']);
            $newUjian->guru_id = $user->isAdmin() ? $source->guru_id : $user->id;
            $newUjian->judul = $source->judul.' (Salinan)';
            $newUjian->token = $tokenService->generateUniqueToken();
            $newUjian->is_active = false;
            $newUjian->save();

            $newUjian->kelas()->sync($source->kelas->pluck('id')->all());

            $soalPivot = [];
            foreach ($source->soals as $soal) {
                $soalPivot[$soal->id] = [
                    'urutan' => (int) ($soal->pivot->urutan ?? 0),
                    'poin_override' => $soal->pivot->poin_override,
                ];
            }
            if ($soalPivot !== []) {
                $newUjian->soals()->sync($soalPivot);
            }

            return $newUjian;
        });

        AuditLog::record(
            'ujian.duplicated',
            "Menyalin ujian \"{$source->judul}\" menjadi \"{$copy->judul}\" (Draft Nonaktif, Token: {$copy->token})",
            'ujian',
            $copy->id,
            ['source_ujian_id' => $source->id, 'soal_count' => $source->soals->count()]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Berhasil Disalin',
            'message' => "Salinan \"{$copy->judul}\" dibuat dalam status Nonaktif dengan token baru {$copy->token}. Silakan sesuaikan jadwal lalu aktifkan.",
        ]);
    }

    public function toggleStatus(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('ujian', 'update'), 403, 'Peran Anda tidak memiliki izin mengubah status Ujian.');

        $ujian = Ujian::findOrFail($id);
        $this->authorize('update', $ujian);

        $ujian->update([
            'is_active' => ! $ujian->is_active,
        ]);

        $statusText = $ujian->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Status Berubah',
            'message' => "Ujian berhasil {$statusText}.",
        ]);
    }

    public function delete(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('ujian', 'delete'), 403, 'Peran Anda tidak memiliki izin menghapus Ujian.');

        $ujian = Ujian::findOrFail($id);
        $this->authorize('delete', $ujian);

        $ujian->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => 'Ujian berhasil dihapus.',
        ]);
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $guruId = $user->id;
        $now = Carbon::now();

        $ujians = Ujian::with(['mataPelajaran', 'kelas', 'soals', 'guru'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('guru_id', $guruId))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('judul', 'like', '%'.$this->search.'%')
                        ->orWhere('token', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->filterKategoriEvaluasi !== '', fn ($q) => $q->where('kategori_evaluasi', $this->filterKategoriEvaluasi))
            ->when($this->filterStatus === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($this->filterStatus === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($this->filterStatus === 'berjalan', fn ($q) => $q->where('is_active', true)->where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now))
            ->when($this->filterStatus === 'akan_datang', fn ($q) => $q->where('waktu_mulai', '>', $now))
            ->when($this->filterStatus === 'selesai', fn ($q) => $q->where('waktu_selesai', '<', $now))
            ->latest('id')
            ->paginate($this->perPage);

        if ($user->isAdmin() || $user->canAccessAllMapel()) {
            $mapels = MataPelajaran::where('is_active', true)->orderBy('nama')->get();
        } else {
            $assignedMapels = MataPelajaran::where('is_active', true)
                ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
                ->orderBy('nama')
                ->get();

            $mapels = $assignedMapels->isNotEmpty()
                ? $assignedMapels
                : MataPelajaran::where('is_active', true)->orderBy('nama')->get();
        }
        $kategoriEvaluasiOptions = KategoriEvaluasi::values();

        return view('livewire.guru.ujian.index', compact('ujians', 'mapels', 'kategoriEvaluasiOptions'));
    }
}
