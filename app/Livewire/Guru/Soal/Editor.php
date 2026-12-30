<?php

namespace App\Livewire\Guru\Soal;

use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\User;
use App\Models\Wacana;
use App\Services\DynamicQuestionService;
use App\Services\ImageOptimizerService;
use App\Services\WordTextQuestionParser;
use App\Support\MediaHelper;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Editor extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public ?int $soalId = null;

    // Form fields
    public ?int $mata_pelajaran_id = null;

    public ?int $kategori_soal_id = null;

    public string $new_kategori = '';

    public ?int $wacana_id = null;

    public int|string|null $wacana_urutan = 1;

    public string $tipe = 'pilihan_ganda';

    public string $pertanyaan = '';

    public string|int|float|null $poin = '2.0';

    public string $kunci_jawaban_singkat = '';

    public string $pembahasan = '';

    /** @var UploadedFile|TemporaryUploadedFile|null */
    public $mediaFile = null;

    public ?string $existingMediaPath = null;

    // Opsi dinamis untuk PG, PG Kompleks, Benar Salah
    public array $opsis = [];

    // Unggahan gambar untuk setiap opsi jawaban (opsional)
    public array $opsiMediaFiles = [];

    // Opsi yang dipilih sebagai jawaban benar untuk PG (single index)
    public ?int $singleCorrectIndex = 0;

    // Tipe soal baru: Toleransi isian angka, Kategori PG Kategori / Klasifikasi, Menjodohkan banyak pasangan
    public string|int|float $numericTolerance = '0.01';

    /** @var array<int, string> */
    public array $categories = ['Sesuai', 'Tidak Sesuai'];

    /** @var array<int, array{label: string, teks: string, targets: array<int, string>}> */
    public array $multiLefts = [];

    /** @var array<int, array{label: string, teks: string}> */
    public array $multiRights = [];

    // Modal cepat buat Wacana Terpadu Induk langsung dari Editor Soal
    public bool $isWacanaModalOpen = false;

    public string $newWacanaJudul = '';

    public string $newWacanaKonten = '';

    /** @var UploadedFile|TemporaryUploadedFile|null */
    public $newWacanaMediaFile = null;

    // Smart Paste 1 Soal dari Word
    public bool $isSmartPasteOpen = false;

    public string $smartPasteText = '';

    // Mode Soal Dinamis (Angka Berbeda per Siswa)
    public bool $is_dynamic = false;

    /** @var array<int, array{name: string, type: string, min: float|int|string, max: float|int|string, step: float|int|string, options: string}> */
    public array $dynamicVariables = [];

    public string $dynamicConstraints = '';

    public string|int|float $dynamicTolerance = '0.01';

    /** @var array<string, float|int|string> */
    public array $previewParams = [];

    public ?string $dynamicPreviewError = null;

    protected function rules(): array
    {
        return [
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'kategori_soal_id' => ['nullable', 'exists:kategori_soal,id'],
            'wacana_id' => ['nullable', 'exists:wacana,id'],
            'wacana_urutan' => ['nullable', 'integer', 'min:1'],
            'new_kategori' => ['nullable', 'string', 'max:100'],
            'tipe' => ['required', 'in:'.implode(',', array_keys(Soal::typeLabels()))],
            'pertanyaan' => ['required', 'string'],
            'poin' => ['required', 'numeric', 'min:0.01'],
            'kunci_jawaban_singkat' => ['nullable', 'string'],
            'pembahasan' => ['nullable', 'string'],
            'mediaFile' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,mp3,wav,m4a,ogg,aac,webm', 'max:15360'], // Max 15MB (audio) / gambar dioptimasi ke WebP
            'newWacanaMediaFile' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072'],
            'opsis.*.teks' => ['nullable', 'string'],
            'opsis.*.pair_teks' => ['nullable', 'string'],
            'opsiMediaFiles.*' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,mp3,wav,m4a,ogg,aac,webm', 'max:10240'], // Max 10MB (audio)
        ];
    }

    protected function messages(): array
    {
        return [
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'pertanyaan.required' => 'Pertanyaan soal wajib diisi.',
            'poin.required' => 'Bobot poin wajib diisi.',
            'poin.numeric' => 'Bobot poin harus berupa angka desimal yang valid (contoh: 1.0 atau 2.5).',
            'poin.min' => 'Bobot poin minimal 0.01.',
            'mediaFile.file' => 'Berkas media soal tidak valid.',
            'mediaFile.mimes' => 'Format media soal harus gambar (jpeg, png, jpg, webp, gif) atau audio (mp3, wav, m4a, ogg, aac, webm).',
            'mediaFile.max' => 'Ukuran media soal maksimal 15MB.',
            'opsiMediaFiles.*.file' => 'Berkas media opsi tidak valid.',
            'opsiMediaFiles.*.mimes' => 'Format media opsi harus gambar (jpeg, png, jpg, webp, gif) atau audio (mp3, wav, m4a, ogg, aac, webm).',
            'opsiMediaFiles.*.max' => 'Ukuran media opsi maksimal 10MB.',
        ];
    }

    public function mount(?int $soal = null)
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', $soal ? 'update' : 'create'), 403, 'Peran Anda tidak memiliki izin mengelola Bank Soal.');
        if ($soal) {
            $existing = Soal::with('opsis')->findOrFail($soal);
            $this->authorize('update', $existing);

            $this->soalId = $existing->id;
            $this->mata_pelajaran_id = $existing->mata_pelajaran_id;
            $this->kategori_soal_id = $existing->kategori_soal_id;
            $this->wacana_id = $existing->wacana_id;
            $this->wacana_urutan = $existing->wacana_urutan ?? 1;
            $this->tipe = $existing->tipe;
            $this->pertanyaan = $existing->pertanyaan;
            $this->poin = (float) $existing->poin;
            $this->kunci_jawaban_singkat = $existing->kunci_jawaban_singkat ?? '';
            $this->pembahasan = $existing->pembahasan ?? '';
            $this->existingMediaPath = $existing->media_path;
            $this->is_dynamic = (bool) $existing->is_dynamic;

            if ($this->is_dynamic && is_array($existing->param_config)) {
                $this->hydrateDynamicConfig($existing->param_config);
                $this->refreshDynamicPreview();
            } else {
                $this->initDefaultDynamicVariables();
            }

            if ($this->tipe === 'isian_angka' && is_array($existing->param_config)) {
                $this->numericTolerance = (string) ($existing->param_config['tolerance'] ?? '0.01');
            }

            if (in_array($this->tipe, ['pg_kategori', 'klasifikasi'], true)) {
                $cats = array_values(array_filter(array_map('strval', (array) ($existing->param_config['categories'] ?? []))));
                $this->categories = count($cats) >= 2
                    ? $cats
                    : ($this->tipe === 'klasifikasi' ? ['Kelompok A', 'Kelompok B'] : ['Sesuai', 'Tidak Sesuai']);
            }

            if ($this->tipe === 'penjodohan_banyak') {
                $this->hydrateMultiMatchOptions($existing->opsis);
            } elseif ($existing->opsis->isNotEmpty()) {
                $this->opsis = [];
                foreach ($existing->opsis as $idx => $op) {
                    $this->opsis[] = [
                        'id' => $op->id,
                        'label' => $op->label,
                        'teks' => $op->teks,
                        'pair_teks' => $op->pair_teks ?? '',
                        'media_path' => $op->media_path,
                        'is_benar' => (bool) $op->is_benar,
                    ];
                    if ($op->is_benar && $this->tipe === 'pilihan_ganda') {
                        $this->singleCorrectIndex = $idx;
                    }
                }
            } else {
                $this->initDefaultOptions();
            }
        } else {
            // Default create
            $guruId = Auth::id();
            $queryWacanaId = request()->query('wacana_id');
            if ($queryWacanaId) {
                $wacana = Wacana::where('guru_id', $guruId)->find($queryWacanaId);
                if ($wacana) {
                    $this->wacana_id = $wacana->id;
                    $this->mata_pelajaran_id = $wacana->mata_pelajaran_id;
                    $this->kategori_soal_id = $wacana->kategori_soal_id;
                    $this->wacana_urutan = $wacana->soals()->count() + 1;
                }
            }

            $queryKatId = request()->query('kategori_id');
            if ($queryKatId) {
                $kat = KategoriSoal::where('guru_id', $guruId)->find($queryKatId);
                if ($kat) {
                    $this->kategori_soal_id = $kat->id;
                    $this->mata_pelajaran_id = $kat->mata_pelajaran_id;
                }
            }

            if (! $this->mata_pelajaran_id) {
                $firstMapel = MataPelajaran::where('is_active', true)
                    ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))->first()
                    ?? MataPelajaran::where('is_active', true)->first();
                $this->mata_pelajaran_id = $firstMapel?->id;
            }

            $this->initDefaultOptions();
            $this->initDefaultDynamicVariables();
        }
    }

    private function initDefaultDynamicVariables(): void
    {
        $this->dynamicVariables = [
            ['name' => 'a', 'type' => 'int', 'min' => 2, 'max' => 10, 'step' => 1, 'options' => ''],
            ['name' => 'b', 'type' => 'int', 'min' => 2, 'max' => 10, 'step' => 1, 'options' => ''],
        ];
        $this->dynamicConstraints = 'a != b';
        $this->dynamicTolerance = '0.01';
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function hydrateDynamicConfig(array $config): void
    {
        $vars = [];
        foreach ((array) ($config['variables'] ?? []) as $v) {
            $opts = $v['options'] ?? [];
            $vars[] = [
                'name' => (string) ($v['name'] ?? ''),
                'type' => (string) ($v['type'] ?? 'int'),
                'min' => $v['min'] ?? 1,
                'max' => $v['max'] ?? 10,
                'step' => $v['step'] ?? 1,
                'options' => is_array($opts) ? implode(', ', $opts) : (string) $opts,
            ];
        }
        $this->dynamicVariables = $vars !== [] ? $vars : [];
        if ($this->dynamicVariables === []) {
            $this->initDefaultDynamicVariables();
        }

        $constraints = $config['constraints'] ?? [];
        $this->dynamicConstraints = is_array($constraints)
            ? implode(', ', $constraints)
            : (string) $constraints;
        $this->dynamicTolerance = (string) ($config['tolerance'] ?? '0.01');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildParamConfig(): array
    {
        $variables = [];
        foreach ($this->dynamicVariables as $v) {
            $name = trim((string) ($v['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $type = (string) ($v['type'] ?? 'int');
            if ($type === 'choice') {
                $opts = array_values(array_filter(
                    array_map('trim', explode(',', (string) ($v['options'] ?? ''))),
                    fn (string $s) => $s !== ''
                ));
                $variables[] = [
                    'name' => $name,
                    'type' => 'choice',
                    'options' => $opts,
                ];
            } else {
                $variables[] = [
                    'name' => $name,
                    'type' => $type === 'decimal' ? 'decimal' : 'int',
                    'min' => (float) str_replace(',', '.', (string) ($v['min'] ?? 1)),
                    'max' => (float) str_replace(',', '.', (string) ($v['max'] ?? 10)),
                    'step' => (float) str_replace(',', '.', (string) ($v['step'] ?? ($type === 'decimal' ? 0.5 : 1))),
                ];
            }
        }

        $constraints = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n,;]+/', $this->dynamicConstraints) ?: []),
            fn (string $s) => $s !== ''
        ));

        return [
            'variables' => $variables,
            'constraints' => $constraints,
            'tolerance' => max(0.0, (float) str_replace(',', '.', (string) $this->dynamicTolerance)),
        ];
    }

    public function updatedIsDynamic(bool $value): void
    {
        if ($value) {
            if ($this->dynamicVariables === []) {
                $this->initDefaultDynamicVariables();
            }
            $this->refreshDynamicPreview();
        } else {
            $this->previewParams = [];
            $this->dynamicPreviewError = null;
            $this->resetValidation('dynamicConfig');
        }
    }

    public function addDynamicVariable(): void
    {
        $existingNames = array_map(fn ($v) => strtolower((string) ($v['name'] ?? '')), $this->dynamicVariables);
        $candidates = ['a', 'b', 'c', 'd', 'x', 'y', 'z', 'k', 'm', 'n'];
        $nextName = 'v'.(count($this->dynamicVariables) + 1);
        foreach ($candidates as $cand) {
            if (! in_array($cand, $existingNames, true)) {
                $nextName = $cand;
                break;
            }
        }

        $this->dynamicVariables[] = [
            'name' => $nextName,
            'type' => 'int',
            'min' => 1,
            'max' => 10,
            'step' => 1,
            'options' => '',
        ];
        $this->refreshDynamicPreview();
    }

    public function removeDynamicVariable(int $index): void
    {
        if (count($this->dynamicVariables) <= 1) {
            return;
        }
        unset($this->dynamicVariables[$index]);
        $this->dynamicVariables = array_values($this->dynamicVariables);
        $this->refreshDynamicPreview();
    }

    public function refreshDynamicPreview(): void
    {
        if (! $this->is_dynamic) {
            $this->previewParams = [];
            $this->dynamicPreviewError = null;

            return;
        }

        $config = $this->buildParamConfig();
        $optionTemplates = in_array($this->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'], true)
            ? array_values(array_filter(array_map(fn ($o) => (string) ($o['teks'] ?? ''), $this->opsis), fn ($s) => $s !== ''))
            : [];

        try {
            $this->previewParams = app(DynamicQuestionService::class)->generateParams($config, null, $optionTemplates);
            $this->dynamicPreviewError = null;
        } catch (\Throwable $e) {
            $this->previewParams = [];
            $this->dynamicPreviewError = $e->getMessage();
        }
    }

    public function loadDynamicExample(): void
    {
        $this->is_dynamic = true;
        $this->tipe = 'pilihan_ganda';
        $this->initDefaultOptions();
        $this->dynamicVariables = [
            ['name' => 'a', 'type' => 'int', 'min' => 2, 'max' => 9, 'step' => 1, 'options' => ''],
            ['name' => 'b', 'type' => 'int', 'min' => 3, 'max' => 12, 'step' => 1, 'options' => ''],
        ];
        $this->dynamicConstraints = 'a != b';
        $this->pertanyaan = 'Diketahui sebuah persegi panjang memiliki panjang ${{a}}$ cm dan lebar ${{b}}$ cm. Berapakah luas persegi panjang tersebut?';
        $this->opsis = [
            ['label' => 'A', 'teks' => '${{a * b}}$ cm$^2$', 'media_path' => null, 'is_benar' => true],
            ['label' => 'B', 'teks' => '${{2 * (a + b)}}$ cm$^2$', 'media_path' => null, 'is_benar' => false],
            ['label' => 'C', 'teks' => '${{a + b}}$ cm$^2$', 'media_path' => null, 'is_benar' => false],
            ['label' => 'D', 'teks' => '${{a * b + a}}$ cm$^2$', 'media_path' => null, 'is_benar' => false],
        ];
        $this->singleCorrectIndex = 0;
        $this->pembahasan = 'Luas = $p \\times l = {{a}} \\times {{b}} = {{a * b}}$ cm$^2$.';
        $this->refreshDynamicPreview();
    }

    public function updatedTipe($val)
    {
        $this->initDefaultOptions();
    }

    public function toggleSmartPaste(): void
    {
        $this->isSmartPasteOpen = ! $this->isSmartPasteOpen;
        $this->resetValidation('smartPasteText');
    }

    public function applySmartPaste(): void
    {
        if (trim($this->smartPasteText) === '') {
            $this->addError('smartPasteText', 'Tempelkan blok teks soal dari Word terlebih dahulu.');

            return;
        }

        $normalizedDefaultPoin = str_replace(',', '.', trim((string) $this->poin));
        $defaultPoin = ($normalizedDefaultPoin !== '' && is_numeric($normalizedDefaultPoin) && (float) $normalizedDefaultPoin >= 0.01)
            ? (float) $normalizedDefaultPoin
            : 2.0;

        $parser = app(WordTextQuestionParser::class);
        $parsed = $parser->parseSingle($this->smartPasteText, $defaultPoin);

        if ($parsed === null || ($parsed['pertanyaan'] === '' && empty($parsed['opsis']))) {
            $this->addError('smartPasteText', 'Teks belum dapat dikenali sebagai soal. Pastikan memuat pertanyaan atau opsi A, B, C, D.');

            return;
        }

        $this->tipe = $parsed['tipe'];
        $this->pertanyaan = $parsed['pertanyaan'];
        $this->poin = (float) $parsed['poin'];
        $this->pembahasan = $parsed['pembahasan'] ?? '';

        if (in_array($this->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'], true)) {
            $this->opsis = [];
            $this->opsiMediaFiles = [];
            $firstCorrect = 0;
            $foundCorrect = false;

            foreach ($parsed['opsis'] as $idx => $op) {
                $isBenar = (bool) ($op['is_benar'] ?? false);
                if ($isBenar && ! $foundCorrect) {
                    $firstCorrect = $idx;
                    $foundCorrect = true;
                }

                $this->opsis[] = [
                    'label' => $op['label'],
                    'teks' => $op['teks'],
                    'media_path' => null,
                    'is_benar' => $isBenar,
                ];
            }

            // Pastikan minimal 2 opsi tersedia untuk tipe pilihan
            if (count($this->opsis) < 2) {
                $this->initDefaultOptions();
            } else {
                $this->singleCorrectIndex = $firstCorrect;
            }
            $this->kunci_jawaban_singkat = '';
        } else {
            $this->opsis = [];
            $this->opsiMediaFiles = [];
            $this->kunci_jawaban_singkat = $parsed['kunci_jawaban_singkat'] ?? '';
        }

        $this->isSmartPasteOpen = false;
        $this->smartPasteText = '';

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Smart Paste Diterapkan',
            'message' => 'Pertanyaan, opsi jawaban, dan kunci berhasil dipisahkan ke formulir.',
        ]);
    }

    public function initDefaultOptions()
    {
        if ($this->tipe === 'pilihan_ganda' || $this->tipe === 'pilihan_ganda_kompleks') {
            $labels = ['A', 'B', 'C', 'D', 'E'];
            $this->opsis = [];
            foreach ($labels as $i => $l) {
                $this->opsis[] = [
                    'label' => $l,
                    'teks' => '',
                    'media_path' => null,
                    'is_benar' => $i === 0,
                ];
            }
            $this->singleCorrectIndex = 0;
            $this->opsiMediaFiles = [];
        } elseif ($this->tipe === 'benar_salah') {
            $this->opsis = [
                ['label' => 'Benar', 'teks' => 'Pernyataan Benar', 'media_path' => null, 'is_benar' => true],
                ['label' => 'Salah', 'teks' => 'Pernyataan Salah', 'media_path' => null, 'is_benar' => false],
            ];
            $this->singleCorrectIndex = 0;
            $this->opsiMediaFiles = [];
        } elseif ($this->tipe === 'penjodohan') {
            $this->opsis = [];
            for ($i = 1; $i <= 3; $i++) {
                $this->opsis[] = [
                    'label' => (string) $i,
                    'teks' => '',
                    'pair_teks' => '',
                    'media_path' => null,
                    'is_benar' => true,
                ];
            }
            $this->singleCorrectIndex = null;
            $this->opsiMediaFiles = [];
        } elseif ($this->tipe === 'matrik_benar_salah') {
            $this->opsis = [
                ['label' => '1', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => true],
                ['label' => '2', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => false],
                ['label' => '3', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => true],
            ];
            $this->singleCorrectIndex = null;
            $this->opsiMediaFiles = [];
        } elseif ($this->tipe === 'mengurutkan') {
            $this->opsis = [
                ['label' => '1', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => true],
                ['label' => '2', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => true],
                ['label' => '3', 'teks' => '', 'pair_teks' => '', 'media_path' => null, 'is_benar' => true],
            ];
            $this->singleCorrectIndex = null;
            $this->opsiMediaFiles = [];
        } elseif (in_array($this->tipe, ['pg_kategori', 'klasifikasi'], true)) {
            $this->categories = $this->tipe === 'klasifikasi'
                ? ['Kelompok A', 'Kelompok B']
                : ['Sesuai', 'Tidak Sesuai'];
            $defaultCat = $this->categories[0];
            $this->opsis = [
                ['label' => '1', 'teks' => '', 'pair_teks' => $defaultCat, 'media_path' => null, 'is_benar' => true],
                ['label' => '2', 'teks' => '', 'pair_teks' => $this->categories[1], 'media_path' => null, 'is_benar' => true],
                ['label' => '3', 'teks' => '', 'pair_teks' => $defaultCat, 'media_path' => null, 'is_benar' => true],
            ];
            $this->singleCorrectIndex = null;
            $this->opsiMediaFiles = [];
        } elseif ($this->tipe === 'penjodohan_banyak') {
            $this->opsis = [];
            $this->opsiMediaFiles = [];
            $this->multiRights = [
                ['label' => 'R1', 'teks' => ''],
                ['label' => 'R2', 'teks' => ''],
                ['label' => 'R3', 'teks' => ''],
            ];
            $this->multiLefts = [
                ['label' => 'L1', 'teks' => '', 'targets' => ['R1']],
                ['label' => 'L2', 'teks' => '', 'targets' => ['R2', 'R3']],
            ];
        } else {
            $this->opsis = [];
            $this->opsiMediaFiles = [];
        }
    }

    /**
     * @param  Collection<int, SoalOpsi>  $opsis
     */
    private function hydrateMultiMatchOptions($opsis): void
    {
        $lefts = [];
        $rights = [];

        foreach ($opsis as $op) {
            if ($op->is_benar) {
                $decoded = json_decode((string) $op->pair_teks, true);
                $lefts[] = [
                    'label' => (string) ($op->label ?: 'L'.(count($lefts) + 1)),
                    'teks' => (string) $op->teks,
                    'targets' => is_array($decoded) ? array_values(array_map('strval', $decoded)) : [],
                ];
            } else {
                $rights[] = [
                    'label' => (string) ($op->label ?: 'R'.(count($rights) + 1)),
                    'teks' => (string) $op->teks,
                ];
            }
        }

        if ($rights === [] || $lefts === []) {
            $this->initDefaultOptions();

            return;
        }

        $this->multiLefts = $lefts;
        $this->multiRights = $rights;
    }

    public function addMatrixRow(): void
    {
        $nextNo = count($this->opsis) + 1;
        $this->opsis[] = [
            'label' => (string) $nextNo,
            'teks' => '',
            'pair_teks' => '',
            'media_path' => null,
            'is_benar' => true,
        ];
    }

    public function removeMatrixRow(int $index): void
    {
        if (count($this->opsis) <= 2 || ! isset($this->opsis[$index])) {
            return;
        }
        unset($this->opsis[$index]);
        $this->opsis = array_values($this->opsis);
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['label'] = (string) ($i + 1);
        }
    }

    public function setMatrixRowTruth(int $index, bool $isBenar): void
    {
        if (isset($this->opsis[$index])) {
            $this->opsis[$index]['is_benar'] = $isBenar;
        }
    }

    public function addOrderItem(): void
    {
        $nextNo = count($this->opsis) + 1;
        $this->opsis[] = [
            'label' => (string) $nextNo,
            'teks' => '',
            'pair_teks' => '',
            'media_path' => null,
            'is_benar' => true,
        ];
    }

    public function removeOrderItem(int $index): void
    {
        if (count($this->opsis) <= 2 || ! isset($this->opsis[$index])) {
            return;
        }
        unset($this->opsis[$index]);
        $this->opsis = array_values($this->opsis);
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['label'] = (string) ($i + 1);
        }
    }

    public function moveOrderItemUp(int $index): void
    {
        if ($index <= 0 || ! isset($this->opsis[$index])) {
            return;
        }
        $temp = $this->opsis[$index - 1];
        $this->opsis[$index - 1] = $this->opsis[$index];
        $this->opsis[$index] = $temp;
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['label'] = (string) ($i + 1);
        }
    }

    public function moveOrderItemDown(int $index): void
    {
        if (! isset($this->opsis[$index + 1])) {
            return;
        }
        $temp = $this->opsis[$index + 1];
        $this->opsis[$index + 1] = $this->opsis[$index];
        $this->opsis[$index] = $temp;
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['label'] = (string) ($i + 1);
        }
    }

    public function addCategoryColumn(): void
    {
        if (count($this->categories) >= 5) {
            return;
        }
        $this->categories[] = 'Kategori '.(count($this->categories) + 1);
    }

    public function removeCategoryColumn(int $index): void
    {
        if (count($this->categories) <= 2 || ! isset($this->categories[$index])) {
            return;
        }
        $removed = $this->categories[$index];
        unset($this->categories[$index]);
        $this->categories = array_values($this->categories);
        $fallback = $this->categories[0] ?? '';

        foreach ($this->opsis as $i => $op) {
            if (($op['pair_teks'] ?? '') === $removed) {
                $this->opsis[$i]['pair_teks'] = $fallback;
            }
        }
    }

    public function addCategoryRow(): void
    {
        $nextNo = count($this->opsis) + 1;
        $this->opsis[] = [
            'label' => (string) $nextNo,
            'teks' => '',
            'pair_teks' => $this->categories[0] ?? '',
            'media_path' => null,
            'is_benar' => true,
        ];
    }

    public function removeCategoryRow(int $index): void
    {
        if (count($this->opsis) <= 2 || ! isset($this->opsis[$index])) {
            return;
        }
        unset($this->opsis[$index]);
        $this->opsis = array_values($this->opsis);
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['label'] = (string) ($i + 1);
        }
    }

    public function addMultiLeft(): void
    {
        $nextNo = count($this->multiLefts) + 1;
        $firstRight = $this->multiRights[0]['label'] ?? 'R1';
        $this->multiLefts[] = [
            'label' => 'L'.$nextNo,
            'teks' => '',
            'targets' => [$firstRight],
        ];
    }

    public function removeMultiLeft(int $index): void
    {
        if (count($this->multiLefts) <= 2 || ! isset($this->multiLefts[$index])) {
            return;
        }
        unset($this->multiLefts[$index]);
        $this->multiLefts = array_values($this->multiLefts);
        foreach ($this->multiLefts as $i => $item) {
            $this->multiLefts[$i]['label'] = 'L'.($i + 1);
        }
    }

    public function toggleMultiLeftTarget(int $leftIndex, string $rightLabel): void
    {
        if (! isset($this->multiLefts[$leftIndex])) {
            return;
        }
        $targets = (array) ($this->multiLefts[$leftIndex]['targets'] ?? []);
        if (in_array($rightLabel, $targets, true)) {
            $targets = array_values(array_filter($targets, fn (string $t) => $t !== $rightLabel));
        } else {
            $targets[] = $rightLabel;
        }
        $this->multiLefts[$leftIndex]['targets'] = $targets;
    }

    public function addMultiRight(): void
    {
        $nextNo = count($this->multiRights) + 1;
        $this->multiRights[] = [
            'label' => 'R'.$nextNo,
            'teks' => '',
        ];
    }

    public function removeMultiRight(int $index): void
    {
        if (count($this->multiRights) <= 2 || ! isset($this->multiRights[$index])) {
            return;
        }
        unset($this->multiRights[$index]);
        $this->multiRights = array_values($this->multiRights);

        // Susun ulang label R1, R2... dan perbarui referensi target agar konsisten
        $oldToNew = [];
        foreach ($this->multiRights as $i => $item) {
            $newLabel = 'R'.($i + 1);
            $oldToNew[$item['label']] = $newLabel;
            $this->multiRights[$i]['label'] = $newLabel;
        }

        foreach ($this->multiLefts as $lIdx => $left) {
            $remapped = [];
            foreach ((array) ($left['targets'] ?? []) as $t) {
                if (isset($oldToNew[$t])) {
                    $remapped[] = $oldToNew[$t];
                }
            }
            $this->multiLefts[$lIdx]['targets'] = array_values(array_unique($remapped));
        }
    }

    public function openWacanaModal(): void
    {
        $this->reset(['newWacanaJudul', 'newWacanaKonten', 'newWacanaMediaFile']);
        $this->resetValidation(['newWacanaJudul', 'newWacanaKonten', 'newWacanaMediaFile']);
        $this->isWacanaModalOpen = true;
    }

    public function closeWacanaModal(): void
    {
        $this->isWacanaModalOpen = false;
    }

    public function saveQuickWacana(): void
    {
        $this->validate([
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'newWacanaJudul' => ['required', 'string', 'max:200'],
            'newWacanaKonten' => ['required', 'string'],
            'newWacanaMediaFile' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072'],
        ], [
            'newWacanaJudul.required' => 'Judul wacana wajib diisi.',
            'newWacanaKonten.required' => 'Isi teks wacana wajib diisi.',
        ]);

        $mediaPath = null;
        if ($this->newWacanaMediaFile) {
            $mediaPath = app(ImageOptimizerService::class)->convertToWebp($this->newWacanaMediaFile, 'soal_images', 1200, 82, 'public');
        }

        $wacana = Wacana::create([
            'guru_id' => Auth::id(),
            'mata_pelajaran_id' => $this->mata_pelajaran_id,
            'kategori_soal_id' => $this->kategori_soal_id ?: null,
            'judul' => trim($this->newWacanaJudul),
            'konten' => trim($this->newWacanaKonten),
            'media_path' => $mediaPath,
        ]);

        $this->wacana_id = $wacana->id;
        $this->wacana_urutan = 1;
        $this->closeWacanaModal();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Wacana Dibuat',
            'message' => "Wacana '{$wacana->judul}' berhasil dibuat dan dipilih sebagai induk soal ini.",
        ]);
    }

    public function addMatchPair(): void
    {
        $pairCount = collect($this->opsis)->where('is_benar', true)->count();
        $this->opsis[] = [
            'label' => (string) ($pairCount + 1),
            'teks' => '',
            'pair_teks' => '',
            'media_path' => null,
            'is_benar' => true,
        ];
        $this->renumberMatchItems();
    }

    public function addMatchDistractor(): void
    {
        $distractorCount = collect($this->opsis)->where('is_benar', false)->count();
        $this->opsis[] = [
            'label' => 'P'.($distractorCount + 1),
            'teks' => '',
            'pair_teks' => '',
            'media_path' => null,
            'is_benar' => false,
        ];
        $this->renumberMatchItems();
    }

    public function removeMatchItem(int $index): void
    {
        if (! isset($this->opsis[$index])) {
            return;
        }

        if ($this->opsis[$index]['is_benar']) {
            $pairCount = collect($this->opsis)->where('is_benar', true)->count();
            if ($pairCount <= 2) {
                return;
            }
        }

        $this->removeOptionMedia($index);
        unset($this->opsis[$index]);
        $this->opsis = array_values($this->opsis);
        $this->renumberMatchItems();
    }

    private function renumberMatchItems(): void
    {
        $pairNo = 1;
        $distractorNo = 1;
        foreach ($this->opsis as $i => $op) {
            if (! empty($op['is_benar'])) {
                $this->opsis[$i]['label'] = (string) ($pairNo++);
            } else {
                $this->opsis[$i]['label'] = 'P'.($distractorNo++);
            }
        }
    }

    public function setSingleCorrect(int $index)
    {
        $this->singleCorrectIndex = $index;
        foreach ($this->opsis as $i => $op) {
            $this->opsis[$i]['is_benar'] = ($i === $index);
        }
    }

    public function toggleComplexCorrect(int $index)
    {
        if (isset($this->opsis[$index])) {
            $this->opsis[$index]['is_benar'] = ! $this->opsis[$index]['is_benar'];
        }
    }

    public function addOption()
    {
        $count = count($this->opsis);
        $labels = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $nextLabel = $labels[$count] ?? chr(65 + $count);

        $this->opsis[] = [
            'label' => $nextLabel,
            'teks' => '',
            'media_path' => null,
            'is_benar' => false,
        ];
    }

    public function removeOption(int $index)
    {
        if (count($this->opsis) > 2) {
            $this->removeOptionMedia($index);
            unset($this->opsis[$index]);
            $this->opsis = array_values($this->opsis);

            // Susun ulang index array file gambar
            $newMediaFiles = [];
            foreach ($this->opsiMediaFiles as $i => $file) {
                if ($i < $index) {
                    $newMediaFiles[$i] = $file;
                } elseif ($i > $index) {
                    $newMediaFiles[$i - 1] = $file;
                }
            }
            $this->opsiMediaFiles = $newMediaFiles;

            if ($this->singleCorrectIndex >= count($this->opsis)) {
                $this->singleCorrectIndex = 0;
            }
        }
    }

    public function removeOptionMedia(int $index): void
    {
        if (isset($this->opsis[$index]['media_path']) && $this->opsis[$index]['media_path']) {
            if (Storage::disk('public')->exists($this->opsis[$index]['media_path'])) {
                Storage::disk('public')->delete($this->opsis[$index]['media_path']);
            }
            $this->opsis[$index]['media_path'] = null;
        }

        if (isset($this->opsiMediaFiles[$index])) {
            unset($this->opsiMediaFiles[$index]);
        }
    }

    public function removeMedia()
    {
        if ($this->existingMediaPath && Storage::disk('public')->exists($this->existingMediaPath)) {
            Storage::disk('public')->delete($this->existingMediaPath);
        }
        $this->existingMediaPath = null;
        $this->mediaFile = null;

        if ($this->soalId) {
            Soal::where('id', $this->soalId)->update(['media_path' => null]);
        }
    }

    public function save()
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', $this->soalId ? 'update' : 'create'), 403, 'Peran Anda tidak memiliki izin menyimpan Bank Soal.');
        $this->poin = str_replace(',', '.', trim((string) $this->poin));
        $this->validate();

        $paramConfig = null;
        if ($this->is_dynamic) {
            $paramConfig = $this->buildParamConfig();
            $optionTemplates = [];
            foreach ($this->opsis as $op) {
                if (! empty($op['teks'])) {
                    $optionTemplates[] = (string) $op['teks'];
                }
                if (! empty($op['pair_teks'])) {
                    $optionTemplates[] = (string) $op['pair_teks'];
                }
            }

            $validation = app(DynamicQuestionService::class)->validateConfig(
                $paramConfig,
                $this->pertanyaan,
                $optionTemplates,
                $this->kunci_jawaban_singkat,
                $this->pembahasan,
                $this->tipe
            );

            if (! $validation['valid']) {
                $this->addError('dynamicConfig', $validation['errors'][0] ?? 'Konfigurasi soal dinamis belum valid.');

                return;
            }
        }

        // Validasi khusus untuk tipe soal majemuk & numerik baru
        $cleanCategories = [];
        if (in_array($this->tipe, ['pg_kategori', 'klasifikasi'], true)) {
            $cleanCategories = array_values(array_unique(array_filter(
                array_map('trim', $this->categories),
                fn (string $c) => $c !== ''
            )));
            if (count($cleanCategories) < 2) {
                $this->addError('soalConfig', 'Tipe ini wajib memiliki minimal 2 kategori kolom.');

                return;
            }

            $validRows = array_filter($this->opsis, fn ($o) => trim((string) ($o['teks'] ?? '')) !== '');
            if (count($validRows) < 2) {
                $this->addError('soalConfig', 'Tambahkan minimal 2 butir pernyataan/item.');

                return;
            }

            foreach ($validRows as $row) {
                if (! in_array(trim((string) ($row['pair_teks'] ?? '')), $cleanCategories, true)) {
                    $this->addError('soalConfig', 'Setiap pernyataan/item wajib dipasangkan ke salah satu kategori yang tersedia.');

                    return;
                }
            }

            $paramConfig = is_array($paramConfig) ? $paramConfig : [];
            $paramConfig['categories'] = $cleanCategories;
        } elseif ($this->tipe === 'isian_angka') {
            if (! $this->is_dynamic) {
                $normNum = str_replace([',', ' '], ['.', ''], trim($this->kunci_jawaban_singkat));
                if ($normNum === '' || ! preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)$/', $normNum)) {
                    $this->addError('kunci_jawaban_singkat', 'Kunci jawaban tipe Isian Angka harus berupa angka yang valid (contoh: 12.5 atau -4).');

                    return;
                }
            }
            $paramConfig = is_array($paramConfig) ? $paramConfig : [];
            $paramConfig['tolerance'] = max(0.0, (float) str_replace(',', '.', (string) $this->numericTolerance));
        } elseif (in_array($this->tipe, ['matrik_benar_salah', 'mengurutkan'], true)) {
            $validRows = array_filter($this->opsis, fn ($o) => trim((string) ($o['teks'] ?? '')) !== '');
            if (count($validRows) < 2) {
                $this->addError('soalConfig', 'Tambahkan minimal 2 butir item.');

                return;
            }
        } elseif ($this->tipe === 'penjodohan_banyak') {
            $validRights = array_values(array_filter($this->multiRights, fn ($r) => trim((string) ($r['teks'] ?? '')) !== ''));
            $validRightLabels = array_map(fn ($r) => (string) $r['label'], $validRights);
            $validLefts = array_values(array_filter($this->multiLefts, fn ($l) => trim((string) ($l['teks'] ?? '')) !== ''));

            if (count($validRights) < 2 || count($validLefts) < 2) {
                $this->addError('soalConfig', 'Menjodohkan Banyak Pasangan membutuhkan minimal 2 premis kiri dan 2 pilihan kanan.');

                return;
            }

            foreach ($validLefts as $left) {
                $validTargets = array_intersect((array) ($left['targets'] ?? []), $validRightLabels);
                if ($validTargets === []) {
                    $this->addError('soalConfig', "Premis '{$left['teks']}' wajib memiliki minimal 1 pasangan di kolom kanan.");

                    return;
                }
            }
        }

        // Validasi kepemilikan wacana jika dipilih
        $wacanaId = $this->wacana_id ?: null;
        if ($wacanaId) {
            Wacana::where('guru_id', Auth::id())->findOrFail($wacanaId);
        }

        // Cek pembuatan kategori baru jika diinputkan
        $kategoriId = $this->kategori_soal_id ?: null;
        if (! empty($this->new_kategori)) {
            $kat = KategoriSoal::firstOrCreate([
                'mata_pelajaran_id' => $this->mata_pelajaran_id,
                'guru_id' => Auth::id(),
                'nama' => trim($this->new_kategori),
            ]);
            $kategoriId = $kat->id;
        }

        // Upload media soal: audio (auto-kompres jika ffmpeg tersedia) atau gambar (konversi WebP)
        $mediaPath = $this->existingMediaPath;
        if ($this->mediaFile) {
            if ($mediaPath && Storage::disk('public')->exists($mediaPath)) {
                Storage::disk('public')->delete($mediaPath);
            }
            if (MediaHelper::isAudioFile($this->mediaFile)) {
                $mediaPath = MediaHelper::storeAudio($this->mediaFile, 'soal_audio', 'public');
            } else {
                $optimizer = app(ImageOptimizerService::class);
                $mediaPath = $optimizer->convertToWebp($this->mediaFile, 'soal_images', 1200, 82, 'public');
            }
        }

        // Simpan / update Soal
        $soal = Soal::updateOrCreate(
            ['id' => $this->soalId],
            [
                'guru_id' => Auth::id(),
                'mata_pelajaran_id' => $this->mata_pelajaran_id,
                'kategori_soal_id' => $kategoriId,
                'wacana_id' => $wacanaId,
                'wacana_urutan' => $wacanaId ? max(1, (int) $this->wacana_urutan) : null,
                'tipe' => $this->tipe,
                'is_dynamic' => $this->is_dynamic,
                'param_config' => $paramConfig,
                'pertanyaan' => $this->pertanyaan,
                'poin' => (float) $this->poin,
                'kunci_jawaban_singkat' => in_array($this->tipe, ['isian_singkat', 'isian_angka', 'essay']) ? $this->kunci_jawaban_singkat : null,
                'media_path' => $mediaPath,
                'pembahasan' => $this->pembahasan ?: null,
            ]
        );

        // Update opsi jawaban sesuai tipe
        if ($this->tipe === 'penjodohan') {
            SoalOpsi::where('soal_id', $soal->id)->delete();
            $this->renumberMatchItems();

            foreach ($this->opsis as $urutan => $op) {
                $isPair = (bool) ($op['is_benar'] ?? true);
                $leftText = trim((string) ($op['teks'] ?? ''));
                $rightText = trim((string) ($op['pair_teks'] ?? ''));

                if ($isPair && $leftText === '' && $rightText === '') {
                    continue;
                }
                if (! $isPair && $rightText === '') {
                    continue;
                }

                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => $op['label'],
                    'teks' => $isPair ? $leftText : '',
                    'pair_teks' => $rightText,
                    'media_path' => null,
                    'is_benar' => $isPair,
                    'urutan' => $urutan + 1,
                ]);
            }
        } elseif ($this->tipe === 'penjodohan_banyak') {
            SoalOpsi::where('soal_id', $soal->id)->delete();
            $urutan = 1;
            $validRightLabels = [];

            foreach ($this->multiRights as $idx => $rItem) {
                $rTeks = trim((string) ($rItem['teks'] ?? ''));
                if ($rTeks === '') {
                    continue;
                }
                $rLabel = (string) ($rItem['label'] ?: 'R'.($idx + 1));
                $validRightLabels[] = $rLabel;
                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => $rLabel,
                    'teks' => $rTeks,
                    'pair_teks' => null,
                    'media_path' => null,
                    'is_benar' => false,
                    'urutan' => $urutan++,
                ]);
            }

            foreach ($this->multiLefts as $idx => $lItem) {
                $lTeks = trim((string) ($lItem['teks'] ?? ''));
                if ($lTeks === '') {
                    continue;
                }
                $targets = array_values(array_intersect((array) ($lItem['targets'] ?? []), $validRightLabels));
                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => (string) ($lItem['label'] ?: 'L'.($idx + 1)),
                    'teks' => $lTeks,
                    'pair_teks' => json_encode($targets) ?: '[]',
                    'media_path' => null,
                    'is_benar' => true,
                    'urutan' => $urutan++,
                ]);
            }
        } elseif (in_array($this->tipe, ['matrik_benar_salah', 'mengurutkan', 'pg_kategori', 'klasifikasi'], true)) {
            SoalOpsi::where('soal_id', $soal->id)->delete();
            $urutan = 1;
            foreach ($this->opsis as $op) {
                $teks = trim((string) ($op['teks'] ?? ''));
                if ($teks === '') {
                    continue;
                }
                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => (string) $urutan,
                    'teks' => $teks,
                    'pair_teks' => in_array($this->tipe, ['pg_kategori', 'klasifikasi'], true)
                        ? trim((string) ($op['pair_teks'] ?? ''))
                        : null,
                    'media_path' => null,
                    'is_benar' => $this->tipe === 'matrik_benar_salah' ? (bool) ($op['is_benar'] ?? false) : true,
                    'urutan' => $urutan++,
                ]);
            }
        } elseif (in_array($this->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'])) {
            // Hapus opsi lama lalu simpan ulang
            SoalOpsi::where('soal_id', $soal->id)->delete();

            $optimizer = app(ImageOptimizerService::class);

            foreach ($this->opsis as $urutan => $op) {
                $optionMediaPath = $op['media_path'] ?? null;

                // Jika ada berkas media baru (audio atau gambar) yang diunggah untuk opsi ini
                if (isset($this->opsiMediaFiles[$urutan]) && $this->opsiMediaFiles[$urutan]) {
                    if ($optionMediaPath && Storage::disk('public')->exists($optionMediaPath)) {
                        Storage::disk('public')->delete($optionMediaPath);
                    }
                    if (MediaHelper::isAudioFile($this->opsiMediaFiles[$urutan])) {
                        $optionMediaPath = MediaHelper::storeAudio($this->opsiMediaFiles[$urutan], 'soal_audio', 'public');
                    } else {
                        $optionMediaPath = $optimizer->convertToWebp($this->opsiMediaFiles[$urutan], 'soal_images', 800, 80, 'public');
                    }
                }

                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => $op['label'],
                    'teks' => $op['teks'] ?? '',
                    'media_path' => $optionMediaPath,
                    'is_benar' => (bool) $op['is_benar'],
                    'urutan' => $urutan + 1,
                ]);
            }
        } elseif (in_array($this->tipe, ['isian_singkat', 'isian_angka', 'essay'])) {
            SoalOpsi::where('soal_id', $soal->id)->delete();
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan!',
            'message' => 'Butir soal dan formula berhasil disimpan ke bank soal.',
        ]);

        return redirect()->route('guru.soal.index');
    }

    #[Layout('layouts.guru')]
    public function render()
    {
        $guruId = Auth::id();

        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        // Ambil hanya mata pelajaran yang aktif dan diampu oleh guru ini (kecuali Koordinator Semua Mapel)
        if ($currentUser?->canAccessAllMapel()) {
            $mapels = MataPelajaran::where('is_active', true)->orderBy('nama')->get();
        } else {
            $assignedMapels = MataPelajaran::where('is_active', true)
                ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
                ->orderBy('nama')
                ->get();

            $mapels = $assignedMapels->isNotEmpty()
                ? $assignedMapels
                : MataPelajaran::where('is_active', true)->orderBy('nama')->get();
        }

        if ($mapels->count() === 1 && ! $this->mata_pelajaran_id) {
            $this->mata_pelajaran_id = $mapels->first()->id;
        }

        $kategoris = KategoriSoal::where('guru_id', $guruId)
            ->when($this->mata_pelajaran_id, fn ($q) => $q->where('mata_pelajaran_id', $this->mata_pelajaran_id))
            ->orderBy('nama')
            ->get();

        $wacanas = Wacana::where('guru_id', $guruId)
            ->when($this->mata_pelajaran_id, fn ($q) => $q->where('mata_pelajaran_id', $this->mata_pelajaran_id))
            ->orderBy('judul')
            ->get();

        $selectedWacana = $this->wacana_id ? $wacanas->firstWhere('id', $this->wacana_id) : null;

        return view('livewire.guru.soal.editor', compact('mapels', 'kategoris', 'wacanas', 'selectedWacana'))
            ->with('title', ($this->soalId ? 'Edit Soal' : 'Buat Soal Baru').' - CBT Guru');
    }
}
