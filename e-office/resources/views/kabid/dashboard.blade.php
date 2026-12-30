@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 p-8 shadow-lg border border-slate-800">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <span class="text-purple-300 text-xs font-semibold uppercase tracking-wider bg-purple-500/10 px-3 py-1 rounded-full border border-purple-500/20">
                    {{ auth()->user()->role_label }}
                </span>
                <h2 class="mt-3 text-3xl font-extrabold text-white tracking-tight">
                    Selamat Datang, {{ auth()->user()->name }}
                </h2>
                <p class="mt-2 text-slate-300 max-w-xl text-sm leading-relaxed">
                    Kelola disposisi masuk, penerusan ke staff, serta persetujuan surat keluar bidang Anda.
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <a href="{{ route('disposisi.index', ['tab' => 'menunggu']) }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-amber-300 transition-all">
            <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Disposisi Baru</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $disposisiMenunggu }}</h3>
            <p class="text-xs text-slate-400 mt-2">Menunggu konfirmasi terima</p>
        </a>

        <a href="{{ route('disposisi.index') }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-indigo-300 transition-all">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Disposisi</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $totalDisposisiMasuk }}</h3>
            <p class="text-xs text-indigo-600 font-semibold mt-2">Buka Disposisi →</p>
        </a>

        <a href="{{ route('surat-keluar.index') }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-purple-300 transition-all">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Surat Keluar</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $totalSuratKeluar }}</h3>
            <p class="text-xs text-purple-600 font-semibold mt-2">Buka Surat Keluar →</p>
        </a>

        @if(auth()->user()->isKabid())
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_ttd_kabid']) }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-rose-300 transition-all">
                <p class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Menunggu TTD Kabid</p>
                <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $suratKeluarMenungguTtd }}</h3>
                <p class="text-xs text-slate-400 mt-2">Perlu persetujuan bidang</p>
            </a>
        @endif
    </div>
</div>
@endsection
