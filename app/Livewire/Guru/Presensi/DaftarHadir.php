<?php

namespace App\Livewire\Guru\Presensi;

use App\Models\AbsensiDetail;
use App\Models\AbsensiSesi;
use App\Models\CbtSetting;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

#[Layout('layouts.guru')]
#[Title('Daftar Hadir Peserta Didik - CBT Guru')]
class DaftarHadir extends Component
{
    public string $activeTab = 'input'; // input | rekap

    public string $search = '';

    public ?int $kelasId = null;

    public ?int $mapelId = null;

    public string $tanggal = '';

    public string $jamKe = '';

    public ?int $pertemuanKe = null;

    public string $catatan = '';

    public ?int $editingSesiId = null;

    /** @var array<int, array{status: string, keterangan: string}> */
    public array $rows = [];

    public string $rekapBulan = '';

    public string $tempatTtd = '';

    public string $tanggalTtd = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('daftar_hadir_mapel', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Daftar Hadir Mapel.');

        $this->tanggal = now()->format('Y-m-d');
        $this->rekapBulan = now()->format('Y-m');
        $this->tanggalTtd = now()->format('Y-m-d');

        $defaultTempatTtd = trim((string) (CbtSetting::get('school_tempat_ttd', '') ?: CbtSetting::get('school_kabupaten', '')));
        if ($defaultTempatTtd !== '') {
            $this->tempatTtd = $defaultTempatTtd;
        } else {
            $address = trim((string) CbtSetting::get('school_address', ''));
            $parts = array_values(array_filter(array_map('trim', explode(',', $address))));
            $this->tempatTtd = $parts !== [] ? end($parts) : '';
        }

        $user = Auth::user();
        $firstAssignment = GuruMapel::where('guru_id', $user->id)->first();
        if ($firstAssignment) {
            $this->kelasId = (int) $firstAssignment->kelas_id;
            $this->mapelId = (int) $firstAssignment->mata_pelajaran_id;
        } else {
            $this->kelasId = Kelas::orderBy('tingkat')->orderBy('nama')->value('id');
            $this->mapelId = MataPelajaran::where('is_active', true)->orderBy('nama')->value('id');
        }

        $this->loadStudentsForSession();
    }

    public function updatedKelasId(): void
    {
        $this->loadStudentsForSession();
    }

    public function updatedMapelId(): void
    {
        $this->loadStudentsForSession();
    }

    public function updatedTanggal(): void
    {
        $this->loadStudentsForSession();
    }

