<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserTemplateController extends Controller
{
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_pengguna_cbt.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            // Menulis BOM untuk UTF-8 compatibility di Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['nama', 'email', 'role', 'nomor_induk', 'kelas', 'telepon', 'password']);
            fputcsv($file, ['Budi Siswa', 'budi.siswa@sekolah.sch.id', 'siswa', '0054321981', 'XII MIPA 1', '081234567890', 'password123']);
            fputcsv($file, ['Siti Siswi', 'siti.siswi@sekolah.sch.id', 'siswa', '0054321982', 'XII MIPA 1', '081234567891', 'password123']);
            fputcsv($file, ['Dra. Hartini', 'hartini@sekolah.sch.id', 'guru', '198001012005012001', '', '081398765432', 'guru12345']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
