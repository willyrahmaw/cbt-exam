<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\RekapNilaiExportController;
use App\Http\Controllers\Admin\ServerMonitorController;
use App\Http\Controllers\Admin\UserTemplateController;
use App\Http\Controllers\Api\LoadTestController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\Evoting\KartuPemilihController;
use App\Http\Controllers\Evoting\ResultController;
use App\Http\Controllers\Evoting\VotingPortalController;
use App\Http\Controllers\Guru\BkSuratController;
use App\Http\Controllers\Guru\NilaiExportController;
use App\Http\Controllers\Guru\SoalExportController;
use App\Http\Controllers\Portal\AcademicPortalController;
use App\Http\Controllers\Portal\BukuPoinController;
use App\Http\Controllers\Portal\ExecutivePortalController;
use App\Http\Controllers\Portal\GradeLockController;
use App\Http\Controllers\Portal\KesiswaanAndAbsenController;
use App\Http\Controllers\Portal\PrestasiFlyerController;
use App\Http\Controllers\Portal\SekretarisController;
use App\Http\Controllers\Portal\SemesterArchiveController;
use App\Http\Controllers\Print\DokumenUjianController;
use App\Http\Controllers\Print\KartuPesertaController;
use App\Http\Controllers\Siswa\ExamRoomController;
use App\Http\Controllers\Siswa\RiwayatNilaiExportController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Livewire\Admin\Akademik\SinkronNilai;
use App\Livewire\Admin\AuditLogs\Index as AdminAuditLogsIndex;
use App\Livewire\Admin\Cetak\KartuPeserta as AdminCetakKartuPeserta;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\GuruMapel\Index as GuruMapelIndex;
use App\Livewire\Admin\HakAkses\Index as AdminHakAksesIndex;
use App\Livewire\Admin\HariLibur\Index as AdminHariLiburIndex;
use App\Livewire\Admin\JadwalPiket\Index as AdminJadwalPiketIndex;
use App\Livewire\Admin\Kelas\Index as KelasIndex;
use App\Livewire\Admin\KriteriaKarakter\Index as AdminKriteriaKarakterIndex;
use App\Livewire\Admin\Mapel\Index as MapelIndex;
use App\Livewire\Admin\MasterPoin\Index as AdminMasterPoinIndex;
use App\Livewire\Admin\Monitoring\Index as AdminMonitoringIndex;
use App\Livewire\Admin\Mulok\Index as MulokIndex;
use App\Livewire\Admin\NaikKelas\Index as NaikKelasIndex;
use App\Livewire\Admin\Rekap\Index as AdminRekapIndex;
use App\Livewire\Admin\RuangUjian\Index as RuangUjianIndex;
use App\Livewire\Admin\Settings\Index as AdminSettingsIndex;
use App\Livewire\Admin\TahunPelajaran\Index as AdminTahunPelajaranIndex;
use App\Livewire\Admin\TampilanLogin\Index as AdminTampilanLoginIndex;
use App\Livewire\Admin\TemaWarna\Index as AdminTemaWarnaIndex;
use App\Livewire\Admin\Ujian\Editor as AdminUjianEditor;
use App\Livewire\Admin\Ujian\Index as AdminUjianIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Evoting\Panitia\Index;
use App\Livewire\Guru\Bk\Index as GuruBkIndex;
use App\Livewire\Guru\BukuPoin\Index as GuruBukuPoinIndex;
use App\Livewire\Guru\Cetak\KartuPeserta as GuruCetakKartuPeserta;
use App\Livewire\Guru\Dashboard as GuruDashboard;
use App\Livewire\Guru\Penilaian\AnalisisSoal;
use App\Livewire\Guru\Penilaian\BukuNilai;
use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Livewire\Guru\Penilaian\KoreksiList;
use App\Livewire\Guru\Penilaian\Rekap as PenilaianRekap;
use App\Livewire\Guru\Piket\AbsenHarian as GuruPiketAbsenHarian;
use App\Livewire\Guru\Presensi\AgendaHarian as GuruAgendaHarian;
use App\Livewire\Guru\Presensi\DaftarHadir as GuruDaftarHadir;
use App\Livewire\Guru\Prestasi\Index as PrestasiIndex;
use App\Livewire\Guru\Soal\Editor as SoalEditor;
use App\Livewire\Guru\Soal\Index as SoalIndex;
use App\Livewire\Guru\Soal\PaketDetail as SoalPaketDetail;
use App\Livewire\Guru\Ujian\Editor as UjianEditor;
use App\Livewire\Guru\Ujian\Index as UjianIndex;
use App\Livewire\Guru\Ujian\Monitoring as UjianMonitoring;
use App\Livewire\Pengawas\Dashboard as PengawasDashboard;
use App\Livewire\Pengawas\KartuPeserta as PengawasKartuPeserta;
use App\Livewire\Pengawas\Monitoring as PengawasMonitoring;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Siswa\Dashboard as SiswaDashboard;
use App\Livewire\Siswa\Nilai\Index as SiswaNilaiIndex;
use App\Livewire\Siswa\TataTertib as SiswaTataTertib;
use App\Livewire\Siswa\Ujian\Index as SiswaUjianIndex;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

// Akses Panduan Pengguna & Tangkapan Layar Sistem
Route::get('/docs/{path?}', [DocsController::class, 'showDocs'])->where('path', '.*')->name('docs');
Route::get('/screenshots/{path?}', [DocsController::class, 'showScreenshots'])->where('path', '.*')->name('screenshots');

// Fallback jika browser memuat aset panduan & screenshot secara langsung tanpa prefiks
Route::get('/assets/{path}', [DocsController::class, 'showDocsAsset'])->where('path', '.*');
Route::get('/desktop/{path}', [DocsController::class, 'showScreenshotAssetDesktop'])->where('path', '.*');
Route::get('/mobile/{path}', [DocsController::class, 'showScreenshotAssetMobile'])->where('path', '.*');

// Redirect root ke halaman login atau dashboard
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Autentikasi Tamu (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

// Logout ditempatkan di luar middleware('auth') agar sesi setengah kedaluwarsa tidak memicu url.intended lama
Route::post('/logout', function (Request $request) {
    $guard = Auth::guard('web');
    $guard->logout();
    if ($guard instanceof SessionGuard) {
        Cookie::queue(Cookie::forget($guard->getRecallerName()));
    }
    $request->session()->flush();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
        ->header('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
})->name('logout');

Route::get('/logout', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Route bersama setelah login
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        /** @var User $user */
        $user = Auth::user();

        return redirect()->to($user->dashboardUrl());
    })->name('dashboard');

    Route::get('/profile', ProfileIndex::class)->name('profile');
});

