<?php

namespace App\Http\Controllers\Evoting;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\User;
use App\Services\NomorSuratService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function live(Request $request): View
    {
        $event = $this->resolveEvent($request);
        $data = $event ? $this->buildResultPayload($event) : null;

        return view('evoting.live', [
            'event' => $event,
            'data' => $data,
        ]);
    }

    public function liveData(Request $request): JsonResponse
    {
        $event = $this->resolveEvent($request);
        if (! $event) {
            return response()->json(['ok' => false, 'message' => 'Belum ada event pemilihan.'], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => $this->buildResultPayload($event),
        ]);
    }

    public function beritaAcara(Request $request, PemilosEvent $event): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->canManagePemilos(), 403, 'Anda tidak memiliki akses mencetak berita acara Pemilos.');

        $totalDpt = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->count();
        $totalVoted = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->where('is_voted', true)->count();
        $totalVotes = PemilosVote::where('event_id', $event->id)->count();
        $abstainVotes = PemilosVote::where('event_id', $event->id)->whereNull('kandidat_id')->count();

        $kandidats = PemilosKandidat::where('event_id', $event->id)
            ->withCount('votes')
            ->orderBy('no_urut')
            ->get()
            ->map(function (PemilosKandidat $k) use ($totalVotes): array {
                $pct = $totalVotes > 0 ? round(($k->votes_count / $totalVotes) * 100, 2) : 0;

                return [
                    'no_urut' => $k->no_urut,
                    'nama' => $k->displayName(),
                    'kelas_ketua' => $k->kelas_ketua,
                    'kelas_wakil' => $k->kelas_wakil,
                    'votes' => (int) $k->votes_count,
                    'percent' => $pct,
                ];
            });

        if ($event->allow_abstain || $abstainVotes > 0) {
            $kandidats->push([
                'no_urut' => '-',
                'nama' => 'Kotak Kosong / Abstain',
                'kelas_ketua' => null,
                'kelas_wakil' => null,
                'votes' => $abstainVotes,
                'percent' => $totalVotes > 0 ? round(($abstainVotes / $totalVotes) * 100, 2) : 0,
            ]);
        }

        $kelasBreakdown = PemilosDpt::with(['user.kelas:id,nama'])
            ->where('event_id', $event->id)
            ->where('is_eligible', true)
            ->get()
            ->groupBy(fn (PemilosDpt $d) => $d->user?->kelas?->nama ?? 'Guru / Staf')
            ->map(function ($group, string $label): array {
                $total = $group->count();
                $voted = $group->where('is_voted', true)->count();

                return [
                    'label' => $label,
                    'total' => $total,
                    'voted' => $voted,
                    'pending' => max(0, $total - $voted),
                    'percent' => $total > 0 ? round(($voted / $total) * 100, 1) : 0,
                ];
            })
            ->sortBy('label')
            ->values();

        return view('print.pemilos-berita-acara', [
            'event' => $event,
            'totalDpt' => $totalDpt,
            'totalVoted' => $totalVoted,
            'totalPending' => max(0, $totalDpt - $totalVoted),
            'participationPercent' => $totalDpt > 0 ? round(($totalVoted / $totalDpt) * 100, 2) : 0,
            'totalVotes' => $totalVotes,
            'kandidats' => $kandidats,
            'kelasBreakdown' => $kelasBreakdown,
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan'),
            'schoolHeaderPemerintah' => (string) CbtSetting::get('school_header_pemerintah', ''),
            'schoolHeaderDinas' => (string) CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN'),
            'schoolAksaraJawa' => (string) CbtSetting::get('school_aksara_jawa', ''),
            'schoolAddress' => (string) CbtSetting::get('school_address', ''),
            'schoolPhone' => (string) CbtSetting::get('school_phone', ''),
            'schoolFax' => (string) CbtSetting::get('school_fax', ''),
            'schoolEmail' => (string) CbtSetting::get('school_email', ''),
            'schoolWebsite' => (string) CbtSetting::get('school_website', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'dinasLogo' => CbtSetting::get('dinas_logo') ?: null,
            'tempatTtd' => (string) (CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: '')),
            'headmasterName' => (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'headmasterNip' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
            'ketuaPanitiaName' => (string) (User::where('is_waka_kesiswaan', true)->where('is_active', true)->value('name') ?: $user->name),
            'ketuaPanitiaNip' => (string) (User::where('is_waka_kesiswaan', true)->where('is_active', true)->value('nomor_induk') ?: '-'),
        ]);
    }

    public function bast(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->canManagePemilos(), 403, 'Anda tidak memiliki akses mencetak BAST Pemilos.');

        $events = PemilosEvent::latest('id')->get(['id', 'judul', 'tahun_pelajaran', 'status']);
        $event = $this->resolveEvent($request);

        $totalDpt = 0;
        $totalVoted = 0;
        $totalVotes = 0;
        $abstainVotes = 0;
        $kandidats = collect();
        $winner = null;
        $tiedWinners = collect();
        $isTie = false;

        if ($event) {
            $totalDpt = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->count();
            $totalVoted = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->where('is_voted', true)->count();
            $totalVotes = PemilosVote::where('event_id', $event->id)->count();
            $abstainVotes = PemilosVote::where('event_id', $event->id)->whereNull('kandidat_id')->count();

            $kandidats = PemilosKandidat::where('event_id', $event->id)
                ->withCount('votes')
                ->orderBy('no_urut')
                ->get()
                ->map(fn (PemilosKandidat $k): array => [
                    'no_urut' => $k->no_urut,
                    'nama' => $k->displayName(),
                    'kelas_ketua' => $k->kelas_ketua,
                    'kelas_wakil' => $k->kelas_wakil,
                    'votes' => (int) $k->votes_count,
                    'percent' => $totalVotes > 0 ? round(($k->votes_count / $totalVotes) * 100, 2) : 0.0,
                ]);

            $maxVotes = (int) ($kandidats->max('votes') ?? 0);
            if ($maxVotes > 0) {
                $tiedWinners = $kandidats->where('votes', $maxVotes)->values();
                $isTie = $tiedWinners->count() > 1;
                $winner = $isTie ? null : $tiedWinners->first();
            }
        }

        $wakaKesiswaan = User::where('is_waka_kesiswaan', true)->where('is_active', true)->first(['name', 'nomor_induk']);
        $nomorService = app(NomorSuratService::class);
        $queryNomorBast = trim((string) $request->query('nomor_bast', ''));
        $defaultNomorBast = $queryNomorBast !== ''
            ? $queryNomorBast
            : ($nomorService->suggest(NomorSuratService::DOC_PEMILOS_BAST) ?: ('___/BAST-PEMILOS/'.now()->format('Y')));

        return view('print.pemilos-bast', [
            'events' => $events,
            'event' => $event,
            'nomorBast' => $defaultNomorBast,
            'tanggalBast' => trim((string) $request->query('tanggal_bast', now()->translatedFormat('d F Y'))),
            'pihakPertamaNama' => trim((string) $request->query('pihak_pertama', (string) ($wakaKesiswaan?->name ?: $user->name))),
            'pihakPertamaNip' => trim((string) $request->query('pihak_pertama_nip', (string) ($wakaKesiswaan?->nomor_induk ?: '-'))),
            'pihakPertamaJabatan' => trim((string) $request->query('jabatan_pertama', 'Ketua Panitia Pemilos / Waka Kesiswaan')),
            'totalDpt' => $totalDpt,
            'totalVoted' => $totalVoted,
            'totalPending' => max(0, $totalDpt - $totalVoted),
            'participationPercent' => $totalDpt > 0 ? round(($totalVoted / $totalDpt) * 100, 2) : 0.0,
            'totalVotes' => $totalVotes,
            'abstainVotes' => $abstainVotes,
            'kandidats' => $kandidats,
            'winner' => $winner,
            'tiedWinners' => $tiedWinners,
            'isTie' => $isTie,
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan'),
            'schoolHeaderPemerintah' => (string) CbtSetting::get('school_header_pemerintah', ''),
            'schoolHeaderDinas' => (string) CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN'),
            'schoolAksaraJawa' => (string) CbtSetting::get('school_aksara_jawa', ''),
            'schoolAddress' => (string) CbtSetting::get('school_address', ''),
            'schoolPhone' => (string) CbtSetting::get('school_phone', ''),
            'schoolFax' => (string) CbtSetting::get('school_fax', ''),
            'schoolEmail' => (string) CbtSetting::get('school_email', ''),
            'schoolWebsite' => (string) CbtSetting::get('school_website', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'dinasLogo' => CbtSetting::get('dinas_logo') ?: null,
            'tempatTtd' => (string) (CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: '')),
            'headmasterName' => (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'headmasterNip' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
        ]);
    }

    public function skPenetapan(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->canManagePemilos(), 403, 'Anda tidak memiliki akses mencetak SK Penetapan Pemilos.');

        $events = PemilosEvent::latest('id')->get(['id', 'judul', 'tahun_pelajaran', 'status']);
        $event = $this->resolveEvent($request);

        $totalVotes = 0;
        $winner = null;
        $tiedWinners = collect();
        $isTie = false;

        if ($event) {
            $totalVotes = PemilosVote::where('event_id', $event->id)->count();
            $allKandidats = PemilosKandidat::where('event_id', $event->id)
                ->withCount('votes')
                ->orderByDesc('votes_count')
                ->orderBy('no_urut')
                ->get()
                ->map(fn (PemilosKandidat $top): array => [
                    'no_urut' => $top->no_urut,
                    'nama_ketua' => $top->nama_ketua,
                    'kelas_ketua' => $top->kelas_ketua,
                    'nama_wakil' => $top->nama_wakil,
                    'kelas_wakil' => $top->kelas_wakil,
                    'display_name' => $top->displayName(),
                    'votes' => (int) $top->votes_count,
                    'percent' => $totalVotes > 0 ? round(($top->votes_count / $totalVotes) * 100, 2) : 0.0,
                ]);

            $maxVotes = (int) ($allKandidats->max('votes') ?? 0);
            if ($maxVotes > 0) {
                $tiedWinners = $allKandidats->where('votes', $maxVotes)->values();
                $isTie = $tiedWinners->count() > 1;
                $winner = $isTie ? null : $tiedWinners->first();
            }
        }

        $nomorService = app(NomorSuratService::class);
        $queryNomorSk = trim((string) $request->query('nomor_sk', ''));
        $defaultNomorSk = $queryNomorSk !== ''
            ? $queryNomorSk
            : ($nomorService->suggest(NomorSuratService::DOC_PEMILOS_SK) ?: ('421.3/___/SK-OSIS/'.now()->format('Y')));

        return view('print.pemilos-sk', [
            'events' => $events,
            'event' => $event,
            'winner' => $winner,
            'tiedWinners' => $tiedWinners,
            'isTie' => $isTie,
            'totalVotes' => $totalVotes,
            'nomorSk' => $defaultNomorSk,
            'tanggalSk' => trim((string) $request->query('tanggal_sk', now()->translatedFormat('d F Y'))),
            'periode' => trim((string) $request->query('periode', $event?->tahun_pelajaran ?? CbtSetting::get('academic_year', '2026/2027'))),
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan'),
            'schoolHeaderPemerintah' => (string) CbtSetting::get('school_header_pemerintah', ''),
            'schoolHeaderDinas' => (string) CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN'),
            'schoolAksaraJawa' => (string) CbtSetting::get('school_aksara_jawa', ''),
            'schoolAddress' => (string) CbtSetting::get('school_address', ''),
            'schoolPhone' => (string) CbtSetting::get('school_phone', ''),
            'schoolFax' => (string) CbtSetting::get('school_fax', ''),
            'schoolEmail' => (string) CbtSetting::get('school_email', ''),
            'schoolWebsite' => (string) CbtSetting::get('school_website', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'dinasLogo' => CbtSetting::get('dinas_logo') ?: null,
            'tempatTtd' => (string) (CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: '')),
            'headmasterName' => (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'headmasterNip' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
        ]);
    }

    private function resolveEvent(Request $request): ?PemilosEvent
    {
        $eventId = (int) $request->query('event', 0);
        if ($eventId > 0) {
            return PemilosEvent::find($eventId);
        }

        return PemilosEvent::where('status', 'aktif')->latest('id')->first()
            ?? PemilosEvent::latest('id')->first();
    }

    /**
     * @return array{
     *   judul: string,
     *   status: string,
     *   can_show_votes: bool,
     *   total_dpt: int,
     *   total_voted: int,
     *   total_pending: int,
     *   participation_percent: float,
     *   total_votes: int,
     *   updated_at: string,
     *   kandidats: array<int, array{no_urut: int, nama: string, foto_url: string|null, votes: int, percent: float}>
     * }
     */
    private function buildResultPayload(PemilosEvent $event): array
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $canShowVotes = $event->tampilkan_hasil_live
            || $event->status === 'selesai'
            || ($authUser !== null && $authUser->isAdmin());

        $totalDpt = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->count();
        $totalVoted = PemilosDpt::where('event_id', $event->id)->where('is_eligible', true)->where('is_voted', true)->count();
        $totalVotes = $canShowVotes ? PemilosVote::where('event_id', $event->id)->count() : 0;

        $kandidats = [];
        if ($canShowVotes) {
            $kandidats = PemilosKandidat::where('event_id', $event->id)
                ->withCount('votes')
                ->orderBy('no_urut')
                ->get()
                ->map(function (PemilosKandidat $k) use ($totalVotes): array {
                    $pct = $totalVotes > 0 ? round(($k->votes_count / $totalVotes) * 100, 1) : 0.0;

                    return [
                        'no_urut' => $k->no_urut,
                        'nama' => $k->displayName(),
                        'foto_url' => $k->foto_path ? asset('storage/'.$k->foto_path) : null,
                        'votes' => (int) $k->votes_count,
                        'percent' => $pct,
                    ];
                })
                ->values()
                ->all();

            $abstainVotes = PemilosVote::where('event_id', $event->id)->whereNull('kandidat_id')->count();
            if ($event->allow_abstain || $abstainVotes > 0) {
                $kandidats[] = [
                    'no_urut' => '-',
                    'nama' => 'Kotak Kosong / Abstain',
                    'foto_url' => null,
                    'votes' => $abstainVotes,
                    'percent' => $totalVotes > 0 ? round(($abstainVotes / $totalVotes) * 100, 1) : 0.0,
                ];
            }
        }

        return [
            'judul' => $event->judul,
            'status' => $event->status,
            'can_show_votes' => $canShowVotes,
            'total_dpt' => $totalDpt,
            'total_voted' => $totalVoted,
            'total_pending' => max(0, $totalDpt - $totalVoted),
            'participation_percent' => $totalDpt > 0 ? round(($totalVoted / $totalDpt) * 100, 1) : 0.0,
            'total_votes' => $totalVotes,
            'updated_at' => now()->format('H:i:s'),
            'kandidats' => $kandidats,
        ];
    }
}
