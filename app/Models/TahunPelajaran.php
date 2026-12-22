<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TahunPelajaran extends Model
{
    protected $fillable = [
        'nama',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->orderByDesc('nama')->first();
    }

    public function activate(): void
    {
        DB::transaction(function (): void {
            static::where('id', '!=', $this->id)->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });

        CbtSetting::set('academic_year', $this->nama, 'school', 'string');
        CbtSetting::set('semester', $this->semester, 'school', 'string');
    }

    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }
}