// Area Administrator
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
    Route::get('/profile', ProfileIndex::class)->name('profile');
    Route::get('/users', UsersIndex::class)->name('users');
    Route::get('/users/template', [UserTemplateController::class, 'downloadTemplate'])->name('users.template');
    Route::get('/kelas', KelasIndex::class)->name('kelas');
    Route::get('/ruang-ujian', RuangUjianIndex::class)->name('ruang-ujian');
    Route::get('/naik-kelas', NaikKelasIndex::class)->name('naik-kelas');
    Route::get('/mapel', MapelIndex::class)->name('mapel');
    Route::get('/muatan-lokal', MulokIndex::class)->name('mulok');
    Route::get('/guru-mapel', GuruMapelIndex::class)->name('guru-mapel');
    Route::get('/ujian', AdminUjianIndex::class)->name('ujian.index');
    Route::get('/ujian/create', AdminUjianEditor::class)->name('ujian.create');
    Route::get('/ujian/{ujian}/edit', AdminUjianEditor::class)->name('ujian.edit');
    Route::get('/monitoring', AdminMonitoringIndex::class)->name('monitoring');
    Route::get('/rekap', AdminRekapIndex::class)->name('rekap');
    Route::get('/rekap/export/pdf', [RekapNilaiExportController::class, 'exportPdf'])->name('rekap.export-pdf')->middleware('throttle:exports');
    Route::get('/rekap/export/excel', [RekapNilaiExportController::class, 'exportExcel'])->name('rekap.export-excel')->middleware('throttle:exports');
    Route::get('/rekap/export/package', [RekapNilaiExportController::class, 'exportPackage'])->name('rekap.export-package')->middleware('throttle:exports');
    Route::get('/rekap/siswa/{siswa}/pdf', [RekapNilaiExportController::class, 'exportSiswaPdf'])->name('rekap.siswa-pdf')->middleware('throttle:exports');
    Route::get('/cetak/kartu-peserta', AdminCetakKartuPeserta::class)->name('cetak.kartu-peserta');
    Route::get('/cetak/kartu-peserta/print', [KartuPesertaController::class, 'printView'])->name('cetak.kartu-peserta.print');
    Route::get('/ujian/{ujian}/cetak-soal', [DokumenUjianController::class, 'cetakSoal'])->name('ujian.cetak-soal');
    Route::get('/ujian/{ujian}/cetak-berita-acara', [DokumenUjianController::class, 'beritaAcara'])->name('ujian.cetak-berita-acara');
    Route::get('/ujian/{ujian}/cetak-daftar-hadir', [DokumenUjianController::class, 'daftarHadir'])->name('ujian.cetak-daftar-hadir');
    Route::get('/settings', AdminSettingsIndex::class)->name('settings');
    Route::get('/tahun-pelajaran', AdminTahunPelajaranIndex::class)->name('tahun-pelajaran');
    Route::get('/tampilan-login', AdminTampilanLoginIndex::class)->name('tampilan-login');
    Route::get('/tema-warna', AdminTemaWarnaIndex::class)->name('tema-warna');
    Route::get('/hak-akses', AdminHakAksesIndex::class)->name('hak-akses');
    Route::get('/kriteria-karakter', AdminKriteriaKarakterIndex::class)->name('kriteria-karakter');
    Route::get('/hari-libur', AdminHariLiburIndex::class)->name('hari-libur');
    Route::get('/jadwal-piket', AdminJadwalPiketIndex::class)->name('jadwal-piket');
    Route::get('/piket', GuruPiketAbsenHarian::class)->name('piket');
    Route::get('/master-poin', AdminMasterPoinIndex::class)->name('master-poin');
    Route::get('/buku-poin', [BukuPoinController::class, 'index'])->name('buku-poin');
    Route::get('/buku-poin/input', GuruBukuPoinIndex::class)->name('buku-poin.input');
    Route::get('/buku-poin/export', [BukuPoinController::class, 'exportExcel'])->name('buku-poin.export');
    Route::delete('/buku-poin/{catatanPoin}', [BukuPoinController::class, 'destroy'])->name('buku-poin.destroy');
    Route::get('/prestasi', PrestasiIndex::class)->name('prestasi');
    Route::get('/prestasi/cetak-buku', [PrestasiFlyerController::class, 'cetakBuku'])->name('prestasi.cetak-buku');
    Route::get('/prestasi/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer.manual');
    Route::get('/prestasi/flyer/batch', [PrestasiFlyerController::class, 'batch'])->name('prestasi.flyer.batch');
    Route::post('/prestasi/flyer/batch-zip', [PrestasiFlyerController::class, 'downloadBatchZip'])->name('prestasi.flyer.batch-zip');
    Route::post('/prestasi/flyer/presets', [PrestasiFlyerController::class, 'storePreset'])->name('prestasi.flyer.presets.store');
    Route::delete('/prestasi/flyer/presets/{presetKey}', [PrestasiFlyerController::class, 'destroyPreset'])->name('prestasi.flyer.presets.destroy');
    Route::get('/prestasi/{prestasi}/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer');
    Route::get('/audit-logs', AdminAuditLogsIndex::class)->name('audit-logs');
    Route::get('/backup', [BackupController::class, 'index'])->name('backup');
    Route::post('/backup', [BackupController::class, 'store'])->name('backup.store');
    Route::get('/backup/{filename}/download', [BackupController::class, 'download'])->name('backup.download');
    Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
    Route::post('/backup/upload-restore', [BackupController::class, 'uploadRestore'])->name('backup.upload-restore');
    Route::delete('/backup/{filename}', [BackupController::class, 'destroy'])->name('backup.destroy');
    Route::get('/server-monitor', [ServerMonitorController::class, 'index'])->name('server-monitor');
    Route::get('/server-monitor/stats', [ServerMonitorController::class, 'stats'])->name('server-monitor.stats');
    Route::post('/server-monitor/action', [ServerMonitorController::class, 'action'])->name('server-monitor.action');

    // Dokumentasi Teknis Khusus Admin (tidak terbuka di folder public/)
    Route::get('/dokumentasi/instalasi', function () {
        $path = base_path('docs-instalasi/index.html');
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'text/html; charset=UTF-8']);
    })->name('docs.instalasi');
    Route::get('/dokumentasi/srs', function () {
        $path = base_path('docs-srs/index.html');
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'text/html; charset=UTF-8']);
    })->name('docs.srs');
});

