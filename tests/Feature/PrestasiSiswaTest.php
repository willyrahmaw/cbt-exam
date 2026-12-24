<?php

namespace Tests\Feature;

use App\Livewire\Guru\Prestasi\Index as PrestasiIndex;
use App\Models\Kelas;
use App\Models\PrestasiSiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PrestasiSiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bk_and_anggota_kesiswaan_can_crud_prestasi_with_optional_portrait_photo(): void
    {
        Storage::fake('public');

        $bk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $anggota = User::factory()->create(['role' => 'guru', 'is_anggota_kesiswaan' => true]);
        $kelas = Kelas::create(['nama' => 'VIII-A', 'tingkat' => '8']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $photo = UploadedFile::fake()->image('juara_portrait.jpg', 600, 800);

        Livewire::actingAs($bk)
            ->test(PrestasiIndex::class)
            ->call('openCreate')
            ->set('siswa_id', $siswa->id)
            ->set('kategori_lomba', 'OSN')
            ->set('nama_lomba', 'OSN Matematika')
            ->set('nama_penyelenggara', 'Dinas Pendidikan Kab. Gunungkidul')
            ->set('tingkat', 'Kabupaten')
            ->set('peringkat', 'Juara 1')
            ->set('tanggal_lomba', now()->toDateString())
            ->set('foto', $photo)
            ->call('save')
            ->assertHasNoErrors();

        $item = PrestasiSiswa::firstOrFail();
        $this->assertSame('OSN', $item->kategori_lomba);
        $this->assertSame('dinas_pendidikan', $item->penyelenggara_tipe);
        $this->assertNotNull($item->foto_path);
        Storage::disk('public')->assertExists($item->foto_path);

        // Anggota kesiswaan dapat mengedit & menambah lomba luar dinas tanpa foto
        Livewire::actingAs($anggota)
            ->test(PrestasiIndex::class)
            ->call('openCreate')
            ->set('siswa_id', $siswa->id)
            ->set('kategori_lomba', 'Luar Dinas')
            ->set('nama_lomba', 'Lomba Robotik Umum')
            ->set('nama_penyelenggara', 'Komunitas Teknologi Yogyakarta')
            ->set('tingkat', 'Provinsi')
            ->set('peringkat', 'Medali Perak')
            ->set('tanggal_lomba', now()->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, PrestasiSiswa::count());

        // Filter kategori
        Livewire::actingAs($anggota)
            ->test(PrestasiIndex::class)
            ->set('filterKategori', 'Luar Dinas')
            ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->nama_lomba === 'Lomba Robotik Umum');

        // Hapus item pertama
        Livewire::actingAs($bk)
            ->test(PrestasiIndex::class)
            ->call('delete', $item->id);

        $this->assertDatabaseMissing('prestasi_siswas', ['id' => $item->id]);
    }

    public function test_regular_teacher_cannot_access_prestasi_page(): void
    {
        $guruBiasa = User::factory()->create(['role' => 'guru', 'is_bk' => false, 'is_anggota_kesiswaan' => false]);

        $this->actingAs($guruBiasa)
            ->get(route('guru.prestasi'))
            ->assertForbidden();
    }
}
