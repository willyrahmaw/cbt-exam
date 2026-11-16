<?php

namespace App\Http\Controllers\Admin;

use App\Exports\UserTemplateExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserTemplateController extends Controller
{
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $role = strtolower((string) $request->query('role', 'siswa'));
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $baseName = ($role === 'siswa') ? 'template_import_siswa_cbt' : 'template_import_pengguna_cbt';

        if ($format === 'csv') {
            return Excel::download(new UserTemplateExport($role), $baseName.'.csv', \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new UserTemplateExport($role), $baseName.'.xlsx');
    }
}
