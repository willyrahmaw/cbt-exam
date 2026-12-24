<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SekretarisController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || ($user->isSekretarisAkademik() && $user->canModule('administrasi_ujian', 'read'))), 403, 'Anda tidak memiliki izin Read pada Administrasi Ujian.');

        $search = trim((string) $request->query('search', ''));
        $searchQ = trim((string) $request->query('q', ''));
        $effectiveSearch = $searchQ !== '' ? $searchQ : $search;
        $jenis = trim((string) $request->query('jenis', ''));
        $kelasId = (string) $request->query('kelas_id', '');
        $allowedPerPage = [10, 15, 25, 50, 100];
        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 25;
        }

        $ujians = Ujian::query()
            ->with(['mataPelajaran:id,nama', 'guru:id,name', 'kelas:id,nama'])
            ->when($effectiveSearch !== '', function ($q) use ($effectiveSearch) {
                $s = '%'.$effectiveSearch.'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('judul', 'like', $s)
                        ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama', 'like', $s))
                        ->orWhereHas('guru', fn ($g) => $g->where('name', 'like', $s));
                });
            })
            ->when($jenis !== '', fn ($q) => $q->where('kategori_evaluasi', $jenis))
            ->when($kelasId !== '' && ctype_digit($kelasId), fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', (int) $kelasId)))
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $jenisOptions = Ujian::query()
            ->whereNotNull('kategori_evaluasi')
            ->where('kategori_evaluasi', '!=', '')
            ->distinct()
            ->orderBy('kategori_evaluasi')
            ->pluck('kategori_evaluasi')
            ->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : (string) $v)
            ->values()
            ->all();

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);

        return view('portal.sekretaris.index', [
            'portalTitle' => 'Sekretaris Akademik',
            'portalSubtitle' => $user->name.' • Administrasi Ujian & Rekap Nilai ('.$kelasList->count().' Kelas)',
            'navLinks' => [
                ['label' => 'Administrasi Ujian', 'url' => route('sekretaris.index'), 'active' => true],
                ['label' => 'Kartu Peserta', 'url' => route('sekretaris.kartu-peserta'), 'active' => false],
                ['label' => 'Nilai Murni', 'url' => route('sekretaris.rekap-murni'), 'active' => false],
                ['label' => 'Leger Rapor', 'url' => route('sekretaris.leger-rapor'), 'active' => false],
                ['label' => 'Rapor Sem 1-6', 'url' => route('sekretaris.rekap-semester'), 'active' => false],
                ['label' => 'Nilai Ijazah & SKL', 'url' => route('sekretaris.nilai-ijazah'), 'active' => false],
                ['label' => 'Rapor Karakter', 'url' => route('sekretaris.rapor-karakter'), 'active' => false],
            ],
            'ujians' => $ujians,
            'jenisOptions' => $jenisOptions,
            'kelasList' => $kelasList,
            'filters' => [
                'search' => $search,
                'jenis' => $jenis,
                'kelas_id' => $kelasId,
            ],
        ]);
    }
}
