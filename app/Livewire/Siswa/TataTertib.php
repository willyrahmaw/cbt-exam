<?php

namespace App\Livewire\Siswa;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class TataTertib extends Component
{
    #[Layout('layouts.siswa')]
    #[Title('Tata Tertib & Aturan Ujian - CBT Siswa')]
    public function render()
    {
        return view('livewire.siswa.tata-tertib');
    }
}
