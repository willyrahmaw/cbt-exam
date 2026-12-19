<?php

namespace App\Http\Controllers\Guru;

use App\Exports\SoalsExport;
use App\Http\Controllers\Controller;
use App\Services\WordTemplateExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SoalExportController extends Controller
{
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_soal_cbt.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($file, [
                'mata_pelajaran_kode',
                'kategori',
                'tipe',
                'pertanyaan',
                'poin',
                'opsi_a',
                'opsi_b',
                'opsi_c',
                'opsi_d',
                'opsi_e',
                'kunci_jawaban',
                'pembahasan',
            ]);

            // Baris Contoh 1: Matematika Pilihan Ganda (Formula LaTeX)
            fputcsv($file, [
                'MTK',
                'Integral Kalkulus',
                'pilihan_ganda',
                'Tentukan hasil dari $\int (3x^2 + 2x) \, dx$ !',
                '2.5',
                '$x^3 + x^2 + C$',
                '$3x^3 + 2x^2 + C$',
                '$6x + 2 + C$',
                '$x^3 + 2x + C$',
                '$3x^3 + x^2 + C$',
                'A',
                'Integralkan tiap suku: $\int 3x^2 dx = x^3$, $\int 2x dx = x^2$.',
            ]);

            // Baris Contoh 2: Kimia Pilihan Ganda Kompleks (Reaksi Kimia mhchem)
            fputcsv($file, [
                'KIM',
                'Reaksi Redoks',
                'pilihan_ganda_kompleks',
                'Pilihlah persamaan reaksi yang setara untuk pembentukan air dan kalsium karbonat!',
                '3.0',
                '$\ce{2H2 + O2 -> 2H2O}$',
                '$\ce{H2 + O2 -> H2O}$',
                '$\ce{CaCO3 + 2HCl -> CaCl2 + CO2 ^ + H2O}$',
                '$\ce{CaCO3 + HCl -> CaCl2 + H2O}$',
                '',
                'A,C',
                'Reaksi A dan C telah setara koefisien reaksinya.',
            ]);

            // Baris Contoh 3: Fisika Essay
            fputcsv($file, [
                'FIS',
                'Dinamika Gerak',
                'essay',
                'Sebuah benda bermassa $m = 5\text{ kg}$ ditarik dengan gaya $F = 20\text{ N}$ membentuk sudut $30^\circ$ terhadap bidang datar licin. Jelaskan dan hitung percepatan benda tersebut!',
                '5.0',
                '',
                '',
                '',
                '',
                '',
                '',
                'Gunakan hukum II Newton: $\Sigma F_x = m \cdot a \implies F \cos(30^\circ) = m \cdot a$.',
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function export(Request $request)
    {
        $guruId = Auth::id();
        $mapelId = $request->query('mapel_id') ? (int) $request->query('mapel_id') : null;
        $kategoriId = $request->query('kategori_id') ? (int) $request->query('kategori_id') : null;

        $fileName = 'bank_soal_cbt_'.date('Ymd_His').'.xlsx';

        return Excel::download(new SoalsExport($guruId, $mapelId, $kategoriId), $fileName);
    }

    public function downloadWordTemplate(Request $request, WordTemplateExportService $service): BinaryFileResponse
    {
        $format = $request->query('format') === 'tabel' ? 'tabel' : 'list';
        $rawType = (string) $request->query('tipe', '');
        $allowedTypes = [...WordTemplateExportService::SUPPORTED_TYPES, WordTemplateExportService::WACANA_TYPE];
        $tipe = in_array($rawType, $allowedTypes, true) ? $rawType : null;

        $path = $service->buildTemplateFile($format, $tipe);
        $suffix = $tipe ? '_'.$tipe : '';
        $fileName = $format === 'tabel'
            ? "template_import_soal_word_tabel{$suffix}_cbt.docx"
            : "template_import_soal_word{$suffix}_cbt.docx";

        return response()->download(
            $path,
            $fileName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        )->deleteFileAfterSend(true);
    }
}