// Area Guru
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', GuruDashboard::class)->name('dashboard');
    Route::get('/profile', ProfileIndex::class)->name('profile');
    Route::get('/cetak/kartu-peserta', GuruCetakKartuPeserta::class)->name('cetak.kartu-peserta');
    Route::get('/cetak/kartu-peserta/print', [KartuPesertaController::class, 'printView'])->name('cetak.kartu-peserta.print');
    Route::get('/soal', SoalIndex::class)->name('soal.index');
    Route::get('/soal/paket/{kategoriSoal}', SoalPaketDetail::class)->name('soal.paket');
    Route::get('/soal/create', SoalEditor::class)->name('soal.create');
    Route::get('/soal/{soal}/edit', SoalEditor::class)->name('soal.edit');
    Route::get('/soal/template', [SoalExportController::class, 'downloadTemplate'])->name('soal.template');
    Route::get('/soal/word-template', [SoalExportController::class, 'downloadWordTemplate'])->name('soal.word-template');
    Route::get('/soal/export', [SoalExportController::class, 'export'])->name('soal.export');
    Route::get('/ujian', UjianIndex::class)->name('ujian.index');
    Route::get('/ujian/create', UjianEditor::class)->name('ujian.create');
    Route::get('/ujian/{ujian}/edit', UjianEditor::class)->name('ujian.edit');
    Route::get('/ujian/{ujian}/monitoring', UjianMonitoring::class)->name('ujian.monitoring');
    Route::get('/ujian/{ujian}/cetak-soal', [DokumenUjianController::class, 'cetakSoal'])->name('ujian.cetak-soal');
    Route::get('/ujian/{ujian}/cetak-berita-acara', [DokumenUjianController::class, 'beritaAcara'])->name('ujian.cetak-berita-acara');
    Route::get('/ujian/{ujian}/cetak-daftar-hadir', [DokumenUjianController::class, 'daftarHadir'])->name('ujian.cetak-daftar-hadir');
    Route::get('/koreksi', KoreksiList::class)->name('penilaian.koreksi-list');
    Route::get('/koreksi/{attempt}', KoreksiAttempt::class)->name('penilaian.koreksi');
    Route::get('/nilai', PenilaianRekap::class)->name('penilaian.rekap');
    Route::get('/nilai/{ujian}/export', [NilaiExportController::class, 'export'])->name('penilaian.export')->middleware('throttle:exports');
    Route::get('/nilai/{ujian}/export-pdf', [NilaiExportController::class, 'exportPdf'])->name('penilaian.export-pdf')->middleware('throttle:exports');
    Route::get('/analisis-soal', AnalisisSoal::class)->name('penilaian.analisis');
    Route::get('/analisis-soal/{ujian}/export', [NilaiExportController::class, 'exportAnalisis'])->name('penilaian.analisis.export')->middleware('throttle:exports');
    Route::get('/buku-nilai', BukuNilai::class)->name('penilaian.buku-nilai');
    Route::get('/buku-nilai/{gradebook}/export-ebantu', [NilaiExportController::class, 'exportEbantu'])->name('penilaian.buku-nilai.export-ebantu')->middleware('throttle:exports');
    Route::get('/buku-nilai/{gradebook}/export-erapor', [NilaiExportController::class, 'exportErapor'])->name('penilaian.buku-nilai.export-erapor')->middleware('throttle:exports');
    Route::get('/buku-nilai/{gradebook}/export-template', [NilaiExportController::class, 'exportImportTemplate'])->name('penilaian.buku-nilai.export-template')->middleware('throttle:exports');
    Route::get('/daftar-hadir', GuruDaftarHadir::class)->name('presensi.daftar-hadir');
    Route::get('/agenda-harian', GuruAgendaHarian::class)->name('presensi.agenda-harian');
    Route::get('/rekap-absen', [KesiswaanAndAbsenController::class, 'rekapAbsen'])->name('rekap-absen');
    Route::get('/export-absen', [KesiswaanAndAbsenController::class, 'exportAbsenCsv'])->name('export-absen');
    Route::get('/bk', GuruBkIndex::class)->name('bk');
    Route::get('/buku-poin', GuruBukuPoinIndex::class)->name('buku-poin');
    Route::get('/prestasi', PrestasiIndex::class)->name('prestasi');
    Route::get('/prestasi/cetak-buku', [PrestasiFlyerController::class, 'cetakBuku'])->name('prestasi.cetak-buku');
    Route::get('/prestasi/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer.manual');
    Route::get('/prestasi/flyer/batch', [PrestasiFlyerController::class, 'batch'])->name('prestasi.flyer.batch');
    Route::post('/prestasi/flyer/batch-zip', [PrestasiFlyerController::class, 'downloadBatchZip'])->name('prestasi.flyer.batch-zip');
    Route::post('/prestasi/flyer/presets', [PrestasiFlyerController::class, 'storePreset'])->name('prestasi.flyer.presets.store');
    Route::delete('/prestasi/flyer/presets/{presetKey}', [PrestasiFlyerController::class, 'destroyPreset'])->name('prestasi.flyer.presets.destroy');
    Route::get('/prestasi/{prestasi}/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer');
    Route::get('/bk/{catatanBk}/surat', [BkSuratController::class, 'show'])->name('bk.surat');
    Route::post('/bk/{catatanBk}/surat', [BkSuratController::class, 'store'])->name('bk.surat.store');
});

// Area Guru Piket Harian (Guru terjadwal piket, Kesiswaan, & Admin)
Route::middleware(['auth', 'role:guru,kesiswaan,admin'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/piket', GuruPiketAbsenHarian::class)->name('piket');
});

// Area Pengawas Ujian (Pengawas & Guru yang ditugaskan mengawas)
Route::middleware(['auth', 'role:pengawas,guru'])->prefix('pengawas')->name('pengawas.')->group(function () {
    Route::get('/dashboard', PengawasDashboard::class)->name('dashboard');
    Route::get('/profile', ProfileIndex::class)->name('profile');
    Route::get('/ujian/{ujian}/monitoring', PengawasMonitoring::class)->name('ujian.monitoring');
    Route::get('/ujian/{ujian}/cetak-berita-acara', [DokumenUjianController::class, 'beritaAcara'])->name('ujian.cetak-berita-acara');
    Route::get('/ujian/{ujian}/cetak-daftar-hadir', [DokumenUjianController::class, 'daftarHadir'])->name('ujian.cetak-daftar-hadir');
    Route::get('/cetak/kartu-peserta', PengawasKartuPeserta::class)->name('cetak.kartu-peserta');
    Route::get('/cetak/kartu-peserta/print', [KartuPesertaController::class, 'printView'])->name('cetak.kartu-peserta.print');
});

