<?php

namespace App\Http\Controllers\Evoting;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\User;
use App\Support\QrCodeHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KartuPemilihController extends Controller
{
    public function print(Request $request, PemilosEvent $event): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->canManagePemilos(), 403, 'Anda tidak memiliki akses mencetak kartu pemilih.');

        $kelasId = (int) $request->query('kelas_id', 0);
        $onlyPending = $request->boolean('only_pending');
        $kelas = $kelasId > 0 ? Kelas::find($kelasId, ['id', 'nama']) : null;

        $dpts = PemilosDpt::with(['user.kelas:id,nama'])
            ->where('event_id', $event->id)
            ->where('is_eligible', true)
            ->when($onlyPending, fn ($q) => $q->where('is_voted', false))
            ->when($kelasId > 0, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('kelas_id', $kelasId)))
            ->get()
            ->sortBy(fn (PemilosDpt $d) => ($d->user?->kelas?->nama ?? 'ZZZ').'|'.($d->user?->name ?? ''))
            ->values();

        $qrMap = [];
        foreach ($dpts as $dpt) {
            $nis = $dpt->user?->nis ?: ($dpt->user?->nomor_induk ?: '');
            if ($nis !== '' && ! empty($dpt->token)) {
                $url = route('evoting.index', [
                    'event' => $event->id,
                    'nis' => $nis,
                    'token' => $dpt->token,
                ]);
                $qrMap[$dpt->id] = QrCodeHelper::toSvgDataUri($url);
            }
        }

        return view('print.pemilos-kartu', [
            'event' => $event,
            'kelas' => $kelas,
            'onlyPending' => $onlyPending,
            'kelasId' => $kelasId,
            'dpts' => $dpts,
            'qrMap' => $qrMap,
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan'),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
        ]);
    }
}
