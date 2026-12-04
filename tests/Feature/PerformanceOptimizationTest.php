<?php

namespace Tests\Feature;

use App\Livewire\Admin\Monitoring\Index as AdminMonitoringIndex;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\CbtSetting;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use App\Services\ExamQuestionCache;
use App\Support\AdaptiveCache;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_adaptive_cache_automatically_follows_cache_store_config(): void
    {
        config(['cbt.shared_cache' => 'auto']);

        config(['cache.default' => 'database']);
        $this->assertFalse(AdaptiveCache::isSharedCacheEnabled());

        config(['cache.default' => 'array']);
        $this->assertFalse(AdaptiveCache::isSharedCacheEnabled());

        config(['cache.default' => 'redis']);
        $this->assertTrue(AdaptiveCache::isSharedCacheEnabled());

        config(['cache.default' => 'file']);
        $this->assertTrue(AdaptiveCache::isSharedCacheEnabled());

        config(['cache.default' => 'database', 'cbt.shared_cache' => false]);
        $this->assertFalse(AdaptiveCache::isSharedCacheEnabled());
    }

    public function test_exam_question_cache_caches_bundle_without_keys_and_auto_invalidates(): void
    {
        config(['cache.default' => 'file', 'cbt.shared_cache' => 'auto']);
        Cache::store('file')->clear();
        Cache::store('array')->clear();

        $guru = User::create([
            'name' => 'Guru Cache',
            'email' => 'guru-cache@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create([
            'kode' => 'MAT-C',
            'nama' => 'Matematika Cache',
        ]);

        $soal = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Hasil 2 + 3 adalah?',
            'poin' => 5.0,
        ]);

        $opsiA = SoalOpsi::create([
            'soal_id' => $soal->id,
            'label' => 'A',
            'teks' => '5',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Matematika Cache',
            'token' => 'CACH99',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addMinutes(50),
            'kkm' => 75,
            'acak_soal' => false,
            'acak_opsi' => false,
            'tampilkan_nilai' => true,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);
        $ujian->soals()->sync([$soal->id => ['urutan' => 1, 'poin_override' => 10.5]]);

        $bundle = ExamQuestionCache::getBundle($ujian->id);

        $this->assertArrayHasKey($soal->id, $bundle['soals']);
        $this->assertEquals('Hasil 2 + 3 adalah?', $bundle['soals'][$soal->id]['pertanyaan']);
        $this->assertEquals(10.5, $bundle['soals'][$soal->id]['poin']);
        $this->assertArrayNotHasKey('is_benar', $bundle['soals'][$soal->id]['opsis'][0]);
        $this->assertTrue(Cache::store('file')->has(ExamQuestionCache::bundleKey($ujian->id)));

        // Ubah teks opsi dan pastikan cache ter-invalidate otomatis
        $opsiA->update(['teks' => 'Lima (5)']);
        Cache::store('array')->clear();

        $freshBundle = ExamQuestionCache::getBundle($ujian->id);
        $this->assertEquals('Lima (5)', $freshBundle['soals'][$soal->id]['opsis'][0]['teks']);

        // Ubah CbtSetting dan pastikan shared cache ter-refresh
        CbtSetting::set('school_name', 'SMA Negeri Adaptive', 'general', 'string');
        Cache::store('array')->clear();
        $this->assertEquals('SMA Negeri Adaptive', CbtSetting::get('school_name'));

        // Uji auto-invalidate UjianPengumuman
        $pengumuman = UjianPengumuman::create([
            'ujian_id' => $ujian->id,
            'guru_id' => $guru->id,
            'pesan' => 'Waktu tersisa 10 menit',
            'tipe' => 'info',
            'is_active' => true,
        ]);
        $this->assertEquals('Waktu tersisa 10 menit', ExamQuestionCache::getActivePengumuman($ujian->id)?->pesan);

        $pengumuman->update(['pesan' => 'Waktu tersisa 5 menit']);
        Cache::store('array')->clear();
        $this->assertEquals('Waktu tersisa 5 menit', ExamQuestionCache::getActivePengumuman($ujian->id)?->pesan);

        Cache::store('file')->clear();
    }

    public function test_kerjakan_uses_signature_guard_and_direct_update_for_answers(): void
    {
        $guru = User::create([
            'name' => 'Guru Hotpath',
            'email' => 'guru-hotpath@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $kelas = Kelas::create(['nama' => 'XII-IPA-1', 'tingkat' => 12]);
        $siswa = User::create([
            'name' => 'Siswa Hotpath',
            'email' => 'siswa-hotpath@test.com',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'FIS-H', 'nama' => 'Fisika Hotpath']);
        $soal1 = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Satuan gaya SI adalah?',
            'poin' => 5,
        ]);
        $opsi1 = SoalOpsi::create([
            'soal_id' => $soal1->id,
            'label' => 'A',
            'teks' => 'Newton',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        $soal2 = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Rumus kimia air adalah?',
            'kunci_jawaban_singkat' => 'H2O',
            'poin' => 5,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Fisika Hotpath',
            'token' => 'HOTP01',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addMinutes(55),
            'kkm' => 75,
            'acak_soal' => false,
            'acak_opsi' => false,
            'tampilkan_nilai' => true,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);
        $ujian->soals()->sync([
            $soal1->id => ['urutan' => 1],
            $soal2->id => ['urutan' => 2],
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'HOTP01',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create(['exam_attempt_id' => $attempt->id, 'soal_id' => $soal1->id]);
        ExamAnswer::create(['exam_attempt_id' => $attempt->id, 'soal_id' => $soal2->id]);

        $this->actingAs($siswa);

        $component = Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSet('currentSoalId', $soal1->id);

        // Pastikan navigasi tanpa ubah jawaban tidak melakukan query UPDATE
        DB::enableQueryLog();
        DB::flushQueryLog();
        $component->call('nextQuestion')->assertSet('currentSoalId', $soal2->id);
        $updates = collect(DB::getQueryLog())
            ->filter(fn ($q) => str_starts_with(strtoupper(ltrim($q['query'])), 'UPDATE'))
            ->count();
        DB::disableQueryLog();
        $this->assertSame(0, $updates);

        // Kembali ke soal 1 dan pilih opsi, pastikan tersimpan via direct UPDATE JSON
        $component->call('prevQuestion')
            ->assertSet('currentSoalId', $soal1->id)
            ->call('selectSingleOpsi', $opsi1->id)
            ->assertSet('selectedOpsiIds', [$opsi1->id]);

        $saved = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('soal_id', $soal1->id)->first();
        $this->assertEquals([$opsi1->id], $saved->selected_opsi_ids);

        // Sinkronisasi offline batch
        $component->call('syncOfflineAnswers', [
            [
                'soal_id' => $soal2->id,
                'selected_opsi_ids' => [],
                'jawaban_teks' => 'H2O',
                'is_ragu' => false,
            ],
        ]);

        $saved2 = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('soal_id', $soal2->id)->first();
        $this->assertSame('H2O', $saved2->jawaban_teks);
    }

    public function test_admin_monitoring_paginates_exams_and_uses_with_count(): void
    {
        $admin = User::create([
            'name' => 'Admin Monitor',
            'email' => 'admin-monitor@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);
        $guru = User::create([
            'name' => 'Guru Monitor',
            'email' => 'guru-monitor@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $mapel = MataPelajaran::create(['kode' => 'BIO-M', 'nama' => 'Biologi']);
        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Biologi Terpantau',
            'token' => 'MONI01',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addMinutes(55),
            'kkm' => 75,
            'is_active' => true,
        ]);

        $siswa = User::create([
            'name' => 'Siswa Monitor',
            'email' => 'siswa-monitor@test.com',
            'role' => 'siswa',
            'password' => bcrypt('password'),
        ]);

        ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'MONI01',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(AdminMonitoringIndex::class)
            ->assertSee('Ujian Biologi Terpantau')
            ->assertSee('1 Aktif')
            ->call('viewPeserta', $ujian->id)
            ->assertSet('isModalOpen', true)
            ->assertSee('Siswa Monitor');
    }
}
