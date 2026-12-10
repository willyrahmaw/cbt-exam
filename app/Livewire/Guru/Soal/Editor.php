<?php

namespace App\Livewire\Guru\Soal;

use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Services\DynamicQuestionService;
use App\Services\ImageOptimizerService;
use App\Services\WordTextQuestionParser;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\UploadedFile;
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
            'new_kategori' => ['nullable', 'string', 'max:100'],
            'tipe' => ['required', 'in:pilihan_ganda,pilihan_ganda_kompleks,benar_salah,isian_singkat,essay,penjodohan'],
            'pertanyaan' => ['required', 'string'],
            'poin' => ['required', 'numeric', 'min:0.01'],
            'kunci_jawaban_singkat' => ['nullable', 'string'],
            'pembahasan' => ['nullable', 'string'],
            'mediaFile' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072'], // Max 3MB
            'opsis.*.teks' => ['nullable', 'string'],
            'opsis.*.pair_teks' => ['nullable', 'string'],
            'opsiMediaFiles.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072'],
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
            'mediaFile.image' => 'Berkas media harus berupa gambar.',
            'mediaFile.max' => 'Ukuran gambar maksimal 3MB.',
            'opsiMediaFiles.*.image' => 'Berkas gambar opsi harus berupa gambar yang valid.',
            'opsiMediaFiles.*.mimes' => 'Format gambar opsi harus jpeg, png, jpg, webp, atau gif.',
            'opsiMediaFiles.*.max' => 'Ukuran gambar opsi maksimal 3MB.',
        ];
    }

    public function mount(?int $soal = null)
    {
        if ($soal) {
            $existing = Soal::with('opsis')->findOrFail($soal);
            $this->authorize('update', $existing);

            $this->soalId = $existing->id;
            $this->mata_pelajaran_id = $existing->mata_pelajaran_id;
            $this->kategori_soal_id = $existing->kategori_soal_id;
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

            // Load opsi jika ada
            if ($existing->opsis->isNotEmpty()) {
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
        } else {
            $this->opsis = [];
            $this->opsiMediaFiles = [];
        }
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

        // Upload dan konversi media otomatis ke WebP jika ada berkas baru
        $mediaPath = $this->existingMediaPath;
        if ($this->mediaFile) {
            if ($mediaPath && Storage::disk('public')->exists($mediaPath)) {
                Storage::disk('public')->delete($mediaPath);
            }
            $optimizer = app(ImageOptimizerService::class);
            $mediaPath = $optimizer->convertToWebp($this->mediaFile, 'soal_images', 1200, 82, 'public');
        }

        // Simpan / update Soal
        $soal = Soal::updateOrCreate(
            ['id' => $this->soalId],
            [
                'guru_id' => Auth::id(),
                'mata_pelajaran_id' => $this->mata_pelajaran_id,
                'kategori_soal_id' => $kategoriId,
                'tipe' => $this->tipe,
                'is_dynamic' => $this->is_dynamic,
                'param_config' => $paramConfig,
                'pertanyaan' => $this->pertanyaan,
                'poin' => (float) $this->poin,
                'kunci_jawaban_singkat' => in_array($this->tipe, ['isian_singkat', 'essay']) ? $this->kunci_jawaban_singkat : null,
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
        } elseif (in_array($this->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'])) {
            // Hapus opsi lama lalu simpan ulang
            SoalOpsi::where('soal_id', $soal->id)->delete();

            $optimizer = app(ImageOptimizerService::class);

            foreach ($this->opsis as $urutan => $op) {
                $optionMediaPath = $op['media_path'] ?? null;

                // Jika ada berkas gambar baru yang diunggah untuk opsi ini
                if (isset($this->opsiMediaFiles[$urutan]) && $this->opsiMediaFiles[$urutan]) {
                    if ($optionMediaPath && Storage::disk('public')->exists($optionMediaPath)) {
                        Storage::disk('public')->delete($optionMediaPath);
                    }
                    $optionMediaPath = $optimizer->convertToWebp($this->opsiMediaFiles[$urutan], 'soal_images', 800, 80, 'public');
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
        } elseif (in_array($this->tipe, ['isian_singkat', 'essay'])) {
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

        // Ambil hanya mata pelajaran yang aktif dan diampu oleh guru ini
        $assignedMapels = MataPelajaran::where('is_active', true)
            ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
            ->orderBy('nama')
            ->get();

        $mapels = $assignedMapels->isNotEmpty()
            ? $assignedMapels
            : MataPelajaran::where('is_active', true)->orderBy('nama')->get();

        if ($assignedMapels->count() === 1 && ! $this->mata_pelajaran_id) {
            $this->mata_pelajaran_id = $assignedMapels->first()->id;
        }

        $kategoris = KategoriSoal::where('guru_id', $guruId)
            ->when($this->mata_pelajaran_id, fn ($q) => $q->where('mata_pelajaran_id', $this->mata_pelajaran_id))
            ->orderBy('nama')
            ->get();

        return view('livewire.guru.soal.editor', compact('mapels', 'kategoris'))
            ->with('title', ($this->soalId ? 'Edit Soal' : 'Buat Soal Baru').' - CBT Guru');
    }
}
