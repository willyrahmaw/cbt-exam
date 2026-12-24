<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\PrestasiSiswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class PrestasiFlyerController extends Controller
{
    public function show(Request $request, ?PrestasiSiswa $prestasi = null): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user),
            403,
            'Anda tidak memiliki izin membuka Generator Flyer / Twibbon Prestasi.'
        );

        if ($prestasi) {
            $prestasi->loadMissing(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama']);
        }

        $activeTheme = ThemeService::getActiveKey();
        $defaultPalette = in_array($activeTheme, ['tosca', 'biru', 'hijau', 'merah', 'abu'], true)
            ? $activeTheme
            : 'tosca';

        $schoolLogo = (string) CbtSetting::get('school_logo', '');
        $schoolName = (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $academicYear = (string) CbtSetting::get('academic_year', '2026/2027');

        $initialData = [
            'headline' => 'SELAMAT & SUKSES',
            'nama' => $prestasi?->siswa?->name ?? 'Nama Siswa Berprestasi',
            'kelas' => $prestasi?->kelas?->nama ?? 'Kelas IX-A',
            'peringkat' => $prestasi?->peringkat ?? 'JUARA 1',
            'nama_lomba' => $prestasi?->nama_lomba ?? 'OSN Matematika',
            'kategori' => $prestasi?->kategori_lomba ?? 'OSN',
            'tingkat' => $prestasi?->tingkat ?? 'Kabupaten',
            'penyelenggara' => $prestasi?->nama_penyelenggara ?? 'Dinas Pendidikan',
            'tahun_pelajaran' => $prestasi?->tahun_pelajaran ?? $academicYear,
            'school_name' => $schoolName,
            'school_phone' => (string) CbtSetting::get('school_phone', ''),
            'school_website' => (string) CbtSetting::get('school_website', ''),
            'school_social' => (string) CbtSetting::get('school_social', ''),
            'school_logo_url' => $schoolLogo !== '' ? asset('storage/'.$schoolLogo) : null,
            'photo_url' => ($prestasi && $prestasi->foto_path) ? asset('storage/'.$prestasi->foto_path) : null,
            'bg_polaroid_url' => asset('images/flyers/polaroid_navy_paper.jpg'),
            'bg_neon_url' => asset('images/flyers/neon_champion.jpg'),
            'bg_royal_gold_url' => asset('images/flyers/royal_gold.jpg'),
            'bg_energy_arena_url' => asset('images/flyers/energy_arena_pro.jpg'),
            'bg_minimal_url' => asset('images/flyers/minimal_editorial.jpg'),
            'bg_seni_url' => asset('images/flyers/seni_jogja.jpg'),
            'bg_sport_url' => asset('images/flyers/sport_arena.jpg'),
            'default_palette' => $defaultPalette,
            'default_template' => $this->guessTemplate($prestasi?->kategori_lomba),
        ];

        $layout = match ($user->role) {
            'admin' => 'layouts.admin',
            'kesiswaan', 'waka_akademik', 'kepala_sekolah', 'wali_kelas' => 'layouts.portal',
            default => 'layouts.guru',
        };

        $backUrl = match ($user->role) {
            'admin' => route('admin.prestasi'),
            'kesiswaan' => route('kesiswaan.prestasi'),
            default => route('guru.prestasi'),
        };

        $routePrefix = match ($user->role) {
            'admin' => 'admin',
            'kesiswaan' => 'kesiswaan',
            'waka_akademik' => 'waka',
            'kepala_sekolah' => 'kepala-sekolah',
            default => 'guru',
        };

        $canManagePresets = $user->canModule('prestasi_siswa', 'create') || $user->canModule('prestasi_siswa', 'update');
        $presets = $this->getPresets();

        return view('guru.prestasi.flyer', [
            'layout' => $layout,
            'title' => 'Generator Flyer & Twibbon Kejuaraan',
            'portalTitle' => 'Portal Kesiswaan',
            'portalSubtitle' => 'Generator Flyer & Twibbon Kejuaraan',
            'navLinks' => $layout === 'layouts.portal' ? [
                ['label' => 'Rekap Absen', 'url' => route('kesiswaan.rekap-absen'), 'active' => false],
                ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => false],
                ['label' => 'Anak Berprestasi', 'url' => route('kesiswaan.prestasi'), 'active' => true],
            ] : [],
            'prestasi' => $prestasi,
            'initialData' => $initialData,
            'backUrl' => $backUrl,
            'presets' => $presets,
            'canManagePresets' => $canManagePresets,
            'presetStoreUrl' => route("{$routePrefix}.prestasi.flyer.presets.store"),
            'presetDestroyBaseUrl' => url(match ($routePrefix) {
                'kepala-sekolah' => 'kepala-sekolah',
                default => $routePrefix,
            }.'/prestasi/flyer/presets'),
            'batchItems' => [],
            'batchZipUrl' => route("{$routePrefix}.prestasi.flyer.batch-zip"),
        ]);
    }

    public function batch(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user),
            403,
            'Anda tidak memiliki izin membuka Generator Flyer Massal.'
        );

        $rawIds = (string) $request->query('ids', '');
        $ids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $rawIds)),
            fn (int $id): bool => $id > 0
        )));
        $ids = array_slice($ids, 0, 50);

        $items = $ids === []
            ? collect()
            : PrestasiSiswa::query()
                ->with(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama'])
                ->whereIn('id', $ids)
                ->orderByDesc('tanggal_lomba')
                ->orderByDesc('id')
                ->get();

        /** @var PrestasiSiswa|null $first */
        $first = $items->first();

        $activeTheme = ThemeService::getActiveKey();
        $defaultPalette = in_array($activeTheme, ['tosca', 'biru', 'hijau', 'merah', 'abu'], true)
            ? $activeTheme
            : 'tosca';

        $schoolLogo = (string) CbtSetting::get('school_logo', '');
        $schoolName = (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $academicYear = (string) CbtSetting::get('academic_year', '2026/2027');

        $initialData = [
            'headline' => 'SELAMAT & SUKSES',
            'nama' => $first?->siswa?->name ?? 'Nama Siswa Berprestasi',
            'kelas' => $first?->kelas?->nama ?? 'Kelas IX-A',
            'peringkat' => $first?->peringkat ?? 'JUARA 1',
            'nama_lomba' => $first?->nama_lomba ?? 'OSN Matematika',
            'kategori' => $first?->kategori_lomba ?? 'OSN',
            'tingkat' => $first?->tingkat ?? 'Kabupaten',
            'penyelenggara' => $first?->nama_penyelenggara ?? 'Dinas Pendidikan',
            'tahun_pelajaran' => $first?->tahun_pelajaran ?? $academicYear,
            'school_name' => $schoolName,
            'school_phone' => (string) CbtSetting::get('school_phone', ''),
            'school_website' => (string) CbtSetting::get('school_website', ''),
            'school_social' => (string) CbtSetting::get('school_social', ''),
            'school_logo_url' => $schoolLogo !== '' ? asset('storage/'.$schoolLogo) : null,
            'photo_url' => ($first && $first->foto_path) ? asset('storage/'.$first->foto_path) : null,
            'bg_polaroid_url' => asset('images/flyers/polaroid_navy_paper.jpg'),
            'bg_neon_url' => asset('images/flyers/neon_champion.jpg'),
            'bg_royal_gold_url' => asset('images/flyers/royal_gold.jpg'),
            'bg_energy_arena_url' => asset('images/flyers/energy_arena_pro.jpg'),
            'bg_minimal_url' => asset('images/flyers/minimal_editorial.jpg'),
            'bg_seni_url' => asset('images/flyers/seni_jogja.jpg'),
            'bg_sport_url' => asset('images/flyers/sport_arena.jpg'),
            'default_palette' => $defaultPalette,
            'default_template' => $this->guessTemplate($first?->kategori_lomba),
        ];

        $batchItems = $items->map(fn (PrestasiSiswa $p): array => [
            'id' => $p->id,
            'nama' => (string) ($p->siswa?->name ?? 'Siswa'),
            'kelas' => (string) ($p->kelas?->nama ?? '-'),
            'peringkat' => (string) $p->peringkat,
            'nama_lomba' => (string) $p->nama_lomba,
            'kategori' => (string) $p->kategori_lomba,
            'tingkat' => (string) $p->tingkat,
            'penyelenggara' => (string) $p->nama_penyelenggara,
            'tahun_pelajaran' => (string) $p->tahun_pelajaran,
            'photo_url' => $p->foto_path ? asset('storage/'.$p->foto_path) : null,
        ])->values()->all();

        $layout = match ($user->role) {
            'admin' => 'layouts.admin',
            'kesiswaan', 'waka_akademik', 'kepala_sekolah', 'wali_kelas' => 'layouts.portal',
            default => 'layouts.guru',
        };

        $backUrl = match ($user->role) {
            'admin' => route('admin.prestasi'),
            'kesiswaan' => route('kesiswaan.prestasi'),
            default => route('guru.prestasi'),
        };

        $routePrefix = match ($user->role) {
            'admin' => 'admin',
            'kesiswaan' => 'kesiswaan',
            'waka_akademik' => 'waka',
            'kepala_sekolah' => 'kepala-sekolah',
            default => 'guru',
        };

        $canManagePresets = $user->canModule('prestasi_siswa', 'create') || $user->canModule('prestasi_siswa', 'update');

        return view('guru.prestasi.flyer', [
            'layout' => $layout,
            'title' => 'Download Flyer Massal (ZIP)',
            'portalTitle' => 'Portal Kesiswaan',
            'portalSubtitle' => 'Generator Flyer Massal (Batch ZIP)',
            'navLinks' => $layout === 'layouts.portal' ? [
                ['label' => 'Rekap Absen', 'url' => route('kesiswaan.rekap-absen'), 'active' => false],
                ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => false],
                ['label' => 'Anak Berprestasi', 'url' => route('kesiswaan.prestasi'), 'active' => true],
            ] : [],
            'prestasi' => $first,
            'initialData' => $initialData,
            'backUrl' => $backUrl,
            'presets' => $this->getPresets(),
            'canManagePresets' => $canManagePresets,
            'presetStoreUrl' => route("{$routePrefix}.prestasi.flyer.presets.store"),
            'presetDestroyBaseUrl' => url(match ($routePrefix) {
                'kepala-sekolah' => 'kepala-sekolah',
                default => $routePrefix,
            }.'/prestasi/flyer/presets'),
            'batchItems' => $batchItems,
            'batchZipUrl' => route("{$routePrefix}.prestasi.flyer.batch-zip"),
        ]);
    }

    public function downloadBatchZip(Request $request): BinaryFileResponse|JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user),
            403,
            'Anda tidak memiliki izin mengunduh ZIP flyer.'
        );

        $validated = $request->validate([
            'format' => ['nullable', 'in:jpeg,png'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.filename' => ['required', 'string', 'max:160'],
            'items.*.data_url' => ['required', 'string'],
        ]);

        if (! class_exists(ZipArchive::class)) {
            return response()->json(['message' => 'Ekstensi ZipArchive tidak tersedia di server.'], 500);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'flyer_batch_');
        if ($zipPath === false) {
            return response()->json(['message' => 'Gagal menyiapkan berkas ZIP sementara.'], 500);
        }

        $zipFile = $zipPath.'.zip';
        @unlink($zipPath);

        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return response()->json(['message' => 'Gagal membuat arsip ZIP.'], 500);
        }

        $ext = ($validated['format'] ?? 'jpeg') === 'png' ? 'png' : 'jpg';
        $added = 0;

        foreach ($validated['items'] as $idx => $entry) {
            $dataUrl = (string) $entry['data_url'];
            if (! preg_match('/^data:image\/(png|jpeg|jpg);base64,(.+)$/', $dataUrl, $matches)) {
                continue;
            }

            $binary = base64_decode($matches[2], true);
            if ($binary === false || $binary === '') {
                continue;
            }

            $rawName = pathinfo((string) $entry['filename'], PATHINFO_FILENAME);
            $safeName = Str::slug($rawName, '_');
            if ($safeName === '') {
                $safeName = 'flyer_'.($idx + 1);
            }

            $zip->addFromString($safeName.'.'.$ext, $binary);
            $added++;
        }

        $zip->close();

        if ($added === 0) {
            @unlink($zipFile);

            return response()->json(['message' => 'Tidak ada gambar flyer yang valid untuk dikemas.'], 422);
        }

        $downloadName = 'Flyer_Prestasi_Batch_'.now()->format('Ymd_His').'.zip';

        return response()->download($zipFile, $downloadName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function storePreset(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user) && ($user->canModule('prestasi_siswa', 'create') || $user->canModule('prestasi_siswa', 'update')),
            403,
            'Anda tidak memiliki izin menyimpan preset desain flyer.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'config' => ['required', 'array'],
        ]);

        $presets = $this->getPresets();
        $key = Str::slug($validated['name']).'-'.Str::lower(Str::random(5));

        $presets[] = [
            'key' => $key,
            'name' => trim($validated['name']),
            'config' => $validated['config'],
            'created_by' => $user->name,
            'created_at' => now()->toDateTimeString(),
        ];

        $this->savePresets($presets);

        return response()->json([
            'ok' => true,
            'message' => "Preset \"{$validated['name']}\" berhasil disimpan.",
            'presets' => $presets,
        ]);
    }

    public function destroyPreset(Request $request, string $presetKey): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user) && ($user->canModule('prestasi_siswa', 'create') || $user->canModule('prestasi_siswa', 'update')),
            403,
            'Anda tidak memiliki izin menghapus preset desain flyer.'
        );

        $presets = array_values(array_filter(
            $this->getPresets(),
            fn (array $preset): bool => ($preset['key'] ?? '') !== $presetKey
        ));

        $this->savePresets($presets);

        return response()->json([
            'ok' => true,
            'message' => 'Preset berhasil dihapus.',
            'presets' => $presets,
        ]);
    }

    public function cetakBuku(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && $this->canAccess($user),
            403,
            'Anda tidak memiliki izin membuka Buku / Poster Rekap Prestasi.'
        );

        $tahun = trim((string) $request->query('tahun_pelajaran', ''));
        $semester = trim((string) $request->query('semester', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $tingkat = trim((string) $request->query('tingkat', ''));

        $query = PrestasiSiswa::query()
            ->with(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama'])
            ->orderByDesc('tanggal_lomba')
            ->orderByDesc('id');

        if ($tahun !== '') {
            $query->where('tahun_pelajaran', $tahun);
        }
        if ($semester !== '') {
            $query->where('semester', $semester);
        }
        if ($kategori !== '') {
            $query->where('kategori_lomba', $kategori);
        }
        if ($tingkat !== '') {
            $query->where('tingkat', $tingkat);
        }

        $items = $query->get();

        $stats = [
            'total' => $items->count(),
            'juara_1' => $items->filter(fn (mixed $p): bool => $p instanceof PrestasiSiswa && (str_contains(mb_strtolower($p->peringkat), '1') || str_contains(mb_strtolower($p->peringkat), 'emas')))->count(),
            'juara_2' => $items->filter(fn (mixed $p): bool => $p instanceof PrestasiSiswa && (str_contains(mb_strtolower($p->peringkat), '2') || str_contains(mb_strtolower($p->peringkat), 'perak')))->count(),
            'juara_3' => $items->filter(fn (mixed $p): bool => $p instanceof PrestasiSiswa && (str_contains(mb_strtolower($p->peringkat), '3') || str_contains(mb_strtolower($p->peringkat), 'perunggu')))->count(),
            'nasional' => $items->filter(fn (mixed $p): bool => $p instanceof PrestasiSiswa && in_array($p->tingkat, ['Nasional', 'Internasional'], true))->count(),
            'provinsi' => $items->where('tingkat', 'Provinsi')->count(),
            'kabupaten' => $items->where('tingkat', 'Kabupaten')->count(),
        ];

        $yearOptions = PrestasiSiswa::query()
            ->select('tahun_pelajaran')
            ->distinct()
            ->orderByDesc('tahun_pelajaran')
            ->pluck('tahun_pelajaran')
            ->merge(TahunPelajaran::query()->orderByDesc('nama')->pluck('nama'))
            ->unique()
            ->values();

        $backUrl = match ($user->role) {
            'admin' => route('admin.prestasi'),
            'kesiswaan' => route('kesiswaan.prestasi'),
            'waka_akademik' => route('waka.prestasi'),
            'kepala_sekolah' => route('kepala-sekolah.prestasi'),
            default => route('guru.prestasi'),
        };

        $routePrefix = match ($user->role) {
            'admin' => 'admin',
            'kesiswaan' => 'kesiswaan',
            'waka_akademik' => 'waka',
            'kepala_sekolah' => 'kepala-sekolah',
            default => 'guru',
        };

        return view('print.buku-prestasi', [
            'items' => $items,
            'stats' => $stats,
            'yearOptions' => $yearOptions,
            'kategoriOptions' => array_keys(PrestasiSiswa::KATEGORI_OPTIONS),
            'tingkatOptions' => PrestasiSiswa::TINGKAT_OPTIONS,
            'filters' => [
                'tahun_pelajaran' => $tahun,
                'semester' => $semester,
                'kategori' => $kategori,
                'tingkat' => $tingkat,
            ],
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan'),
            'schoolAddress' => (string) CbtSetting::get('school_address', ''),
            'schoolPhone' => (string) CbtSetting::get('school_phone', ''),
            'schoolWebsite' => (string) CbtSetting::get('school_website', ''),
            'schoolSocial' => (string) CbtSetting::get('school_social', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'headmasterName' => (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'headmasterNip' => (string) CbtSetting::get('headmaster_nip', '-'),
            'kabupaten' => (string) CbtSetting::get('school_kabupaten', ''),
            'tempatSurat' => trim((string) $request->query('tempat', CbtSetting::get('school_tempat_ttd', '') ?: CbtSetting::get('school_kabupaten', ''))),
            'tanggalSurat' => trim((string) $request->query('tanggal', now()->translatedFormat('d F Y'))),
            'koordinatorNama' => trim((string) $request->query('koordinator_nama', '')),
            'koordinatorNip' => trim((string) $request->query('koordinator_nip', '')),
            'backUrl' => $backUrl,
            'filterUrl' => route("{$routePrefix}.prestasi.cetak-buku"),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getPresets(): array
    {
        $raw = (string) CbtSetting::get('flyer_design_presets', '[]');
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $presets
     */
    private function savePresets(array $presets): void
    {
        CbtSetting::set('flyer_design_presets', json_encode(array_values($presets), JSON_UNESCAPED_UNICODE), 'prestasi', 'json');
    }

    private function guessTemplate(?string $kategori): string
    {
        return match ($kategori) {
            'O2SN' => 'sporty',
            'FLSN', 'FL2SN' => 'seni',
            'Luar Dinas' => 'minimalis',
            default => 'emas',
        };
    }

    private function canAccess(User $user): bool
    {
        if ($user->isAdmin() || $user->isKesiswaan() || $user->isBk() || $user->isAnggotaKesiswaan()) {
            return $user->canModule('prestasi_siswa', 'read');
        }

        return $user->canModule('prestasi_siswa', 'read') && in_array($user->role, ['wali_kelas', 'waka_akademik', 'kepala_sekolah'], true);
    }
}
