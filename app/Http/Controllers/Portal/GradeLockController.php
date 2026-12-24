<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\GradeAuditLog;
use App\Models\Gradebook;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Services\GradeLockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GradeLockController extends Controller
{
    public function __construct(
        private readonly GradeLockService $lockService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isWakaAkademik()), 403, 'Hanya Admin atau Waka Akademik yang dapat mengelola Kunci & Log Nilai.');

        $routeName = (string) $request->route()?->getName();
        $isAdminRoute = str_starts_with($routeName, 'admin.akademik.');
        $routePrefix = $isAdminRoute ? 'admin.akademik' : 'waka';

        $tab = $request->query('tab') === 'audit' ? 'audit' : 'lock';
        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mapel_id') ?: null;
        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $gradebooksQuery = Gradebook::query()
            ->with(['kelas:id,nama,tingkat', 'mataPelajaran:id,nama,kode', 'guru:id,name', 'lockedBy:id,name'])
            ->withCount('entries')
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahun)
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($mapelId, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->when($statusFilter === 'locked', fn ($q) => $q->where('is_locked', true))
            ->when($statusFilter === 'unlocked', fn ($q) => $q->where('is_locked', false))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('kelas', fn ($k) => $k->where('nama', 'like', $term))
                        ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama', 'like', $term)->orWhere('kode', 'like', $term))
                        ->orWhereHas('guru', fn ($g) => $g->where('name', 'like', $term));
                });
            })
            ->orderBy('kelas_id')
            ->orderBy('mata_pelajaran_id');

        $allPeriodGradebooks = Gradebook::query()
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahun);

        $stats = [
            'total' => (clone $allPeriodGradebooks)->count(),
            'locked' => (clone $allPeriodGradebooks)->where('is_locked', true)->count(),
            'unlocked' => (clone $allPeriodGradebooks)->where('is_locked', false)->count(),
            'reopened' => (clone $allPeriodGradebooks)->where('was_reopened', true)->count(),
            'audit_count' => GradeAuditLog::query()
                ->whereHas('gradebook', fn ($g) => $g->where('semester', $semester)->where('tahun_pelajaran', $tahun))
                ->count(),
        ];

        $gradebooks = $gradebooksQuery->paginate($perPage)->withQueryString();

        $auditLogs = GradeAuditLog::query()
            ->with([
                'gradebook.kelas:id,nama',
                'gradebook.mataPelajaran:id,nama',
                'siswa:id,name,nomor_induk',
                'user:id,name,role',
            ])
            ->whereHas('gradebook', function ($g) use ($semester, $tahun, $kelasId, $mapelId): void {
                $g->where('semester', $semester)
                    ->where('tahun_pelajaran', $tahun)
                    ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                    ->when($mapelId, fn ($q) => $q->where('mata_pelajaran_id', $mapelId));
            })
            ->when($search !== '' && $tab === 'audit', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('reason', 'like', $term)
                        ->orWhere('field', 'like', $term)
                        ->orWhereHas('siswa', fn ($s) => $s->where('name', 'like', $term)->orWhere('nomor_induk', 'like', $term))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'audit_page')
            ->withQueryString();

        $tahunOptions = CbtSetting::academicYearOptions(array_merge(
            Gradebook::query()->distinct()->pluck('tahun_pelajaran')->all(),
            [$tahun],
        ));

        return view('portal.academic.kunci-nilai', [
            'layout' => $isAdminRoute ? 'layouts.admin' : 'layouts.portal',
            'portalTitle' => $isAdminRoute ? 'Nilai & Akademik' : 'Waka Akademik & Kurikulum',
            'portalSubtitle' => $user->name.' • Kunci & Log Perubahan Nilai',
            'navLinks' => $isAdminRoute ? [] : $this->buildWakaNav($routeName),
            'routePrefix' => $routePrefix,
            'tab' => $tab,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $tahunOptions,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'mapelList' => MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']),
            'selectedKelasId' => $kelasId,
            'selectedMapelId' => $mapelId,
            'statusFilter' => $statusFilter,
            'stats' => $stats,
            'gradebooks' => $gradebooks,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function toggleLock(Request $request, Gradebook $gradebook): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isWakaAkademik()), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:lock,unlock'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['action'] === 'lock') {
            $this->lockService->lockGradebook($gradebook, $user, $validated['reason'] ?? null);

            return back()->with('success', 'Buku nilai berhasil dikunci.');
        }

        $this->lockService->unlockGradebook($gradebook, $user, $validated['reason'] ?? null);

        return back()->with('success', 'Kunci buku nilai dibuka sementara. Perubahan berikutnya wajib menyertakan alasan dan tercatat di Log Audit.');
    }

    public function bulkLock(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isWakaAkademik()), 403);

        $validated = $request->validate([
            'semester' => ['required', 'string', 'max:32'],
            'tahun_pelajaran' => ['required', 'string', 'max:32'],
            'action' => ['required', 'in:lock,unlock'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['action'] === 'lock') {
            $count = $this->lockService->lockSemester($validated['semester'], $validated['tahun_pelajaran'], $user, $validated['reason'] ?? null);

            return back()->with('success', "{$count} buku nilai pada Semester {$validated['semester']} ({$validated['tahun_pelajaran']}) berhasil dikunci.");
        }

        $count = $this->lockService->unlockSemester($validated['semester'], $validated['tahun_pelajaran'], $user, $validated['reason'] ?? null);

        return back()->with('success', "{$count} buku nilai pada Semester {$validated['semester']} ({$validated['tahun_pelajaran']}) berhasil dibuka kuncinya.");
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildWakaNav(string $currentRoute): array
    {
        $user = request()->user();

        return array_values(array_filter([
            ['label' => 'Dashboard', 'url' => route('waka.dashboard'), 'active' => false],
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('waka.rekap-murni'), 'active' => false] : null,
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('waka.leger-rapor'), 'active' => false] : null,
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('waka.rekap-semester'), 'active' => false] : null,
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Remedial (KKTP)', 'url' => route('waka.remedial'), 'active' => false] : null,
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Perbandingan Kelas', 'url' => route('waka.perbandingan-kelas'), 'active' => false] : null,
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Progres Input Nilai', 'url' => route('waka.progres-nilai'), 'active' => false] : null,
            ['label' => 'Kunci & Log Nilai', 'url' => route('waka.kunci-nilai'), 'active' => str_starts_with($currentRoute, 'waka.kunci-nilai')],
            $user?->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah', 'url' => route('waka.nilai-ijazah'), 'active' => false] : null,
            $user?->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('waka.rapor-karakter'), 'active' => false] : null,
            $user?->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('waka.rekap-absen'), 'active' => false] : null,
            $user?->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('waka.buku-poin'), 'active' => false] : null,
        ]));
    }
}
