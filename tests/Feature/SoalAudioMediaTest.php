<?php

namespace Tests\Feature;

use App\Livewire\Guru\Soal\Editor;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Support\MediaHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SoalAudioMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->guru = User::factory()->create([
            'role' => 'guru',
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'ING',
            'nama' => 'Bahasa Inggris',
        ]);
    }

    public function test_media_helper_detects_audio_extensions_and_mime_types(): void
    {
        $this->assertTrue(MediaHelper::isAudio('soal_audio/listening.mp3'));
        $this->assertTrue(MediaHelper::isAudio('soal_audio/sample.m4a'));
        $this->assertTrue(MediaHelper::isAudio('soal_audio/clip.WAV?v=1'));
        $this->assertFalse(MediaHelper::isAudio('soal_images/diagram.webp'));
        $this->assertFalse(MediaHelper::isAudio(null));

        $this->assertSame('audio/mpeg', MediaHelper::audioMimeType('a.mp3'));
        $this->assertSame('audio/wav', MediaHelper::audioMimeType('a.wav'));
        $this->assertSame('audio/mp4', MediaHelper::audioMimeType('a.m4a'));
        $this->assertSame('audio/ogg', MediaHelper::audioMimeType('a.ogg'));
    }

    public function test_guru_can_save_question_and_option_with_audio_media(): void
    {
        $this->actingAs($this->guru);

        $soalAudio = UploadedFile::fake()->create('listening.mp3', 128, 'audio/mpeg');
        $opsiAudio = UploadedFile::fake()->create('jawaban_a.mp3', 64, 'audio/mpeg');

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', 'Dengarkan percakapan berikut, lalu pilih respons audio yang tepat.')
            ->set('poin', 2)
            ->set('mediaFile', $soalAudio)
            ->set('opsis.0.teks', 'Audio A')
            ->set('opsis.0.is_benar', true)
            ->set('opsis.1.teks', 'Audio B')
            ->set('opsis.1.is_benar', false)
            ->set('singleCorrectIndex', 0)
            ->set('opsiMediaFiles.0', $opsiAudio)
            ->call('save')
            ->assertHasNoErrors();

        $soal = Soal::with('opsis')->firstOrFail();

        $this->assertNotNull($soal->media_path);
        $this->assertTrue(MediaHelper::isAudio($soal->media_path));
        $this->assertTrue(Storage::disk('public')->exists($soal->media_path));

        $opsiA = $soal->opsis->firstWhere('label', 'A');
        $this->assertNotNull($opsiA?->media_path);
        $this->assertTrue(MediaHelper::isAudio($opsiA->media_path));
        $this->assertTrue(Storage::disk('public')->exists($opsiA->media_path));
    }
}
