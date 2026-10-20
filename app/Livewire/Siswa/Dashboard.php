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
        $kelasId = $siswa->kelas_id;
        $now = Carbon::now();

        // 1. Cek apakah ada ujian yang sedang berlangsung (Ongoing Attempt)
        $activeAttempt = ExamAttempt::with(['ujian.mataPelajaran'])
            ->where('user_id', $siswa->id)
            ->where('status', 'berlangsung')
            ->latest('started_at')
            ->first();

        // 2. Ambil seluruh ujian kelas aktif
        /** @var Collection $allUjians */
        $allUjians = $kelasId
            ? Ujian::with(['mataPelajaran', 'guru'])
                ->withCount('soals')
                ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $kelasId))
                ->where('is_active', true)
                ->orderBy('waktu_mulai', 'asc')
                ->get()
            : collect();

        // 3. Ambil seluruh attempt siswa untuk ujian-ujian tersebut
        $attempts = ExamAttempt::where('user_id', $siswa->id)
            ->latest('id')
            ->get()
            ->groupBy('ujian_id');

        // 4. Hitung dan filter daftar ujian
        [$tersediaList, $mendatangList] = $this->categorizeUjians($allUjians, $attempts, $now);

        // 5. Riwayat hasil pengerjaan terbaru (3 terakhir)
        $recentResults = ExamAttempt::with(['ujian.mataPelajaran'])
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->latest('finished_at')
            ->take(3)
            ->get();

        // 6. Hitung statistik
        $stats = $this->calculateStats($siswa, count($tersediaList), count($mendatangList), $now);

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
     */
    private function calculateStats(User $siswa, int $tersediaCount, int $mendatangCount, Carbon $now): array
    {
        $gradedAttempts = ExamAttempt::where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->whereNotNull('score_total');

        $totalSelesaiSemua = ExamAttempt::where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->count();

        $rataRataNilai = $gradedAttempts->count() > 0
            ? round($gradedAttempts->avg('score_total'), 1)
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
