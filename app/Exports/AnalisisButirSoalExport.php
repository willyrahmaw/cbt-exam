<?php

namespace App\Exports;

use App\Exports\Sheets\AnalisisButirSheet;
use App\Exports\Sheets\AnalisisMatriksBinarySheet;
use App\Exports\Sheets\AnalisisPengecohSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AnalisisButirSoalExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $analysis
     */
    public function __construct(protected array $analysis) {}

    public function sheets(): array
    {
        return [
            new AnalisisMatriksBinarySheet($this->analysis),
            new AnalisisButirSheet($this->analysis),
            new AnalisisPengecohSheet($this->analysis),
        ];
    }
}
