<?php

namespace App\Http\Controllers\Evoting;

use App\Http\Controllers\Controller;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VotingPortalController extends Controller
{
    public function index(Request $request): View
    {
        $event = $this->resolveActiveEvent($request);
        $authUser = Auth::user();
        $ssoHasVoted = false;

        if ($event && $authUser && $event->allowsSsoLogin()) {
            $ssoHasVoted = PemilosVoter::where('event_id', $event->id)
                ->where('user_id', $authUser->id)
                ->exists();
        }

        return view('evoting.index', [
            'event' => $event,
            'authUser' => $authUser,
            'ssoHasVoted' => $ssoHasVoted,
            'kandidatCount' => $event ? $event->kandidats()->count() : 0,
        ]);
    }

    public function loginWithToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:pemilos_events,id'],
            'nis' => ['required', 'string', 'max:50'],
            'token' => ['required', 'string', 'max:12'],
        ], [
            'nis.required' => 'NIS / NIP wajib diisi.',
            'token.required' => 'Token pemilih wajib diisi.',
        ]);

        $event = PemilosEvent::findOrFail($validated['event_id']);
        if (! $event->allowsTokenLogin()) {
            return back()->withInput()->with('error', 'Mode login token tidak diaktifkan pada pemilihan ini.');
        }

        if (! $event->isOpenForVoting()) {
            return back()->withInput()->with('error', 'Pemilihan sedang ditutup atau di luar jadwal yang ditentukan.');
        }

        $nisInput = trim($validated['nis']);
        $tokenInput = strtoupper(trim($validated['token']));

        $user = User::where('is_active', true)
            ->where(function ($q) use ($nisInput): void {
                $q->where('nis', $nisInput)
                    ->orWhere('nomor_induk', $nisInput);
            })
            ->first();

        if (! $user) {
            return back()->withInput()->with('error', 'NIS / NIP tidak ditemukan dalam sistem.');
        }

        $dpt = PemilosDpt::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where('token', $tokenInput)
            ->first();

        if (! $dpt) {
            return back()->withInput()->with('error', 'Kombinasi NIS / NIP dan Token tidak cocok.');
        }

        if (! $dpt->is_eligible) {
            return back()->withInput()->with('error', 'Hak pilih Anda dinonaktifkan oleh panitia.');
        }

        $alreadyVoted = $dpt->is_voted || PemilosVoter::where('event_id', $event->id)->where('user_id', $user->id)->exists();
        if ($alreadyVoted) {
            return back()->withInput()->with('error', 'Token ini sudah digunakan. Setiap pemilih hanya berhak 1 suara.');
        }

        session([
            'evoting_voter' => [
                'event_id' => $event->id,
                'user_id' => $user->id,
                'dpt_id' => $dpt->id,
                'login_via' => 'token',
            ],
        ]);

        return redirect()->route('evoting.bilik');
    }

    public function bilik(Request $request): View|RedirectResponse
    {
        $resolved = $this->resolveCurrentVoter($request);
        if (! $resolved) {
            return redirect()->route('evoting.index')
                ->with('error', 'Silakan masuk menggunakan NIS & Token atau Akun CBT terlebih dahulu.');
        }

        /** @var PemilosEvent $event */
        $event = $resolved['event'];
        /** @var User $voter */
        $voter = $resolved['user'];
        $loginVia = $resolved['login_via'];

        if (! $event->isOpenForVoting()) {
            return redirect()->route('evoting.index')
                ->with('error', 'Waktu pemilihan telah berakhir atau belum dibuka.');
        }

        $alreadyVoted = PemilosVoter::where('event_id', $event->id)
            ->where('user_id', $voter->id)
            ->exists();

        if ($alreadyVoted) {
            if ($loginVia === 'token') {
                session()->forget('evoting_voter');
            }

            return redirect()->route('evoting.selesai')
                ->with('evoting_already_voted', true)
                ->with('evoting_event_title', $event->judul)
                ->with('evoting_mode', $loginVia);
        }

        $kandidats = $event->kandidats()->orderBy('no_urut')->get();

        return view('evoting.bilik', [
            'event' => $event,
            'voter' => $voter,
            'loginVia' => $loginVia,
            'kandidats' => $kandidats,
        ]);
    }

    public function submitVote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kandidat_id' => ['required', 'string'],
        ]);

        $resolved = $this->resolveCurrentVoter($request);
        if (! $resolved) {
            return redirect()->route('evoting.index')
                ->with('error', 'Sesi pemilih telah berakhir. Silakan masuk kembali.');
        }

        /** @var PemilosEvent $event */
        $event = $resolved['event'];
        /** @var User $voter */
        $voter = $resolved['user'];
        $loginVia = $resolved['login_via'];

        if (! $event->isOpenForVoting()) {
            return redirect()->route('evoting.index')
                ->with('error', 'Maaf, waktu pemilihan sudah ditutup.');
        }

        $isAbstain = $validated['kandidat_id'] === 'abstain';
        $kandidatId = null;

        if ($isAbstain) {
            if (! $event->allow_abstain) {
                return back()->with('error', 'Pilihan Kotak Kosong / Abstain tidak diaktifkan pada pemilihan ini.');
            }
        } else {
            $kandidat = PemilosKandidat::where('event_id', $event->id)->find((int) $validated['kandidat_id']);
            if (! $kandidat) {
                return back()->with('error', 'Paslon tidak valid untuk pemilihan ini.');
            }
            $kandidatId = $kandidat->id;
        }

        try {
            $success = DB::transaction(function () use ($event, $voter, $kandidatId, $loginVia, $request): bool {
                $dpt = PemilosDpt::where('event_id', $event->id)
                    ->where('user_id', $voter->id)
                    ->lockForUpdate()
                    ->first();

                if ($dpt && ! $dpt->is_eligible) {
                    return false;
                }

                $existsVoter = PemilosVoter::where('event_id', $event->id)
                    ->where('user_id', $voter->id)
                    ->exists();

                if ($existsVoter || ($dpt && $dpt->is_voted)) {
                    return false;
                }

                $now = now();

                // 1. Catat partisipasi (UNIQUE event_id + user_id mencegah double vote)
                PemilosVoter::create([
                    'event_id' => $event->id,
                    'user_id' => $voter->id,
                    'login_via' => $loginVia,
                    'voted_at' => $now,
                    'ip_address' => $request->ip(),
                ]);

                // 2. Masukkan suara ke kotak rahasia (TANPA user_id -> LUBERJURDIL)
                PemilosVote::create([
                    'event_id' => $event->id,
                    'kandidat_id' => $kandidatId,
                    'voted_at' => $now,
                ]);

                // 3. Hanguskan token pada DPT jika ada
                if ($dpt) {
                    $dpt->update([
                        'is_voted' => true,
                        'voted_at' => $now,
                        'token_used_at' => $loginVia === 'token' ? $now : $dpt->token_used_at,
                    ]);
                }

                return true;
            });
        } catch (QueryException) {
            $success = false;
        }

        if ($loginVia === 'token') {
            session()->forget('evoting_voter');
        }

        if (! $success) {
            return redirect()->route('evoting.index')
                ->with('error', 'Hak suara Anda sudah pernah digunakan atau tidak memenuhi syarat.');
        }

        return redirect()->route('evoting.selesai')
            ->with('evoting_voted', true)
            ->with('evoting_event_title', $event->judul)
            ->with('evoting_mode', $loginVia);
    }

    public function selesai(): View
    {
        return view('evoting.selesai', [
            'eventTitle' => (string) session('evoting_event_title', 'E-Voting OSIS (Pemilos)'),
            'alreadyVoted' => (bool) session('evoting_already_voted', false),
            'mode' => (string) session('evoting_mode', 'token'),
        ]);
    }

    public function logout(): RedirectResponse
    {
        session()->forget('evoting_voter');

        return redirect()->route('evoting.index');
    }

    private function resolveActiveEvent(Request $request): ?PemilosEvent
    {
        $eventId = (int) $request->query('event', 0);
        if ($eventId > 0) {
            return PemilosEvent::find($eventId);
        }

        return PemilosEvent::where('status', 'aktif')
            ->latest('id')
            ->first()
            ?? PemilosEvent::latest('id')->first();
    }

    /**
     * @return array{event: PemilosEvent, user: User, login_via: string}|null
     */
    private function resolveCurrentVoter(Request $request): ?array
    {
        $sessionVoter = session('evoting_voter');
        if (is_array($sessionVoter) && ! empty($sessionVoter['event_id']) && ! empty($sessionVoter['user_id'])) {
            $event = PemilosEvent::find((int) $sessionVoter['event_id']);
            $user = User::with('kelas:id,nama')->find((int) $sessionVoter['user_id']);
            if ($event && $user) {
                return [
                    'event' => $event,
                    'user' => $user,
                    'login_via' => 'token',
                ];
            }
        }

        /** @var User|null $authUser */
        $authUser = Auth::user();
        if ($authUser) {
            $event = $this->resolveActiveEvent($request);
            if ($event && $event->allowsSsoLogin()) {
                $allowedRoles = $event->target_pemilih === 'semua'
                    ? ['siswa', 'guru', 'kesiswaan', 'waka_akademik', 'pengawas']
                    : ['siswa'];

                if (in_array($authUser->role, $allowedRoles, true)) {
                    $authUser->loadMissing('kelas:id,nama');

                    return [
                        'event' => $event,
                        'user' => $authUser,
                        'login_via' => 'sso',
                    ];
                }
            }
        }

        return null;
    }
}