// Area Siswa
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', SiswaDashboard::class)->name('dashboard');
    Route::get('/profile', ProfileIndex::class)->name('profile');
    Route::get('/cetak/kartu-peserta/print', [KartuPesertaController::class, 'printSiswaSelf'])->name('cetak.kartu-peserta.print');
    Route::get('/ujian', SiswaUjianIndex::class)->name('ujian.index');
    Route::get('/ujian/{ujian}/konfirmasi', [ExamRoomController::class, 'confirm'])
        ->middleware(HandleInertiaRequests::class)
        ->name('ujian.konfirmasi');
    Route::post('/ujian/{ujian}/api/start', [ExamRoomController::class, 'start'])->name('ujian.api.start');
    Route::get('/ujian/{attempt}/kerjakan', [ExamRoomController::class, 'show'])
        ->middleware(HandleInertiaRequests::class)
        ->name('ujian.kerjakan');
    Route::put('/ujian/{attempt}/api/answer', [ExamRoomController::class, 'saveAnswer'])->name('ujian.api.answer');
    Route::post('/ujian/{attempt}/api/sync', [ExamRoomController::class, 'syncOffline'])->name('ujian.api.sync');
    Route::post('/ujian/{attempt}/api/violation', [ExamRoomController::class, 'recordViolation'])->name('ujian.api.violation');
    Route::post('/ujian/{attempt}/api/activity', [ExamRoomController::class, 'logActivity'])->name('ujian.api.activity');
    Route::get('/ujian/{attempt}/api/announcement', [ExamRoomController::class, 'announcement'])->name('ujian.api.announcement');
    Route::post('/ujian/{attempt}/api/submit', [ExamRoomController::class, 'submit'])->name('ujian.api.submit');
    Route::get('/riwayat-nilai', SiswaNilaiIndex::class)->name('riwayat-nilai.index');
    Route::get('/riwayat-nilai/export/pdf', [RiwayatNilaiExportController::class, 'exportPdf'])->name('riwayat-nilai.export-pdf')->middleware('throttle:exports');
    Route::get('/riwayat-nilai/export/excel', [RiwayatNilaiExportController::class, 'exportExcel'])->name('riwayat-nilai.export-excel')->middleware('throttle:exports');
    Route::get('/tata-tertib', SiswaTataTertib::class)->name('tata-tertib');
});

