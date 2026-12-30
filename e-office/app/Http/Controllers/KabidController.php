<?php

namespace App\Http\Controllers;

use App\Models\DisposisiPenerima;
use App\Models\SuratKeluar;
use Illuminate\Support\Facades\Auth;

class KabidController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $disposisiQuery = DisposisiPenerima::query();
        if ($user->isKabid()) {
            $disposisiQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere(function ($qb) use ($user) {
                        $qb->where('bidang_id', $user->bidang_id)
                            ->whereNull('user_id')
                            ->whereHas('disposisi.suratMasuk', fn ($qs) => $qs->whereNotNull('diteruskan_unit_at'));
                    });
            });
        } else {
            $disposisiQuery->where('user_id', $user->id);
        }

        $totalDisposisiMasuk = (clone $disposisiQuery)->count();
        $disposisiMenunggu = (clone $disposisiQuery)->where('status', 'menunggu_terima')->count();

        $totalSuratKeluar = SuratKeluar::when(
            $user->isKabid(),
            fn ($q) => $q->where('bidang_id', $user->bidang_id),
            fn ($q) => $q->where('pemohon_staff_id', $user->id)->orWhere(fn ($qt) => $qt->where('tujuan_user_id', $user->id)->where('status', 'terkirim'))
        )->count();

        $suratKeluarMenungguTtd = $user->isKabid()
            ? SuratKeluar::where('bidang_id', $user->bidang_id)->where('status', 'menunggu_ttd_kabid')->count()
            : 0;

        return view('kabid.dashboard', compact(
            'totalDisposisiMasuk',
            'disposisiMenunggu',
            'totalSuratKeluar',
            'suratKeluarMenungguTtd'
        ));
    }
}
