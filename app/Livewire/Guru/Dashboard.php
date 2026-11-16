<?php

namespace App\Livewire\Guru;

use App\Models\ExamAttempt;
use App\Models\KategoriSoal;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Dashboard extends Component
{
    #[Layout('layouts.guru')]
    #[Title('Dashboard Guru Pengampu - CBT System')]
    public function render()
    {
        $guruId = Auth::id();

        $ujianCounts = Ujian::where('guru_id', $guruId)
            ->selectRaw('COUNT(*) as total_ujian')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as ujian_aktif')
            ->first();

        $stats = [
            'total_soal' => Soal::where('guru_id', $guruId)->count(),
            'total_paket' => KategoriSoal::where('guru_id', $guruId)->count(),
            'total_ujian' => (int) ($ujianCounts->total_ujian ?? 0),
            'ujian_aktif' => (int) ($ujianCounts->ujian_aktif ?? 0),
            'antrean_koreksi' => ExamAttempt::whereHas('ujian', fn ($q) => $q->where('guru_id', $guruId))->where('needs_grading', true)->count(),
        ];

        $recentExams = Ujian::with(['mataPelajaran', 'kelas'])
            ->where('guru_id', $guruId)
            ->latest('waktu_mulai')
            ->take(4)
            ->get();

        return view('livewire.guru.dashboard', compact('stats', 'recentExams'));
    }
}
