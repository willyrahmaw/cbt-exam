<?php

namespace App\Livewire\Guru\Soal\Concerns;

use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Services\SoalBulkImportService;
use App\Services\WordDocxParser;
use App\Services\WordTextQuestionParser;
use Illuminate\Support\Facades\Auth;

trait HandlesWordImportAndPaste
{
    // --- STATE MODAL 1: IMPORT DOKUMEN WORD (.DOCX) ---
    public bool $isWordDocxModalOpen = false;

    public mixed $wordDocxFile = null;

    public ?int $wordTargetMapelId = null;

    public ?int $wordTargetKategoriId = null;

    public string|int|float|null $wordDefaultPoin = '2.0';

    public string $wordPreviewMode = '';

    public array $wordParsedItems = [];

    public array $wordImportErrors = [];

    // --- STATE MODAL 2: COPAS TEKS SOAL DARI WORD ---
    public bool $isWordPasteModalOpen = false;

    public string $pasteWordText = '';

    public ?int $pasteTargetMapelId = null;

    public ?int $pasteTargetKategoriId = null;

    public string|int|float|null $pasteDefaultPoin = '2.0';

    public array $pasteParsedItems = [];

    public array $pasteImportErrors = [];

    protected function parsePositiveFloat(string|int|float|null $value, float $fallback = 2.0): float
    {
        $normalized = str_replace(',', '.', trim((string) $value));
        if ($normalized !== '' && is_numeric($normalized) && (float) $normalized >= 0.01) {
            return round((float) $normalized, 2);
        }

        return $fallback;
    }

    protected function resolveDefaultTargetMapelId(): ?int
    {
        if (property_exists($this, 'paket') && $this->paket instanceof KategoriSoal) {
            return $this->paket->mata_pelajaran_id;
        }

        if (property_exists($this, 'filterMapelId') && $this->filterMapelId) {
            return $this->filterMapelId;
        }

        $guruId = Auth::id();

        return MataPelajaran::where('is_active', true)
            ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
            ->value('id')
            ?? MataPelajaran::where('is_active', true)->value('id');
    }

    protected function resolveEffectiveTarget(?int $mapelId, ?int $kategoriId): array
    {
        if (property_exists($this, 'paket') && $this->paket instanceof KategoriSoal) {
            return [$this->paket->mata_pelajaran_id, $this->paket->id];
        }

        return [$mapelId, $kategoriId ?: null];
    }

    // =========================================================================
    // MODAL 1: IMPORT DOKUMEN WORD (.DOCX)
    // =========================================================================

    public function openWordDocxModal(): void
    {
        abort_unless(Auth::user()?->canManageCentralExam(), 403, 'Hanya Koordinator / Admin yang diizinkan mengupload soal.');
        $this->reset([
            'wordDocxFile',
            'wordPreviewMode',
            'wordParsedItems',
            'wordImportErrors',
        ]);
        $this->wordDefaultPoin = '2.0';
        $this->wordTargetMapelId = $this->resolveDefaultTargetMapelId();
        $this->wordTargetKategoriId = (property_exists($this, 'paket') && $this->paket instanceof KategoriSoal)
            ? $this->paket->id
            : (property_exists($this, 'filterKategoriId') ? $this->filterKategoriId : null);
        $this->isWordDocxModalOpen = true;
    }

    public function closeWordDocxModal(): void
    {
        $this->isWordDocxModalOpen = false;
        $this->reset([
            'wordDocxFile',
            'wordPreviewMode',
            'wordParsedItems',
            'wordImportErrors',
        ]);
    }

    public function updatedWordDocxFile(): void
    {
        $this->wordParsedItems = [];
        $this->wordImportErrors = [];
        $this->wordPreviewMode = '';

        if (! $this->wordDocxFile) {
            return;
        }

        $this->validate([
            'wordDocxFile' => ['required', 'file', 'extensions:docx', 'max:10240'],
        ], [
            'wordDocxFile.extensions' => 'Berkas harus berformat Microsoft Word (.docx).',
            'wordDocxFile.max' => 'Ukuran berkas .docx maksimal 10MB.',
        ]);

        $parser = app(WordDocxParser::class);
        $result = $parser->parse($this->wordDocxFile->getRealPath(), $this->parsePositiveFloat($this->wordDefaultPoin));

        $this->wordPreviewMode = $result['mode'];
        $this->wordParsedItems = $this->stripBinaryRefsForPreview($result['items']);
        $this->wordImportErrors = $result['errors'];
    }