// Tenant Wali Kelas (khusus kelas perwalian; Nilai Ijazah read-only)
Route::middleware(['auth', 'role:wali_kelas,guru'])->prefix('wali-kelas')->name('wali-kelas.')->group(function () {
    Route::get('/dashboard', [AcademicPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/rekap-murni', [AcademicPortalController::class, 'rekapMurni'])->name('rekap-murni');
    Route::get('/leger-rapor', [AcademicPortalController::class, 'legerRapor'])->name('leger-rapor');
    Route::get('/piagam-ranking', [AcademicPortalController::class, 'piagamRanking'])->name('piagam-ranking');
    Route::get('/piagam-ranking/export-paralel', [AcademicPortalController::class, 'exportParalelExcel'])->name('piagam-ranking.export-paralel');
    Route::get('/export-matrix', [AcademicPortalController::class, 'exportMatrixCsv'])->name('export-matrix');
    Route::get('/rekap-semester', [AcademicPortalController::class, 'rekapSemester'])->name('rekap-semester');
    Route::get('/remedial', [AcademicPortalController::class, 'remedial'])->name('remedial');
    Route::get('/remedial/export', [AcademicPortalController::class, 'exportRemedialExcel'])->name('remedial.export');
    Route::get('/perbandingan-kelas', [AcademicPortalController::class, 'perbandinganKelas'])->name('perbandingan-kelas');
    Route::get('/perbandingan-kelas/export', [AcademicPortalController::class, 'exportPerbandinganKelasExcel'])->name('perbandingan-kelas.export');
    Route::get('/progres-nilai', [AcademicPortalController::class, 'progresNilai'])->name('progres-nilai');
    Route::get('/progres-nilai/export', [AcademicPortalController::class, 'exportProgresNilaiExcel'])->name('progres-nilai.export');
    Route::get('/kunci-nilai', [GradeLockController::class, 'index'])->name('kunci-nilai');
    Route::post('/kunci-nilai/bulk', [GradeLockController::class, 'bulkLock'])->name('kunci-nilai.bulk');
    Route::post('/kunci-nilai/{gradebook}/toggle', [GradeLockController::class, 'toggleLock'])->name('kunci-nilai.toggle');
    Route::get('/export-semester', [AcademicPortalController::class, 'exportSemesterCsv'])->name('export-semester');
    Route::get('/nilai-ijazah', [AcademicPortalController::class, 'nilaiIjazah'])->name('nilai-ijazah');
    Route::get('/export-ijazah', [AcademicPortalController::class, 'exportIjazahCsv'])->name('export-ijazah');
    Route::get('/rapor-karakter', [AcademicPortalController::class, 'raporKarakter'])->name('rapor-karakter');
    Route::get('/arsip-semester/{kelas}/zip', [SemesterArchiveController::class, 'downloadZip'])->name('export-arsip-zip');
    Route::get('/rekap-absen', [KesiswaanAndAbsenController::class, 'rekapAbsen'])->name('rekap-absen');
    Route::get('/export-absen', [KesiswaanAndAbsenController::class, 'exportAbsenCsv'])->name('export-absen');
    Route::get('/buku-poin', [BukuPoinController::class, 'index'])->name('buku-poin');
    Route::get('/buku-poin/input', GuruBukuPoinIndex::class)->name('buku-poin.input');
    Route::get('/buku-poin/export', [BukuPoinController::class, 'exportExcel'])->name('buku-poin.export');
    Route::get('/prestasi', PrestasiIndex::class)->name('prestasi');
    Route::get('/prestasi/cetak-buku', [PrestasiFlyerController::class, 'cetakBuku'])->name('prestasi.cetak-buku');
    Route::get('/prestasi/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer.manual');
    Route::get('/prestasi/flyer/batch', [PrestasiFlyerController::class, 'batch'])->name('prestasi.flyer.batch');
    Route::post('/prestasi/flyer/batch-zip', [PrestasiFlyerController::class, 'downloadBatchZip'])->name('prestasi.flyer.batch-zip');
    Route::post('/prestasi/flyer/presets', [PrestasiFlyerController::class, 'storePreset'])->name('prestasi.flyer.presets.store');
    Route::delete('/prestasi/flyer/presets/{presetKey}', [PrestasiFlyerController::class, 'destroyPreset'])->name('prestasi.flyer.presets.destroy');
    Route::get('/prestasi/{prestasi}/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer');
});

// Tenant Waka Akademik & Kurikulum (akses penuh 21 kelas + edit Nilai Ijazah)
Route::middleware(['auth', 'role:waka_akademik,admin'])->prefix('waka')->name('waka.')->group(function () {
    Route::get('/dashboard', [AcademicPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/rekap-murni', [AcademicPortalController::class, 'rekapMurni'])->name('rekap-murni');
    Route::get('/leger-rapor', [AcademicPortalController::class, 'legerRapor'])->name('leger-rapor');
    Route::get('/piagam-ranking', [AcademicPortalController::class, 'piagamRanking'])->name('piagam-ranking');
    Route::get('/piagam-ranking/export-paralel', [AcademicPortalController::class, 'exportParalelExcel'])->name('piagam-ranking.export-paralel');
    Route::get('/export-matrix', [AcademicPortalController::class, 'exportMatrixCsv'])->name('export-matrix');
    Route::get('/rekap-semester', [AcademicPortalController::class, 'rekapSemester'])->name('rekap-semester');
    Route::get('/remedial', [AcademicPortalController::class, 'remedial'])->name('remedial');
    Route::get('/remedial/export', [AcademicPortalController::class, 'exportRemedialExcel'])->name('remedial.export');
    Route::get('/perbandingan-kelas', [AcademicPortalController::class, 'perbandinganKelas'])->name('perbandingan-kelas');
    Route::get('/perbandingan-kelas/export', [AcademicPortalController::class, 'exportPerbandinganKelasExcel'])->name('perbandingan-kelas.export');
    Route::get('/progres-nilai', [AcademicPortalController::class, 'progresNilai'])->name('progres-nilai');
    Route::get('/progres-nilai/export', [AcademicPortalController::class, 'exportProgresNilaiExcel'])->name('progres-nilai.export');
    Route::get('/kunci-nilai', [GradeLockController::class, 'index'])->name('kunci-nilai');
    Route::post('/kunci-nilai/bulk', [GradeLockController::class, 'bulkLock'])->name('kunci-nilai.bulk');
    Route::post('/kunci-nilai/{gradebook}/toggle', [GradeLockController::class, 'toggleLock'])->name('kunci-nilai.toggle');
    Route::get('/export-semester', [AcademicPortalController::class, 'exportSemesterCsv'])->name('export-semester');
    Route::get('/nilai-ijazah', [AcademicPortalController::class, 'nilaiIjazah'])->name('nilai-ijazah');
    Route::post('/nilai-ijazah/pull-nr', [AcademicPortalController::class, 'pullIjazahNr'])->name('nilai-ijazah.pull-nr');
    Route::post('/nilai-ijazah/nr-mode', [AcademicPortalController::class, 'updateIjazahNrMode'])->name('nilai-ijazah.nr-mode');
    Route::post('/nilai-ijazah/pull-cbt', [AcademicPortalController::class, 'pullIjazahUtCbt'])->name('nilai-ijazah.pull-cbt');
    Route::post('/nilai-ijazah/save', [AcademicPortalController::class, 'saveIjazah'])->name('nilai-ijazah.save');
    Route::get('/nilai-ijazah/template', [AcademicPortalController::class, 'downloadIjazahTemplate'])->name('nilai-ijazah.template');
    Route::post('/nilai-ijazah/import', [AcademicPortalController::class, 'importIjazahExcel'])->name('nilai-ijazah.import');
    Route::get('/nilai-ijazah/cetak-skl', [AcademicPortalController::class, 'cetakSkl'])->name('nilai-ijazah.cetak-skl');
    Route::get('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'sklArchives'])->name('nilai-ijazah.skl-arsip');
    Route::post('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'storeSklArchive'])->name('nilai-ijazah.skl-arsip.store');
    Route::put('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'updateSklArchive'])->name('nilai-ijazah.skl-arsip.update');
    Route::get('/nilai-ijazah/skl-arsip/{sklArchive}/cetak', [AcademicPortalController::class, 'reprintSklArchive'])->name('nilai-ijazah.skl-arsip.cetak');
    Route::delete('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'destroySklArchive'])->name('nilai-ijazah.skl-arsip.destroy');
    Route::get('/export-ijazah', [AcademicPortalController::class, 'exportIjazahCsv'])->name('export-ijazah');
    Route::get('/rapor-karakter', [AcademicPortalController::class, 'raporKarakter'])->name('rapor-karakter');
    Route::get('/arsip-semester/{kelas}/zip', [SemesterArchiveController::class, 'downloadZip'])->name('export-arsip-zip');
    Route::get('/rekap-absen', [KesiswaanAndAbsenController::class, 'rekapAbsen'])->name('rekap-absen');
    Route::get('/export-absen', [KesiswaanAndAbsenController::class, 'exportAbsenCsv'])->name('export-absen');
    Route::get('/buku-poin', [BukuPoinController::class, 'index'])->name('buku-poin');
    Route::get('/buku-poin/input', GuruBukuPoinIndex::class)->name('buku-poin.input');
    Route::get('/buku-poin/export', [BukuPoinController::class, 'exportExcel'])->name('buku-poin.export');
    Route::get('/prestasi', PrestasiIndex::class)->name('prestasi');
    Route::get('/prestasi/cetak-buku', [PrestasiFlyerController::class, 'cetakBuku'])->name('prestasi.cetak-buku');
    Route::get('/prestasi/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer.manual');
    Route::get('/prestasi/flyer/batch', [PrestasiFlyerController::class, 'batch'])->name('prestasi.flyer.batch');
    Route::post('/prestasi/flyer/batch-zip', [PrestasiFlyerController::class, 'downloadBatchZip'])->name('prestasi.flyer.batch-zip');
    Route::post('/prestasi/flyer/presets', [PrestasiFlyerController::class, 'storePreset'])->name('prestasi.flyer.presets.store');
    Route::delete('/prestasi/flyer/presets/{presetKey}', [PrestasiFlyerController::class, 'destroyPreset'])->name('prestasi.flyer.presets.destroy');
    Route::get('/prestasi/{prestasi}/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer');
});

// Nilai & Akademik di dalam Portal Admin (sidebar & layout Admin, akses penuh)
Route::middleware(['auth', 'role:admin'])->prefix('admin/akademik')->name('admin.akademik.')->group(function () {
    Route::get('/buku-nilai', BukuNilai::class)->name('buku-nilai');
    Route::get('/buku-nilai/{gradebook}/export-ebantu', [NilaiExportController::class, 'exportEbantu'])->name('buku-nilai.export-ebantu')->middleware('throttle:exports');
    Route::get('/buku-nilai/{gradebook}/export-erapor', [NilaiExportController::class, 'exportErapor'])->name('buku-nilai.export-erapor')->middleware('throttle:exports');
    Route::get('/buku-nilai/{gradebook}/export-template', [NilaiExportController::class, 'exportImportTemplate'])->name('buku-nilai.export-template')->middleware('throttle:exports');
    Route::get('/sinkron-nilai', SinkronNilai::class)->name('sinkron-nilai');
    Route::get('/sinkron-nilai/export', [NilaiExportController::class, 'exportPackage'])->name('sinkron-nilai.export')->middleware('throttle:exports');
    Route::get('/rekap-murni', [AcademicPortalController::class, 'rekapMurni'])->name('rekap-murni');
    Route::get('/leger-rapor', [AcademicPortalController::class, 'legerRapor'])->name('leger-rapor');
    Route::get('/piagam-ranking', [AcademicPortalController::class, 'piagamRanking'])->name('piagam-ranking');
    Route::get('/piagam-ranking/export-paralel', [AcademicPortalController::class, 'exportParalelExcel'])->name('piagam-ranking.export-paralel');
    Route::get('/export-matrix', [AcademicPortalController::class, 'exportMatrixCsv'])->name('export-matrix');
    Route::get('/rekap-semester', [AcademicPortalController::class, 'rekapSemester'])->name('rekap-semester');
    Route::get('/remedial', [AcademicPortalController::class, 'remedial'])->name('remedial');
    Route::get('/remedial/export', [AcademicPortalController::class, 'exportRemedialExcel'])->name('remedial.export');
    Route::get('/perbandingan-kelas', [AcademicPortalController::class, 'perbandinganKelas'])->name('perbandingan-kelas');
    Route::get('/perbandingan-kelas/export', [AcademicPortalController::class, 'exportPerbandinganKelasExcel'])->name('perbandingan-kelas.export');
    Route::get('/progres-nilai', [AcademicPortalController::class, 'progresNilai'])->name('progres-nilai');
    Route::get('/progres-nilai/export', [AcademicPortalController::class, 'exportProgresNilaiExcel'])->name('progres-nilai.export');
    Route::get('/kunci-nilai', [GradeLockController::class, 'index'])->name('kunci-nilai');
    Route::post('/kunci-nilai/bulk', [GradeLockController::class, 'bulkLock'])->name('kunci-nilai.bulk');
    Route::post('/kunci-nilai/{gradebook}/toggle', [GradeLockController::class, 'toggleLock'])->name('kunci-nilai.toggle');
    Route::get('/export-semester', [AcademicPortalController::class, 'exportSemesterCsv'])->name('export-semester');
    Route::get('/nilai-ijazah', [AcademicPortalController::class, 'nilaiIjazah'])->name('nilai-ijazah');
    Route::post('/nilai-ijazah/pull-nr', [AcademicPortalController::class, 'pullIjazahNr'])->name('nilai-ijazah.pull-nr');
    Route::post('/nilai-ijazah/nr-mode', [AcademicPortalController::class, 'updateIjazahNrMode'])->name('nilai-ijazah.nr-mode');
    Route::post('/nilai-ijazah/pull-cbt', [AcademicPortalController::class, 'pullIjazahUtCbt'])->name('nilai-ijazah.pull-cbt');
    Route::post('/nilai-ijazah/save', [AcademicPortalController::class, 'saveIjazah'])->name('nilai-ijazah.save');
    Route::get('/nilai-ijazah/template', [AcademicPortalController::class, 'downloadIjazahTemplate'])->name('nilai-ijazah.template');
    Route::post('/nilai-ijazah/import', [AcademicPortalController::class, 'importIjazahExcel'])->name('nilai-ijazah.import');
    Route::get('/nilai-ijazah/cetak-skl', [AcademicPortalController::class, 'cetakSkl'])->name('nilai-ijazah.cetak-skl');
    Route::get('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'sklArchives'])->name('nilai-ijazah.skl-arsip');
    Route::post('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'storeSklArchive'])->name('nilai-ijazah.skl-arsip.store');
    Route::put('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'updateSklArchive'])->name('nilai-ijazah.skl-arsip.update');
    Route::get('/nilai-ijazah/skl-arsip/{sklArchive}/cetak', [AcademicPortalController::class, 'reprintSklArchive'])->name('nilai-ijazah.skl-arsip.cetak');
    Route::delete('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'destroySklArchive'])->name('nilai-ijazah.skl-arsip.destroy');
    Route::get('/export-ijazah', [AcademicPortalController::class, 'exportIjazahCsv'])->name('export-ijazah');
    Route::get('/rapor-karakter', [AcademicPortalController::class, 'raporKarakter'])->name('rapor-karakter');
    Route::get('/arsip-semester/{kelas}/zip', [SemesterArchiveController::class, 'downloadZip'])->name('export-arsip-zip');
    Route::get('/rekap-absen', [KesiswaanAndAbsenController::class, 'rekapAbsen'])->name('rekap-absen');
    Route::get('/export-absen', [KesiswaanAndAbsenController::class, 'exportAbsenCsv'])->name('export-absen');
    Route::get('/catatan-bk', [KesiswaanAndAbsenController::class, 'catatanBk'])->name('catatan-bk');
});

// Tenant Sekretaris Akademik (guru dengan flag is_sekretaris_akademik = true + Admin)
Route::middleware(['auth', 'role:guru,admin'])->prefix('sekretaris')->name('sekretaris.')->group(function () {
    Route::get('/', [SekretarisController::class, 'index'])->name('index');
    Route::get('/kartu-peserta', GuruCetakKartuPeserta::class)->name('kartu-peserta');
    Route::get('/kartu-peserta/print', [KartuPesertaController::class, 'printView'])->name('kartu-peserta.print');
    Route::get('/ujian/{ujian}/cetak-daftar-hadir', [DokumenUjianController::class, 'daftarHadir'])->name('ujian.cetak-daftar-hadir');
    Route::get('/ujian/{ujian}/cetak-berita-acara', [DokumenUjianController::class, 'beritaAcara'])->name('ujian.cetak-berita-acara');
    Route::get('/ujian/{ujian}/cetak-soal', [DokumenUjianController::class, 'cetakSoal'])->name('ujian.cetak-soal');
    Route::get('/rekap-murni', [AcademicPortalController::class, 'rekapMurni'])->name('rekap-murni');
    Route::get('/leger-rapor', [AcademicPortalController::class, 'legerRapor'])->name('leger-rapor');
    Route::get('/piagam-ranking', [AcademicPortalController::class, 'piagamRanking'])->name('piagam-ranking');
    Route::get('/piagam-ranking/export-paralel', [AcademicPortalController::class, 'exportParalelExcel'])->name('piagam-ranking.export-paralel');
    Route::get('/export-matrix', [AcademicPortalController::class, 'exportMatrixCsv'])->name('export-matrix');
    Route::get('/rekap-semester', [AcademicPortalController::class, 'rekapSemester'])->name('rekap-semester');
    Route::get('/remedial', [AcademicPortalController::class, 'remedial'])->name('remedial');
    Route::get('/remedial/export', [AcademicPortalController::class, 'exportRemedialExcel'])->name('remedial.export');
    Route::get('/perbandingan-kelas', [AcademicPortalController::class, 'perbandinganKelas'])->name('perbandingan-kelas');
    Route::get('/perbandingan-kelas/export', [AcademicPortalController::class, 'exportPerbandinganKelasExcel'])->name('perbandingan-kelas.export');
    Route::get('/progres-nilai', [AcademicPortalController::class, 'progresNilai'])->name('progres-nilai');
    Route::get('/progres-nilai/export', [AcademicPortalController::class, 'exportProgresNilaiExcel'])->name('progres-nilai.export');
    Route::get('/kunci-nilai', [GradeLockController::class, 'index'])->name('kunci-nilai');
    Route::post('/kunci-nilai/bulk', [GradeLockController::class, 'bulkLock'])->name('kunci-nilai.bulk');
    Route::post('/kunci-nilai/{gradebook}/toggle', [GradeLockController::class, 'toggleLock'])->name('kunci-nilai.toggle');
    Route::get('/export-semester', [AcademicPortalController::class, 'exportSemesterCsv'])->name('export-semester');
    Route::get('/nilai-ijazah', [AcademicPortalController::class, 'nilaiIjazah'])->name('nilai-ijazah');
    Route::post('/nilai-ijazah/pull-nr', [AcademicPortalController::class, 'pullIjazahNr'])->name('nilai-ijazah.pull-nr');
    Route::post('/nilai-ijazah/nr-mode', [AcademicPortalController::class, 'updateIjazahNrMode'])->name('nilai-ijazah.nr-mode');
    Route::post('/nilai-ijazah/pull-cbt', [AcademicPortalController::class, 'pullIjazahUtCbt'])->name('nilai-ijazah.pull-cbt');
    Route::post('/nilai-ijazah/save', [AcademicPortalController::class, 'saveIjazah'])->name('nilai-ijazah.save');
    Route::get('/nilai-ijazah/template', [AcademicPortalController::class, 'downloadIjazahTemplate'])->name('nilai-ijazah.template');
    Route::post('/nilai-ijazah/import', [AcademicPortalController::class, 'importIjazahExcel'])->name('nilai-ijazah.import');
    Route::get('/nilai-ijazah/cetak-skl', [AcademicPortalController::class, 'cetakSkl'])->name('nilai-ijazah.cetak-skl');
    Route::get('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'sklArchives'])->name('nilai-ijazah.skl-arsip');
    Route::post('/nilai-ijazah/skl-arsip', [AcademicPortalController::class, 'storeSklArchive'])->name('nilai-ijazah.skl-arsip.store');
    Route::put('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'updateSklArchive'])->name('nilai-ijazah.skl-arsip.update');
    Route::get('/nilai-ijazah/skl-arsip/{sklArchive}/cetak', [AcademicPortalController::class, 'reprintSklArchive'])->name('nilai-ijazah.skl-arsip.cetak');
    Route::delete('/nilai-ijazah/skl-arsip/{sklArchive}', [AcademicPortalController::class, 'destroySklArchive'])->name('nilai-ijazah.skl-arsip.destroy');
    Route::get('/export-ijazah', [AcademicPortalController::class, 'exportIjazahCsv'])->name('export-ijazah');
    Route::get('/rapor-karakter', [AcademicPortalController::class, 'raporKarakter'])->name('rapor-karakter');
    Route::get('/arsip-semester/{kelas}/zip', [SemesterArchiveController::class, 'downloadZip'])->name('export-arsip-zip');
});

// Tenant Kesiswaan (Nilai Rapor Global, Rekap Kehadiran Piket, Catatan BK)
Route::middleware(['auth', 'role:kesiswaan,admin'])->prefix('kesiswaan')->name('kesiswaan.')->group(function () {
    Route::get('/leger-rapor', [AcademicPortalController::class, 'legerRapor'])->name('leger-rapor');
    Route::get('/piagam-ranking', [AcademicPortalController::class, 'piagamRanking'])->name('piagam-ranking');
    Route::get('/piagam-ranking/export-paralel', [AcademicPortalController::class, 'exportParalelExcel'])->name('piagam-ranking.export-paralel');
    Route::get('/export-matrix', [AcademicPortalController::class, 'exportMatrixCsv'])->name('export-matrix');
    Route::get('/rekap-absen', [KesiswaanAndAbsenController::class, 'rekapAbsen'])->name('rekap-absen');
    Route::get('/export-absen', [KesiswaanAndAbsenController::class, 'exportAbsenCsv'])->name('export-absen');
    Route::get('/catatan-bk', [KesiswaanAndAbsenController::class, 'catatanBk'])->name('catatan-bk');
    Route::get('/buku-poin', [BukuPoinController::class, 'index'])->name('buku-poin');
    Route::get('/buku-poin/input', GuruBukuPoinIndex::class)->name('buku-poin.input');
    Route::get('/buku-poin/export', [BukuPoinController::class, 'exportExcel'])->name('buku-poin.export');
    Route::get('/prestasi', PrestasiIndex::class)->name('prestasi');
    Route::get('/prestasi/cetak-buku', [PrestasiFlyerController::class, 'cetakBuku'])->name('prestasi.cetak-buku');
    Route::get('/prestasi/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer.manual');
    Route::get('/prestasi/flyer/batch', [PrestasiFlyerController::class, 'batch'])->name('prestasi.flyer.batch');
    Route::post('/prestasi/flyer/batch-zip', [PrestasiFlyerController::class, 'downloadBatchZip'])->name('prestasi.flyer.batch-zip');
    Route::post('/prestasi/flyer/presets', [PrestasiFlyerController::class, 'storePreset'])->name('prestasi.flyer.presets.store');
    Route::delete('/prestasi/flyer/presets/{presetKey}', [PrestasiFlyerController::class, 'destroyPreset'])->name('prestasi.flyer.presets.destroy');
    Route::get('/prestasi/{prestasi}/flyer', [PrestasiFlyerController::class, 'show'])->name('prestasi.flyer');
});

// Cetak Lembar Dialog & Refleksi Restitusi (A4) serta Rekap Per Individu & Per Kelas
Route::middleware(['auth', 'role:guru,wali_kelas,waka_akademik,kesiswaan,kepala_sekolah,admin'])->group(function () {
    Route::get('/buku-poin/cetak/kelas', [BukuPoinController::class, 'cetakRekapKelas'])->name('buku-poin.cetak-kelas');
    Route::get('/buku-poin/cetak/individu/{siswa}', [BukuPoinController::class, 'cetakRekapIndividu'])->name('buku-poin.cetak-individu');
    Route::get('/buku-poin/{catatanPoin}/restitusi', [BukuPoinController::class, 'cetakRestitusi'])->name('buku-poin.restitusi');
});

// Simpan Evaluasi / Arahan Pimpinan (Kepala Sekolah, Waka Kesiswaan, Admin)
Route::middleware(['auth', 'role:kepala_sekolah,kesiswaan,admin'])
    ->post('/buku-poin/{catatanPoin}/evaluasi', [BukuPoinController::class, 'saveEvaluasi'])
    ->name('buku-poin.evaluasi');

// Tenant Portal Terpisah: Orang Tua, Kepala Sekolah, & Pengawas Pembina
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/orang-tua', [ExecutivePortalController::class, 'orangTua'])->name('orang-tua');
    Route::post('/orang-tua/login', [ExecutivePortalController::class, 'orangTuaLogin'])->name('orang-tua.login');
    Route::post('/orang-tua/logout', [ExecutivePortalController::class, 'orangTuaLogout'])->name('orang-tua.logout');
    Route::get('/orang-tua/logout', fn () => redirect()->route('portal.orang-tua'));

    Route::middleware(['auth', 'role:kepala_sekolah,admin'])->group(function () {
        Route::get('/kepala-sekolah', [ExecutivePortalController::class, 'kepalaSekolah'])->name('kepala-sekolah');
        Route::get('/kepala-sekolah/restitusi', [BukuPoinController::class, 'index'])->name('kepala-sekolah.restitusi');
        Route::get('/kepala-sekolah/restitusi/export', [BukuPoinController::class, 'exportExcel'])->name('kepala-sekolah.restitusi.export');
        Route::post('/kepala-sekolah/supervision/{note}/respond', [ExecutivePortalController::class, 'respondSupervision'])->name('kepala-sekolah.supervision.respond');
    });

    Route::middleware(['auth', 'role:pengawas_pembina,admin'])->group(function () {
        Route::get('/pengawas-pembina', [ExecutivePortalController::class, 'pengawasPembina'])->name('pengawas-pembina');
        Route::get('/pengawas-pembina/grafik-analitik', [ExecutivePortalController::class, 'pengawasPembinaGrafik'])->name('pengawas-pembina.grafik');
        Route::get('/pengawas-pembina/rapor-karakter', [ExecutivePortalController::class, 'pengawasPembinaRaporKarakter'])->name('pengawas-pembina.rapor-karakter');
        Route::get('/pengawas-pembina/pembinaan', [ExecutivePortalController::class, 'pengawasPembinaPembinaan'])->name('pengawas-pembina.pembinaan');
        Route::post('/pengawas-pembina/supervision', [ExecutivePortalController::class, 'storeSupervision'])->name('pengawas-pembina.supervision.store');
        Route::get('/pengawas-pembina/export-csv', [ExecutivePortalController::class, 'exportPembinaCsv'])->name('pengawas-pembina.export-csv');
    });
});

// Portal Mandiri E-Voting OSIS / Pemilos
Route::prefix('evoting')->name('evoting.')->group(function () {
    Route::get('/', [VotingPortalController::class, 'index'])->name('index');
    Route::post('/login-token', [VotingPortalController::class, 'loginWithToken'])->name('login-token');
    Route::get('/bilik', [VotingPortalController::class, 'bilik'])->name('bilik');
    Route::post('/vote', [VotingPortalController::class, 'submitVote'])->name('vote');
    Route::get('/selesai', [VotingPortalController::class, 'selesai'])->name('selesai');
    Route::post('/logout', [VotingPortalController::class, 'logout'])->name('logout');
    Route::get('/live', [ResultController::class, 'live'])->name('live');
    Route::get('/live/data', [ResultController::class, 'liveData'])->name('live.data');

    Route::middleware(['auth'])->group(function () {
        Route::get('/panitia', Index::class)->name('panitia');
        Route::get('/panitia/paslon', Index::class)->name('panitia.paslon');
        Route::get('/panitia/dpt', Index::class)->name('panitia.dpt');
        Route::get('/panitia/hasil', Index::class)->name('panitia.hasil');
        Route::get('/panitia/tampilan', Index::class)->name('panitia.tampilan');
        Route::get('/panitia/audit-logs', Index::class)->name('panitia.audit-logs');
        Route::get('/panitia/bast', [ResultController::class, 'bast'])->name('panitia.bast');
        Route::get('/panitia/sk-penetapan', [ResultController::class, 'skPenetapan'])->name('panitia.sk');
        Route::get('/panitia/{event}/kartu-pemilih', [KartuPemilihController::class, 'print'])->name('panitia.kartu');
        Route::get('/panitia/{event}/berita-acara', [ResultController::class, 'beritaAcara'])->name('panitia.berita-acara');
    });
});

// Endpoint Uji Beban & Simulasi k6 (Nonaktif di produksi kecuali LOAD_TEST_ENABLED=true di local/testing)
if (app()->environment(['local', 'testing']) && (bool) config('cbt.load_test_enabled', false)) {
    Route::prefix('api/load-test')->name('load-test.')->middleware(['throttle:600,1'])->group(function () {
        Route::post('/login', [LoadTestController::class, 'login'])->name('login');
        Route::post('/start-exam', [LoadTestController::class, 'startExam'])->name('start-exam');
        Route::post('/save-answer', [LoadTestController::class, 'saveAnswer'])->name('save-answer');
        Route::post('/finish-exam', [LoadTestController::class, 'finishExam'])->name('finish-exam');
    });
}
