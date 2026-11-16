<?php

namespace Tests\Feature;

use App\Livewire\Guru\Soal\Editor;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji unit ImageOptimizerService mengonversi PNG/JPEG ke format WebP.
     */
    public function test_image_optimizer_service_converts_image_to_webp(): void
    {
        Storage::fake('public');

        $optimizer = new ImageOptimizerService;

        // Buat fake PNG image berukuran 1600x1200
        $file = UploadedFile::fake()->image('diagram_fisika.png', 1600, 1200);

        $savedPath = $optimizer->convertToWebp($file, 'soal_images', 1200, 82, 'public');

        // 1. Ekstensi berkas harus .webp
        $this->assertStringEndsWith('.webp', $savedPath);

        // 2. Berkas harus tersimpan di Storage disk public
        $this->assertTrue(Storage::disk('public')->exists($savedPath));

        // 3. Header binary berkas harus berupa format WebP (RIFF....WEBP)
        $content = Storage::disk('public')->get($savedPath);
        $this->assertStringStartsWith('RIFF', $content);
        $this->assertStringContainsString('WEBP', substr($content, 0, 16));
    }

    /**
     * Uji integrasi Livewire Editor Soal mengonversi gambar unggahan guru ke WebP.
     */
    public function test_guru_editor_automatically_saves_uploaded_soal_image_as_webp(): void
    {
        Storage::fake('public');

        $guru = User::create([
            'name' => 'Guru Biologi',
            'email' => 'biologi@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'BIO', 'nama' => 'Biologi', 'kkm' => 75]);

        $uploadedJpg = UploadedFile::fake()->image('sel_tumbuhan.jpg', 800, 600);

        Livewire::actingAs($guru)
            ->test(Editor::class)
            ->set('mata_pelajaran_id', $mapel->id)
            ->set('pertanyaan', 'Perhatikan gambar penampang sel berikut:')
            ->set('poin', 4.0)
            ->set('mediaFile', $uploadedJpg)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        // Cari soal yang baru disimpan
        $soal = Soal::where('guru_id', $guru->id)->first();
        $this->assertNotNull($soal);
        $this->assertNotNull($soal->media_path);

        // Path harus berformat .webp
        $this->assertStringEndsWith('.webp', $soal->media_path);
        $this->assertTrue(Storage::disk('public')->exists($soal->media_path));
    }
}