    public function updatedWordDefaultPoin(): void
    {
        if ($this->wordDocxFile) {
            $this->updatedWordDocxFile();
        }
    }

    public function processWordDocxImport(): void
    {
        abort_unless(Auth::user()?->canManageCentralExam(), 403, 'Hanya Koordinator / Admin yang diizinkan mengupload soal.');
        [$mapelId, $kategoriId] = $this->resolveEffectiveTarget($this->wordTargetMapelId, $this->wordTargetKategoriId);
        $this->wordTargetMapelId = $mapelId;
        $this->wordDefaultPoin = str_replace(',', '.', trim((string) $this->wordDefaultPoin));

        $this->validate([
            'wordTargetMapelId' => ['required', 'exists:mata_pelajaran,id'],
            'wordDocxFile' => ['required', 'file', 'extensions:docx', 'max:10240'],
            'wordDefaultPoin' => ['required', 'numeric', 'min:0.01'],
        ], [
            'wordTargetMapelId.required' => 'Mata pelajaran tujuan wajib dipilih.',
            'wordDocxFile.required' => 'Pilih berkas .docx terlebih dahulu.',
            'wordDocxFile.extensions' => 'Format berkas harus .docx.',
            'wordDocxFile.max' => 'Ukuran berkas .docx maksimal 10MB.',
            'wordDefaultPoin.numeric' => 'Poin default harus berupa angka desimal (misal: 1.0 atau 2.5).',
            'wordDefaultPoin.min' => 'Poin default minimal 0.01.',
        ]);

        $parser = app(WordDocxParser::class);
        $parsed = $parser->parse($this->wordDocxFile->getRealPath(), (float) $this->wordDefaultPoin);

        if (empty($parsed['items'])) {
            $this->wordImportErrors = ! empty($parsed['errors'])
                ? $parsed['errors']
                : ['Tidak ada butir soal yang dapat diimpor dari berkas .docx tersebut.'];

            return;
        }

        $importer = app(SoalBulkImportService::class);
        $result = $importer->import(
            (int) Auth::id(),
            (int) $mapelId,
            $kategoriId,
            $parsed['items'],
            $parsed['media_binaries']
        );

        $this->wordImportErrors = array_merge($parsed['errors'], $result['errors']);
        $imported = $result['importedCount'];

        if ($imported > 0 && empty($this->wordImportErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Import Word Berhasil',
                'message' => "Berhasil mengimpor {$imported} butir soal (beserta gambar jika ada) dari dokumen .docx.",
            ]);
            $this->closeWordDocxModal();
        } elseif ($imported > 0) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Import Word Sebagian Berhasil',
                'message' => "{$imported} soal berhasil disimpan, namun ada ".count($this->wordImportErrors).' catatan/kendala.',
            ]);
        }
    }

    // =========================================================================
    // MODAL 2: COPAS TEKS SOAL LANGSUNG DARI WORD
    // =========================================================================

    public function openWordPasteModal(): void
    {
        abort_unless(Auth::user()?->canManageCentralExam(), 403, 'Hanya Koordinator / Admin yang diizinkan mengupload soal.');
        $this->reset([
            'pasteWordText',
            'pasteParsedItems',
            'pasteImportErrors',
        ]);
        $this->pasteDefaultPoin = '2.0';
        $this->pasteTargetMapelId = $this->resolveDefaultTargetMapelId();
        $this->pasteTargetKategoriId = (property_exists($this, 'paket') && $this->paket instanceof KategoriSoal)
            ? $this->paket->id
            : (property_exists($this, 'filterKategoriId') ? $this->filterKategoriId : null);
        $this->isWordPasteModalOpen = true;
    }

    public function closeWordPasteModal(): void
    {
        $this->isWordPasteModalOpen = false;
        $this->reset([
            'pasteWordText',
            'pasteParsedItems',
            'pasteImportErrors',
        ]);
    }

    public function updatedPasteWordText(): void
    {
        $this->previewPasteWord();
    }

    public function updatedPasteDefaultPoin(): void
    {
        $this->previewPasteWord();
    }

    public function previewPasteWord(): void
    {
        $this->pasteParsedItems = [];
        $this->pasteImportErrors = [];

        if (trim($this->pasteWordText) === '') {
            return;
        }

        $parser = app(WordTextQuestionParser::class);
        $result = $parser->parse($this->pasteWordText, $this->parsePositiveFloat($this->pasteDefaultPoin));

        $this->pasteParsedItems = $this->stripBinaryRefsForPreview($result['items']);
        $this->pasteImportErrors = $result['errors'];
    }

    public function fillPasteWordExample(): void
    {
        $this->pasteWordText = <<<'TEXT'
1. Ibu kota negara Indonesia adalah ...
A. Bandung
B. Surabaya
C. Jakarta
D. Medan
E. Makassar
Kunci: C
Pembahasan: Jakarta merupakan ibu kota negara Republik Indonesia sesuai ketentuan yang berlaku.

2. Manakah di bawah ini yang termasuk bilangan prima?
A. 2
B. 4
C. 5
D. 9
Kunci: A, C
Poin: 3

3. Planet terbesar di tata surya kita adalah Jupiter.
Tipe: benar_salah
Kunci: Benar
TEXT;
        $this->previewPasteWord();
    }

    public function processWordPasteImport(): void
    {
        abort_unless(Auth::user()?->canManageCentralExam(), 403, 'Hanya Koordinator / Admin yang diizinkan mengupload soal.');
        [$mapelId, $kategoriId] = $this->resolveEffectiveTarget($this->pasteTargetMapelId, $this->pasteTargetKategoriId);
        $this->pasteTargetMapelId = $mapelId;
        $this->pasteDefaultPoin = str_replace(',', '.', trim((string) $this->pasteDefaultPoin));

        $this->validate([
            'pasteTargetMapelId' => ['required', 'exists:mata_pelajaran,id'],
            'pasteWordText' => ['required', 'string', 'min:5'],
            'pasteDefaultPoin' => ['required', 'numeric', 'min:0.01'],
        ], [
            'pasteTargetMapelId.required' => 'Mata pelajaran tujuan wajib dipilih.',
            'pasteWordText.required' => 'Tempelkan teks soal dari Word terlebih dahulu.',
            'pasteDefaultPoin.numeric' => 'Poin default harus berupa angka desimal (misal: 1.0 atau 2.5).',
            'pasteDefaultPoin.min' => 'Poin default minimal 0.01.',
        ]);

        $parser = app(WordTextQuestionParser::class);
        $parsed = $parser->parse($this->pasteWordText, (float) $this->pasteDefaultPoin);

        if (empty($parsed['items'])) {
            $this->pasteImportErrors = ! empty($parsed['errors'])
                ? $parsed['errors']
                : ['Tidak ada butir soal yang berhasil dikenali.'];

            return;
        }

        $importer = app(SoalBulkImportService::class);
        $result = $importer->import(
            (int) Auth::id(),
            (int) $mapelId,
            $kategoriId,
            $parsed['items']
        );

        $this->pasteImportErrors = array_merge($parsed['errors'], $result['errors']);
        $imported = $result['importedCount'];

        if ($imported > 0 && empty($this->pasteImportErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Soal Berhasil Disimpan',
                'message' => "Berhasil menyimpan {$imported} butir soal dari hasil copy-paste Word.",
            ]);
            $this->closeWordPasteModal();
        } elseif ($imported > 0) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Sebagian Soal Disimpan',
                'message' => "{$imported} soal tersimpan, namun ada ".count($this->pasteImportErrors).' baris yang bermasalah.',
            ]);
        }
    }

    /**
     * Siapkan struktur pratinjau ringan (tanpa data biner besar) agar aman diserialisasi Livewire.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function stripBinaryRefsForPreview(array $items): array
    {
        return array_map(function (array $item) {
            $item['has_media'] = ! empty($item['media_ref']);
            if (! empty($item['opsis']) && is_array($item['opsis'])) {
                $item['opsis'] = array_map(function (array $op) {
                    $op['has_media'] = ! empty($op['media_ref']);

                    return $op;
                }, $item['opsis']);
            }

            return $item;
        }, $items);
    }
}