    public function updatedJamKe(): void
    {
        $this->loadStudentsForSession();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['input', 'rekap'], true) ? $tab : 'input';
    }

    public function loadStudentsForSession(): void
    {
        $this->rows = [];
        $this->editingSesiId = null;
        $this->catatan = '';
        $this->pertemuanKe = null;

        if (! $this->kelasId || ! $this->mapelId || ! $this->tanggal) {
            return;
        }

        $existingSesi = AbsensiSesi::with('details')
            ->where('guru_id', Auth::id())
            ->where('kelas_id', $this->kelasId)
            ->where('mata_pelajaran_id', $this->mapelId)
            ->whereDate('tanggal', $this->tanggal)
            ->when(trim($this->jamKe) !== '', fn ($q) => $q->where('jam_ke', trim($this->jamKe)), fn ($q) => $q->where(fn ($sub) => $sub->whereNull('jam_ke')->orWhere('jam_ke', '')))
            ->first();

        $existingMap = [];
        if ($existingSesi) {
            $this->editingSesiId = $existingSesi->id;
            $this->pertemuanKe = $existingSesi->pertemuan_ke;
            $this->catatan = (string) ($existingSesi->catatan ?? '');
            foreach ($existingSesi->details as $d) {
                $existingMap[(int) $d->siswa_id] = [
                    'status' => in_array($d->status, ['H', 'S', 'I', 'A'], true) ? $d->status : 'H',
                    'keterangan' => (string) ($d->keterangan ?? ''),
                ];
            }
        }

        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->where('kelas_id', $this->kelasId)
            ->orderBy('name')
            ->pluck('id');

        foreach ($students as $sid) {
            $this->rows[(int) $sid] = $existingMap[(int) $sid] ?? [
                'status' => 'H',
                'keterangan' => '',
            ];
        }
    }

    public function setStatus(int $siswaId, string $status): void
    {
        if (! in_array($status, ['H', 'S', 'I', 'A'], true) || ! isset($this->rows[$siswaId])) {
            return;
        }

        $this->rows[$siswaId]['status'] = $status;
    }

    public function markAllPresent(): void
    {
        foreach (array_keys($this->rows) as $sid) {
            $this->rows[$sid]['status'] = 'H';
            $this->rows[$sid]['keterangan'] = '';
        }
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $requiredAction = $this->editingSesiId ? 'update' : 'create';
        abort_unless($user && $user->canModule('daftar_hadir_mapel', $requiredAction), 403, 'Peran Anda tidak memiliki izin menyimpan Daftar Hadir Mapel.');
        $this->validate([
            'kelasId' => ['required', 'exists:kelas,id'],
            'mapelId' => ['required', 'exists:mata_pelajaran,id'],
            'tanggal' => ['required', 'date'],
            'jamKe' => ['nullable', 'string', 'max:30'],
            'pertemuanKe' => ['nullable', 'integer', 'min:1', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'kelasId.required' => 'Pilih kelas terlebih dahulu.',
            'mapelId.required' => 'Pilih mata pelajaran terlebih dahulu.',
            'tanggal.required' => 'Tanggal pertemuan wajib diisi.',
        ]);

        $guruId = (int) Auth::id();
        $jamKeNormalized = trim($this->jamKe) !== '' ? trim($this->jamKe) : null;

        $sesi = DB::transaction(function () use ($guruId, $jamKeNormalized): AbsensiSesi {
            $sesi = $this->editingSesiId
                ? AbsensiSesi::where('guru_id', $guruId)->findOrFail($this->editingSesiId)
                : new AbsensiSesi;

            $sesi->fill([
                'guru_id' => $guruId,
                'kelas_id' => $this->kelasId,
                'mata_pelajaran_id' => $this->mapelId,
                'tanggal' => $this->tanggal,
                'jam_ke' => $jamKeNormalized,
                'pertemuan_ke' => $this->pertemuanKe,
                'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
            ]);
            $sesi->save();

            foreach ($this->rows as $siswaId => $entry) {
                $status = in_array($entry['status'] ?? 'H', ['H', 'S', 'I', 'A'], true) ? $entry['status'] : 'H';
                AbsensiDetail::updateOrCreate(
                    [
                        'absensi_sesi_id' => $sesi->id,
                        'siswa_id' => (int) $siswaId,
                    ],
                    [
                        'status' => $status,
                        'keterangan' => trim((string) ($entry['keterangan'] ?? '')) ?: null,
                    ]
                );
            }

            return $sesi;
        });

        $this->editingSesiId = $sesi->id;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Daftar Hadir Tersimpan!',
            'message' => 'Data kehadiran siswa berhasil disimpan untuk tanggal '.Carbon::parse($this->tanggal)->format('d/m/Y').'.',
        ]);
    }

    public function deleteSesi(int $sesiId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('daftar_hadir_mapel', 'delete'), 403, 'Peran Anda tidak memiliki izin menghapus Daftar Hadir Mapel.');
        $sesi = AbsensiSesi::where('guru_id', Auth::id())->findOrFail($sesiId);
        $sesi->delete();

        if ($this->editingSesiId === $sesiId) {
            $this->loadStudentsForSession();
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Sesi Dihapus',
            'message' => 'Data sesi daftar hadir telah dihapus.',
        ]);
    }

    public function exportExcel()
    {
        $user = Auth::user();
        $bulanDate = Carbon::createFromFormat('Y-m', $this->rekapBulan ?: now()->format('Y-m'))->startOfMonth();
        $selectedKelas = $this->kelasId ? Kelas::find($this->kelasId) : null;
        $selectedMapel = $this->mapelId ? MataPelajaran::find($this->mapelId) : null;

        $search = trim($this->search);
        $students = $this->kelasId
            ? User::where('role', 'siswa')
                ->where('is_active', true)
                ->where('kelas_id', $this->kelasId)
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->get(['id', 'name', 'nis', 'nomor_induk', 'jenis_kelamin'])
            : collect();

        $sessions = ($this->kelasId && $this->mapelId)
            ? AbsensiSesi::with('details')
                ->where('guru_id', $user->id)
                ->where('kelas_id', $this->kelasId)
                ->where('mata_pelajaran_id', $this->mapelId)
                ->whereBetween('tanggal', [$bulanDate->copy()->startOfMonth()->toDateString(), $bulanDate->copy()->endOfMonth()->toDateString()])
                ->orderBy('tanggal')
                ->orderBy('id')
                ->take(39)
                ->get()
            : collect();

        $matrix = [];
        foreach ($sessions as $s) {
            foreach ($s->details as $d) {
                $matrix[(int) $d->siswa_id][$s->id] = $d->status;
            }
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DADIR');

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_FOLIO)
            ->setFitToWidth(1)
            ->setFitToHeight($students->count() <= 30 ? 1 : 0)
            ->setHorizontalCentered(true);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.35)->setRight(0.35);

        $schoolName = (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $semester = (string) CbtSetting::get('semester', 'Ganjil');
        $academicYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $headmaster = (string) CbtSetting::get('headmaster_name', '');
        $headmasterNip = (string) CbtSetting::get('headmaster_nip', '');
        $tempat = trim($this->tempatTtd);
        $tglTtdFormatted = Carbon::parse($this->tanggalTtd ?: now()->format('Y-m-d'))->translatedFormat('d F Y');
        $tempatTanggal = $tempat !== '' ? "{$tempat}, {$tglTtdFormatted}" : $tglTtdFormatted;

        // Judul & Header Identitas persis format DADIR
        $sheet->mergeCells('A1:AT1');
        $sheet->setCellValue('A1', 'DAFTAR HADIR PESERTA DIDIK');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(10.5);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'NAMA SEKOLAH');
        $sheet->setCellValue('E2', ': '.$schoolName);
        $sheet->setCellValue('AC2', 'KELAS');
        $sheet->setCellValue('AK2', ': '.($selectedKelas->nama ?? '-'));

        $sheet->setCellValue('A3', 'MATA PELAJARAN');
        $sheet->setCellValue('E3', ': '.($selectedMapel->nama ?? '-'));
        $sheet->setCellValue('AC3', 'SEM / TH PELAJARAN');
        $sheet->setCellValue('AK3', ': '.$semester.' / '.$academicYear.' ('.$bulanDate->translatedFormat('F Y').')');
        $sheet->getStyle('A2:AT3')->getFont()->setBold(true)->setSize(7.5);

        // Header Tabel (E4:AQ4 = 39 kolom tanggal, AR4:AT4 = KET/JUMLAH S I A)
        $sheet->mergeCells('A4:A5')->setCellValue('A4', 'NO');
        $sheet->mergeCells('B4:B5')->setCellValue('B4', 'NAMA PESERTA DIDIK');
        $sheet->mergeCells('C4:C5')->setCellValue('C4', 'NIS');
        $sheet->mergeCells('D4:D5')->setCellValue('D4', 'JK');
        $sheet->mergeCells('E4:AQ4')->setCellValue('E4', 'TANGGAL, BULAN, TAHUN');
        $sheet->mergeCells('AR4:AT4')->setCellValue('AR4', 'KET/JUMLAH');
        $sheet->setCellValue('AR5', 'S');
        $sheet->setCellValue('AS5', 'I');
        $sheet->setCellValue('AT5', 'A');

        foreach ($sessions->values() as $idx => $s) {
            $col = Coordinate::stringFromColumnIndex(5 + $idx);
            $sheet->setCellValue($col.'5', $s->tanggal->format("d\nm"));
            $sheet->getStyle($col.'5')->getAlignment()->setWrapText(true);
        }

        // Isi Siswa
        $rowNum = 6;
        foreach ($students->values() as $i => $student) {
            $sheet->setCellValue('A'.$rowNum, $i + 1);
            $sheet->setCellValue('B'.$rowNum, $student->name);
            $sheet->setCellValue('C'.$rowNum, $student->nis ?: ($student->nomor_induk ?: '-'));
            $sheet->setCellValue('D'.$rowNum, $student->jenis_kelamin ?? '-');

            foreach ($sessions->values() as $idx => $s) {
                $col = Coordinate::stringFromColumnIndex(5 + $idx);
                $code = $matrix[(int) $student->id][$s->id] ?? '';
                $sheet->setCellValue($col.$rowNum, $code === 'H' ? '.' : $code);
            }

            $sheet->setCellValue('AR'.$rowNum, "=COUNTIF(E{$rowNum}:AQ{$rowNum},\"S\")");
            $sheet->setCellValue('AS'.$rowNum, "=COUNTIF(E{$rowNum}:AQ{$rowNum},\"I\")");
            $sheet->setCellValue('AT'.$rowNum, "=COUNTIF(E{$rowNum}:AQ{$rowNum},\"A\")");
            $rowNum++;
        }

        $lastRow = max(6, $rowNum - 1);
        $sheet->getStyle("A4:AT{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A4:AT{$lastRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C6:AT{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B6:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(16);
        $sheet->getRowDimension(3)->setRowHeight(16);
        $sheet->getRowDimension(4)->setRowHeight(16);
        $sheet->getRowDimension(5)->setRowHeight(22);
        for ($r = 6; $r <= $lastRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(16);
        }
        $sheet->getStyle('A4:AT5')->getFont()->setBold(true)->setSize(6);
        $sheet->getStyle("A6:AT{$lastRow}")->getFont()->setSize(6.5);
        $sheet->getStyle('A4:AT5')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A4:AT5')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F1F5F9');

        $sheet->getColumnDimension('A')->setWidth(4.5);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(11);
        $sheet->getColumnDimension('D')->setWidth(4.5);
        for ($c = 5; $c <= 43; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($col)->setWidth(4.2);
        }
        $sheet->getColumnDimension('AR')->setWidth(4.5);
        $sheet->getColumnDimension('AS')->setWidth(4.5);
        $sheet->getColumnDimension('AT')->setWidth(4.5);

        // Blok Tanda Tangan Presisi (sejajar kiri & kanan)
        $sigRow = $lastRow + 2;
        $sheet->mergeCells("B{$sigRow}:M{$sigRow}")->setCellValue('B'.$sigRow, 'Mengetahui,');
        $sheet->mergeCells('B'.($sigRow + 1).':M'.($sigRow + 1))->setCellValue('B'.($sigRow + 1), 'Kepala Sekolah');
        $sheet->mergeCells('B'.($sigRow + 4).':M'.($sigRow + 4))->setCellValue('B'.($sigRow + 4), $headmaster ?: '______________________');
        $sheet->mergeCells('B'.($sigRow + 5).':M'.($sigRow + 5))->setCellValue('B'.($sigRow + 5), 'NIP. '.($headmasterNip ?: '-'));
        $sheet->getStyle('B'.($sigRow + 4))->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle("B{$sigRow}:AT".($sigRow + 5))->getFont()->setSize(7.5);

        $sheet->mergeCells("AJ{$sigRow}:AT{$sigRow}")->setCellValue('AJ'.$sigRow, $tempatTanggal);
        $sheet->mergeCells('AJ'.($sigRow + 1).':AT'.($sigRow + 1))->setCellValue('AJ'.($sigRow + 1), 'Guru Mata Pelajaran');
        $sheet->mergeCells('AJ'.($sigRow + 4).':AT'.($sigRow + 4))->setCellValue('AJ'.($sigRow + 4), $user->name);
        $sheet->mergeCells('AJ'.($sigRow + 5).':AT'.($sigRow + 5))->setCellValue('AJ'.($sigRow + 5), 'NIP. '.($user->nomor_induk ?: '-'));
        $sheet->getStyle('AJ'.($sigRow + 4))->getFont()->setBold(true)->setUnderline(true);

        $fileName = 'DADIR_'.str_replace(' ', '_', $selectedKelas->nama ?? 'KELAS').'_'.$bulanDate->format('Y_m').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $isAllAccess = $user->isAdmin() || $user->canAccessAllMapel();

        $assignedPairs = GuruMapel::where('guru_id', $user->id)->get(['kelas_id', 'mata_pelajaran_id']);
        $kelasIds = $assignedPairs->pluck('kelas_id')->unique()->values()->all();
        $mapelIds = $assignedPairs->pluck('mata_pelajaran_id')->unique()->values()->all();

        $kelasList = ($isAllAccess || empty($kelasIds))
            ? Kelas::orderBy('tingkat')->orderBy('nama')->get()
            : Kelas::whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama')->get();

        $mapelList = ($isAllAccess || empty($mapelIds))
            ? MataPelajaran::where('is_active', true)->orderBy('nama')->get()
            : MataPelajaran::where('is_active', true)->whereIn('id', $mapelIds)->orderBy('nama')->get();

        $search = trim($this->search);
        $students = $this->kelasId
            ? User::where('role', 'siswa')
                ->where('is_active', true)
                ->where('kelas_id', $this->kelasId)
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->get(['id', 'name', 'nis', 'nomor_induk', 'jenis_kelamin'])
            : collect();

        $counts = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        foreach ($this->rows as $entry) {
            $st = $entry['status'] ?? 'H';
            if (isset($counts[$st])) {
                $counts[$st]++;
            }
        }

        // Data Rekap Matriks DADIR per bulan
        $rekapSessions = collect();
        $rekapMatrix = [];
        $bulanDate = Carbon::createFromFormat('Y-m', $this->rekapBulan ?: now()->format('Y-m'))->startOfMonth();

        if ($this->kelasId && $this->mapelId) {
            $rekapSessions = AbsensiSesi::with('details')
                ->where('guru_id', $user->id)
                ->where('kelas_id', $this->kelasId)
                ->where('mata_pelajaran_id', $this->mapelId)
                ->whereBetween('tanggal', [$bulanDate->copy()->startOfMonth()->toDateString(), $bulanDate->copy()->endOfMonth()->toDateString()])
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            foreach ($rekapSessions as $s) {
                foreach ($s->details as $d) {
                    $rekapMatrix[(int) $d->siswa_id][$s->id] = $d->status;
                }
            }
        }

        $selectedKelas = $kelasList->firstWhere('id', $this->kelasId);
        $selectedMapel = $mapelList->firstWhere('id', $this->mapelId);

        $holidayService = app(IndonesianHolidayService::class);
        $selectedHoliday = $this->tanggal ? $holidayService->getHolidayName($this->tanggal) : null;
        $sessionHolidays = [];
        foreach ($rekapSessions as $s) {
            $hName = $holidayService->getHolidayName($s->tanggal);
            if ($hName !== null) {
                $sessionHolidays[$s->id] = $hName;
            }
        }

        $holidayService = app(IndonesianHolidayService::class);
        $selectedHoliday = $this->tanggal ? $holidayService->getHolidayName($this->tanggal) : null;
        $sessionHolidays = [];
        foreach ($rekapSessions as $s) {
            $hName = $holidayService->getHolidayName($s->tanggal);
            if ($hName !== null) {
                $sessionHolidays[$s->id] = $hName;
            }
        }

        $schoolMeta = [
            'header_pemerintah' => (string) CbtSetting::get('school_header_pemerintah', ''),
            'header_dinas' => (string) CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN'),
            'name' => (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan'),
            'aksara_jawa' => (string) CbtSetting::get('school_aksara_jawa', ''),
            'address' => (string) CbtSetting::get('school_address', ''),
            'phone' => (string) CbtSetting::get('school_phone', ''),
            'fax' => (string) CbtSetting::get('school_fax', ''),
            'email' => (string) CbtSetting::get('school_email', ''),
            'website' => (string) CbtSetting::get('school_website', ''),
            'academic_year' => (string) CbtSetting::get('academic_year', '2026/2027'),
            'semester' => (string) CbtSetting::get('semester', 'Ganjil'),
            'headmaster_name' => (string) CbtSetting::get('headmaster_name', ''),
            'headmaster_nip' => (string) CbtSetting::get('headmaster_nip', ''),
            'school_logo' => (string) CbtSetting::get('school_logo', ''),
            'dinas_logo' => (string) CbtSetting::get('dinas_logo', ''),
        ];

        return view('livewire.guru.presensi.daftar-hadir', compact(
            'kelasList',
            'mapelList',
            'students',
            'counts',
            'rekapSessions',
            'rekapMatrix',
            'bulanDate',
            'selectedKelas',
            'selectedMapel',
            'selectedHoliday',
            'sessionHolidays',
            'schoolMeta'
        ));
    }
}
