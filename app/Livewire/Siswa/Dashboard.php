<?php

namespace App\Livewire\Siswa;

use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.siswa')]
#[Title('Dashboard Peserta Ujian - CBT System')]
class Dashboard extends Component
{
    public function render(): View
    {
        /** @var User $siswa */
        $siswa = Auth::user();
        $siswa->loadMissing('kelas');
        $kelasId = $siswa->kelas_id;
        $now = Carbon::now();

        // 1. Ambil seluruh attempt siswa sekaligus (1 query untuk semua kebutuhan di dashboard)
        $allStudentAttempts = ExamAttempt::with(['ujian.mataPelajaran'])
            ->where('user_id', $siswa->id)
            ->latest('id')
            ->get();

        $activeAttempt = $allStudentAttempts
            ->where('status', 'berlangsung')
            ->sortByDesc('started_at')
            ->first();

        // 2. Ambil seluruh ujian kelas aktif
        /** @var Collection<int, Ujian> $allUjians */
        $allUjians = $kelasId
            ? Ujian::with(['mataPelajaran', 'guru'])
                ->withCount('soals')
                ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $kelasId))
                ->where('is_active', true)
                ->visibleForStudent($siswa)
                ->orderBy('waktu_mulai', 'asc')
                ->get()
            : collect();

        // 3. Kelompokkan attempt per ujian
        /** @var Collection<int, Collection<int, ExamAttempt>> $attempts */
        $attempts = $allStudentAttempts->groupBy('ujian_id');

        // 4. Hitung dan filter daftar ujian
        [$tersediaList, $mendatangList] = $this->categorizeUjians($allUjians, $attempts, $now);

        // 5. Riwayat hasil pengerjaan terbaru (3 terakhir)
        /** @var Collection<int, ExamAttempt> $completedAttempts */
        $completedAttempts = $allStudentAttempts->whereIn('status', ['selesai', 'waktu_habis']);
        $recentResults = $completedAttempts
            ->sortByDesc('finished_at')
            ->take(3)
            ->values();

        // 6. Hitung statistik dari koleksi yang sudah dimuat
        $stats = $this->calculateStats($siswa, $completedAttempts, count($tersediaList), count($mendatangList), $now);

        return view('livewire.siswa.dashboard', [
            'stats' => $stats,
            'activeAttempt' => $activeAttempt,
            'tersediaList' => array_slice($tersediaList, 0, 4),
            'mendatangList' => array_slice($mendatangList, 0, 3),
            'recentResults' => $recentResults,
        ]);
    }

    /**
     * Kategorisasi ujian menjadi tersedia atau mendatang.
     *
     * @param  Collection<int, Ujian>  $allUjians
     * @param  Collection<int, Collection<int, ExamAttempt>>  $attempts
     * @return array{0: array, 1: array}
     */
    private function categorizeUjians(Collection $allUjians, Collection $attempts, Carbon $now): array
    {
        $tersediaList = [];
        $mendatangList = [];

        foreach ($allUjians as $ujian) {
            $latestAttempt = $attempts->get($ujian->id)?->first();

            if ($latestAttempt && in_array($latestAttempt->status, ['selesai', 'waktu_habis'])) {
                continue;
            } elseif ($now->isAfter($ujian->waktu_selesai)) {
                continue;
            } elseif ($now->isBefore($ujian->waktu_mulai)) {
                $mendatangList[] = [
                    'ujian' => $ujian,
                    'attempt' => $latestAttempt,
                ];
            } else {
                $tersediaList[] = [
                    'ujian' => $ujian,
                    'attempt' => $latestAttempt,
                ];
            }
        }

        return [$tersediaList, $mendatangList];
    }

    /**
     * Hitung statistik agregat pengerjaan siswa.
     *
     * @param  Collection<int, ExamAttempt>  $completedAttempts
     */
    private function calculateStats(User $siswa, Collection $completedAttempts, int $tersediaCount, int $mendatangCount, Carbon $now): array
    {
        $gradedAttempts = $completedAttempts->whereNotNull('score_total');

        $totalSelesaiSemua = $completedAttempts->count();

        $rataRataNilai = $gradedAttempts->isNotEmpty()
            ? round((float) $gradedAttempts->avg('score_total'), 1)
            : null;

        $tz = (string) config('app.timezone');
        $timezoneCode = $tz === 'Asia/Makassar' ? 'WITA' : ($tz === 'Asia/Jayapura' ? 'WIT' : 'WIB');

        return [
            'kelas_nama' => $siswa->kelas?->nama ?? 'Belum Ditentukan',
            'ujian_tersedia' => $tersediaCount,
            'ujian_mendatang' => $mendatangCount,
            'ujian_selesai' => $totalSelesaiSemua,
            'rata_rata_nilai' => $rataRataNilai,
            'timezone_code' => $timezoneCode,
            'server_time' => $now->translatedFormat('l, d F Y • H:i').' '.$timezoneCode,
        ];
    }
}
