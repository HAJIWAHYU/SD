<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\DisposisiPenerima;
use App\Models\KodeArsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            $totalUser = User::count();
            $totalBidang = Bidang::count();
            $totalKodeArsip = KodeArsip::count();
            $totalSuratMasuk = SuratMasuk::count();
            $totalSuratKeluar = SuratKeluar::count();

            return view('admin.dashboard', compact(
                'totalUser',
                'totalBidang',
                'totalKodeArsip',
                'totalSuratMasuk',
                'totalSuratKeluar'
            ));
        }

        if (in_array($user->role, ['kabid', 'kasi'], true)) {
            return redirect()->route('kabid.dashboard');
        }

        if (in_array($user->role, ['arsiparis_umum', 'arsiparis_bidang', 'ajudan', 'pimpinan'], true)) {
            $totalSuratMasuk = SuratMasuk::count();
            $totalSuratKeluar = SuratKeluar::when(
                $user->isArsiparisBidang(),
                fn ($q) => $q->where('bidang_id', $user->bidang_id)
            )->count();
            $totalKodeArsip = KodeArsip::active()->count();
            $menungguAjudan = SuratMasuk::where('status', 'menunggu_verifikasi_ajudan')->count();
            $menungguDisposisi = SuratMasuk::where('status', 'menunggu_disposisi')->count();
            $recentSuratMasuks = SuratMasuk::with('kodeArsip')
                ->orderByDesc('tahun_agenda')
                ->orderByDesc('no_urut')
                ->take(5)
                ->get();

            return view('dashboard.overview', compact(
                'totalSuratMasuk',
                'totalSuratKeluar',
                'totalKodeArsip',
                'menungguAjudan',
                'menungguDisposisi',
                'recentSuratMasuks'
            ));
        }

        if ($user->role === 'staff') {
            $totalDisposisi = DisposisiPenerima::where('user_id', $user->id)->count();
            $disposisiMenunggu = DisposisiPenerima::where('user_id', $user->id)->where('status', 'menunggu_terima')->count();
            $recentDisposisis = DisposisiPenerima::where('user_id', $user->id)
                ->with(['disposisi.suratMasuk', 'disposisi.pengirim'])
                ->latest()
                ->take(5)
                ->get();

            return view('dashboard.staff', compact('totalDisposisi', 'disposisiMenunggu', 'recentDisposisis'));
        }

        return view('dashboard.overview', [
            'totalSuratMasuk' => 0,
            'totalSuratKeluar' => 0,
            'totalKodeArsip' => 0,
            'menungguAjudan' => 0,
            'menungguDisposisi' => 0,
            'recentSuratMasuks' => collect(),
        ]);
    }
}
