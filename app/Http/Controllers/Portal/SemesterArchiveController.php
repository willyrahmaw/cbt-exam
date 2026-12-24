<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class SemesterArchiveController extends Controller
{
    public function downloadZip(Request $request, Kelas $kelas): BinaryFileResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $isOwnWaliKelas = $user !== null && (int) $kelas->wali_kelas_id === (int) $user->id;
        abort_unless(
            $user
                && ($user->isAdmin() || $user->isWakaAkademik() || $user->isSekretarisAkademik() || $isOwnWaliKelas)
                && $user->canModule('rekap_nilai', 'read'),
            403,
            'Anda tidak memiliki izin mengunduh arsip akhir semester.'
        );

        abort_unless(class_exists(ZipArchive::class), 500, 'Ekstensi PHP ZipArchive belum aktif di server.');

        $tahun = (string) CbtSetting::get('academic_year', '2026/2027');
        $semester = (string) CbtSetting::get('semester', 'Ganjil');
        $safeKelas = Str::slug($kelas->nama, '_') ?: 'kelas_'.$kelas->id;
        $safeTahun = str_replace('/', '-', $tahun);

        $tmpZip = tempnam(sys_get_temp_dir(), 'arsip_cbt_');
        $zip = new ZipArchive;
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            abort(500, 'Gagal membuat berkas ZIP arsip.');
        }

        // 1. Leger Rapor CSV
        $studentIds = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->orderBy('name')
            ->pluck('id');

        $raporRows = [['No', 'Nama Siswa', 'NIS', 'Mata Pelajaran', 'Semester', 'Tahun Pelajaran', 'NA SAS', 'Nilai Rapor']];
        $entries = GradebookEntry::with(['siswa:id,name,nomor_induk,nis', 'gradebook.mataPelajaran:id,nama'])
            ->whereIn('siswa_id', $studentIds)
            ->orderBy('siswa_id')
            ->get();

        foreach ($entries as $idx => $entry) {
            $raporRows[] = [
                $idx + 1,
                $entry->siswa?->name ?? '-',
                $entry->siswa?->nis ?: ($entry->siswa?->nomor_induk ?: '-'),
                $entry->gradebook?->mataPelajaran?->nama ?? '-',
                $entry->gradebook?->semester ?? '-',
                $entry->gradebook?->tahun_pelajaran ?? '-',
                $entry->na_sas ?? '',
                $entry->nilai_rapor ?? '',
            ];
        }
        $zip->addFromString("01_Leger_Rapor_{$safeKelas}.csv", $this->toCsv($raporRows));

        // 2. Rapor Karakter CSV
        $karakterRows = [['No', 'Nama Siswa', 'Ujian', 'Kejujuran', 'Kedisiplinan', 'Tanggung Jawab', 'Integritas', 'Predikat', 'Deskripsi']];
        $reports = ExamCharacterReport::with(['user:id,name', 'ujian:id,judul'])
            ->whereIn('user_id', $studentIds)
            ->orderBy('user_id')
            ->get();

        foreach ($reports as $idx => $rep) {
            $karakterRows[] = [
                $idx + 1,
                $rep->user?->name ?? '-',
                $rep->ujian?->judul ?? '-',
                $rep->kejujuran,
                $rep->kedisiplinan,
                $rep->tanggung_jawab,
                $rep->integritas,
                $rep->predikat,
                $rep->catatan_manual ?: $rep->catatan_deskripsi,
            ];
        }
        $zip->addFromString("02_Rapor_Karakter_{$safeKelas}.csv", $this->toCsv($karakterRows));

        // 3. Rekap Nilai CBT CSV
        $cbtRows = [['No', 'Nama Siswa', 'NIS', 'Mata Pelajaran', 'Judul Ujian', 'Status', 'Skor Objektif', 'Skor Essay', 'Nilai Akhir', 'Tanggal Selesai']];
        $attempts = ExamAttempt::with(['user:id,name,nomor_induk,nis', 'ujian.mataPelajaran:id,nama'])
            ->whereIn('user_id', $studentIds)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->orderByDesc('finished_at')
            ->get();

        foreach ($attempts as $idx => $att) {
            $cbtRows[] = [
                $idx + 1,
                $att->user?->name ?? '-',
                $att->user?->nis ?: ($att->user?->nomor_induk ?: '-'),
                $att->ujian?->mataPelajaran?->nama ?? '-',
                $att->ujian?->judul ?? '-',
                $att->status,
                $att->score_auto,
                $att->score_essay,
                $att->score_total,
                $att->finished_at ? $att->finished_at->format('Y-m-d H:i') : '-',
            ];
        }
        $zip->addFromString("03_Rekap_Nilai_CBT_{$safeKelas}.csv", $this->toCsv($cbtRows));

        $zip->close();

        $downloadName = "Arsip_Semester_{$safeKelas}_{$semester}_{$safeTahun}.zip";

        return response()->download($tmpZip, $downloadName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }
}
