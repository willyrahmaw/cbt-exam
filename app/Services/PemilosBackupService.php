<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PemilosBackupService
{
    public const SCHEMA = 'cbtv3.pemilos_package';

    public const VERSION = 1;

    /**
     * Ekspor paket backup Pemilos (Event + Paslon + DPT + Agregat Suara anonim LUBERJURDIL).
     * Suara diekspor secara agregat per paslon tanpa user_id maupun timestamp agar kerahasiaan tetap terjaga.
     *
     * @return array<string, mixed>
     */
    public function exportEvent(PemilosEvent $event): array
    {
        $event->loadMissing(['kandidats', 'dpts.user:id,name,nomor_induk,nis,nomor_peserta']);

        $kandidats = $event->kandidats
            ->sortBy('no_urut')
            ->values()
            ->map(fn (PemilosKandidat $k): array => [
                'no_urut' => (int) $k->no_urut,
                'nama_ketua' => (string) $k->nama_ketua,
                'kelas_ketua' => $k->kelas_ketua,
                'nama_wakil' => $k->nama_wakil,
                'kelas_wakil' => $k->kelas_wakil,
                'tagline' => $k->tagline,
                'visi' => $k->visi,
                'misi' => $k->misi,
            ])
            ->all();

        $kandidatNoById = $event->kandidats->pluck('no_urut', 'id');

        $dpt = $event->dpts
            ->filter(fn (PemilosDpt $d) => $d->user !== null)
            ->values()
            ->map(fn (PemilosDpt $d): array => [
                'nisn' => (string) ($d->user->nomor_induk ?? ''),
                'nis' => (string) ($d->user->nis ?? ''),
                'nomor_peserta' => (string) ($d->user->nomor_peserta ?? ''),
                'nama' => (string) $d->user->name,
                'token' => $d->token,
                'is_eligible' => (bool) $d->is_eligible,
                'is_voted' => (bool) $d->is_voted,
                'voted_at' => $d->voted_at?->toIso8601String(),
            ])
            ->all();

        // Agregat suara rahasia (tanpa user_id & tanpa urutan waktu per pemilih)
        $rawCounts = PemilosVote::query()
            ->where('event_id', $event->id)
            ->selectRaw('kandidat_id, COUNT(*) as total')
            ->groupBy('kandidat_id')
            ->get();

        $voteCounts = [];
        foreach ($rawCounts as $row) {
            $noUrut = $row->kandidat_id !== null
                ? (int) ($kandidatNoById[$row->kandidat_id] ?? 0)
                : null;

            $voteCounts[] = [
                'kandidat_no_urut' => $noUrut === 0 ? null : $noUrut,
                'count' => (int) $row->total,
            ];
        }

        return [
            'schema' => self::SCHEMA,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'source_school' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'event' => [
                'judul' => (string) $event->judul,
                'tahun_pelajaran' => (string) $event->tahun_pelajaran,
                'deskripsi' => $event->deskripsi,
                'waktu_mulai' => $event->waktu_mulai?->toIso8601String(),
                'waktu_selesai' => $event->waktu_selesai?->toIso8601String(),
                'status' => (string) $event->status,
                'target_pemilih' => (string) $event->target_pemilih,
                'login_mode' => (string) $event->login_mode,
                'tampilkan_hasil_live' => (bool) $event->tampilkan_hasil_live,
                'allow_abstain' => (bool) $event->allow_abstain,
            ],
            'kandidats' => $kandidats,
            'dpt' => $dpt,
            'vote_counts' => $voteCounts,
        ];
    }

    /**
     * Impor paket backup Pemilos ke event baru (tidak pernah menimpa event yang sudah ada).
     *
     * @param  array<string, mixed>  $payload
     * @return array{event_id: int, event_title: string, kandidat_count: int, dpt_matched: int, dpt_unmatched: int, votes_imported: int}
     */
    public function importPackage(array $payload, ?User $actor): array
    {
        if (($payload['schema'] ?? null) !== self::SCHEMA) {
            throw new \InvalidArgumentException('Format file tidak dikenali. Pastikan file adalah backup resmi Pemilos (.json).');
        }
        if ((int) ($payload['version'] ?? 0) !== self::VERSION) {
            throw new \InvalidArgumentException('Versi skema backup Pemilos tidak kompatibel.');
        }

        $eventData = (array) ($payload['event'] ?? []);
        $baseTitle = trim((string) ($eventData['judul'] ?? 'Pemilos Impor'));
        $tahun = trim((string) ($eventData['tahun_pelajaran'] ?? '2026/2027')) ?: '2026/2027';

        $exists = PemilosEvent::where('judul', $baseTitle)->where('tahun_pelajaran', $tahun)->exists();
        $finalTitle = $exists ? "{$baseTitle} (Impor ".now()->format('d/m H:i').')' : $baseTitle;

        $studentLookup = $this->buildStudentLookup();

        /** @var PemilosEvent|null $event */
        $event = null;
        $kandidatCount = 0;
        $dptMatched = 0;
        $dptUnmatched = 0;
        $votesImported = 0;

        $event = DB::transaction(function () use (
            $payload,
            $eventData,
            $finalTitle,
            $tahun,
            $actor,
            $studentLookup,
            &$kandidatCount,
            &$dptMatched,
            &$dptUnmatched,
            &$votesImported
        ): PemilosEvent {
            $event = PemilosEvent::create([
                'judul' => $finalTitle,
                'tahun_pelajaran' => $tahun,
                'deskripsi' => $eventData['deskripsi'] ?? null,
                'waktu_mulai' => ! empty($eventData['waktu_mulai']) ? Carbon::parse((string) $eventData['waktu_mulai']) : null,
                'waktu_selesai' => ! empty($eventData['waktu_selesai']) ? Carbon::parse((string) $eventData['waktu_selesai']) : null,
                'status' => in_array(($eventData['status'] ?? 'selesai'), ['draft', 'aktif', 'selesai'], true)
                    ? (string) $eventData['status']
                    : 'selesai',
                'target_pemilih' => in_array(($eventData['target_pemilih'] ?? 'siswa'), ['siswa', 'semua'], true)
                    ? (string) $eventData['target_pemilih']
                    : 'siswa',
                'login_mode' => in_array(($eventData['login_mode'] ?? 'token'), ['token', 'sso', 'both'], true)
                    ? (string) $eventData['login_mode']
                    : 'token',
                'tampilkan_hasil_live' => (bool) ($eventData['tampilkan_hasil_live'] ?? false),
                'allow_abstain' => (bool) ($eventData['allow_abstain'] ?? false),
                'created_by' => $actor?->id,
            ]);

            $kandidatIdByNo = [];
            foreach ((array) ($payload['kandidats'] ?? []) as $kData) {
                $noUrut = (int) ($kData['no_urut'] ?? 0);
                if ($noUrut <= 0) {
                    continue;
                }

                $kandidat = PemilosKandidat::create([
                    'event_id' => $event->id,
                    'no_urut' => $noUrut,
                    'nama_ketua' => (string) ($kData['nama_ketua'] ?? "Calon {$noUrut}"),
                    'kelas_ketua' => $kData['kelas_ketua'] ?? null,
                    'nama_wakil' => $kData['nama_wakil'] ?? null,
                    'kelas_wakil' => $kData['kelas_wakil'] ?? null,
                    'tagline' => $kData['tagline'] ?? null,
                    'visi' => $kData['visi'] ?? null,
                    'misi' => $kData['misi'] ?? null,
                ]);

                $kandidatIdByNo[$noUrut] = $kandidat->id;
                $kandidatCount++;
            }

            $seenUsers = [];
            $seenTokens = [];
            foreach ((array) ($payload['dpt'] ?? []) as $dData) {
                $student = $this->matchStudent(
                    $studentLookup,
                    $this->normIdentifier($dData['nisn'] ?? null),
                    $this->normIdentifier($dData['nis'] ?? null),
                    $this->normIdentifier($dData['nomor_peserta'] ?? null)
                );

                if (! $student || isset($seenUsers[$student->id])) {
                    $dptUnmatched++;

                    continue;
                }

                $seenUsers[$student->id] = true;
                $token = trim((string) ($dData['token'] ?? ''));
                if ($token === '' || isset($seenTokens[$token])) {
                    $token = null;
                } else {
                    $seenTokens[$token] = true;
                }

                $isVoted = (bool) ($dData['is_voted'] ?? false);
                $votedAt = ! empty($dData['voted_at']) ? Carbon::parse((string) $dData['voted_at']) : ($isVoted ? now() : null);

                PemilosDpt::create([
                    'event_id' => $event->id,
                    'user_id' => $student->id,
                    'token' => $token,
                    'is_eligible' => (bool) ($dData['is_eligible'] ?? true),
                    'is_voted' => $isVoted,
                    'voted_at' => $votedAt,
                    'token_used_at' => $isVoted ? $votedAt : null,
                ]);

                if ($isVoted) {
                    PemilosVoter::create([
                        'event_id' => $event->id,
                        'user_id' => $student->id,
                        'login_via' => 'token',
                        'voted_at' => $votedAt ?? now(),
                    ]);
                }

                $dptMatched++;
            }

            $voteRows = [];
            $now = now();
            foreach ((array) ($payload['vote_counts'] ?? []) as $vc) {
                $count = max(0, (int) ($vc['count'] ?? 0));
                if ($count === 0) {
                    continue;
                }

                $noUrut = $vc['kandidat_no_urut'] ?? null;
                $kandidatId = null;
                if ($noUrut !== null) {
                    $kandidatId = $kandidatIdByNo[(int) $noUrut] ?? null;
                    if ($kandidatId === null) {
                        continue;
                    }
                }

                for ($i = 0; $i < $count; $i++) {
                    $voteRows[] = [
                        'event_id' => $event->id,
                        'kandidat_id' => $kandidatId,
                        'voted_at' => $now,
                    ];
                }
                $votesImported += $count;
            }

            if (! empty($voteRows)) {
                foreach (array_chunk($voteRows, 500) as $chunk) {
                    PemilosVote::insert($chunk);
                }
            }

            return $event;
        });

        return [
            'event_id' => $event->id,
            'event_title' => $finalTitle,
            'kandidat_count' => $kandidatCount,
            'dpt_matched' => $dptMatched,
            'dpt_unmatched' => $dptUnmatched,
            'votes_imported' => $votesImported,
        ];
    }

    /**
     * @return array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}
     */
    protected function buildStudentLookup(): array
    {
        $lookup = ['nisn' => [], 'nis' => [], 'nomor_peserta' => []];
        $users = User::query()->get(['id', 'nomor_induk', 'nis', 'nomor_peserta']);

        foreach ($users as $user) {
            $nisn = $this->normIdentifier($user->nomor_induk);
            if ($nisn !== '') {
                $lookup['nisn'][$nisn] = $user;
            }
            $nis = $this->normIdentifier($user->nis);
            if ($nis !== '') {
                $lookup['nis'][$nis] = $user;
            }
            $noPeserta = $this->normIdentifier($user->nomor_peserta);
            if ($noPeserta !== '') {
                $lookup['nomor_peserta'][$noPeserta] = $user;
            }
        }

        return $lookup;
    }

    /**
     * @param  array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}  $lookup
     */
    protected function matchStudent(array $lookup, string $nisn, string $nis, string $noPeserta): ?User
    {
        if ($nisn !== '' && isset($lookup['nisn'][$nisn])) {
            return $lookup['nisn'][$nisn];
        }
        if ($nis !== '' && isset($lookup['nis'][$nis])) {
            return $lookup['nis'][$nis];
        }
        if ($noPeserta !== '' && isset($lookup['nomor_peserta'][$noPeserta])) {
            return $lookup['nomor_peserta'][$noPeserta];
        }

        return null;
    }

    protected function normIdentifier(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }
        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return '';
        }

        return mb_strtolower($str);
    }
}
