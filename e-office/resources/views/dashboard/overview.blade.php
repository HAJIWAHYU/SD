@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-8 shadow-lg border border-slate-800">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <span class="text-indigo-300 text-xs font-semibold uppercase tracking-wider bg-indigo-500/10 px-3 py-1 rounded-full border border-indigo-500/20">
                    {{ auth()->user()->role_label }}
                </span>
                <h2 class="mt-3 text-3xl font-extrabold text-white tracking-tight">
                    Selamat Datang, {{ auth()->user()->name }}
                </h2>
                <p class="mt-2 text-slate-400 max-w-xl text-sm leading-relaxed">
                    Pantau antrian surat masuk, verifikasi Ajudan, dan status kesiapan disposisi secara real-time.
                </p>
            </div>

            @if(auth()->user()->isArsiparisUmum())
                <a href="{{ route('surat-masuk.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-semibold rounded-xl shadow transition-colors shrink-0">
                    + Catat Surat Masuk
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <a href="{{ route('surat-masuk.index') }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-indigo-300 transition-all">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Surat Masuk</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $totalSuratMasuk }}</h3>
            <p class="text-xs text-indigo-600 font-semibold mt-2">Buka Buku Agenda →</p>
        </a>

        <a href="{{ route('surat-masuk.index', ['status' => 'menunggu_verifikasi_ajudan']) }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-sky-300 transition-all">
            <p class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Menunggu Ajudan</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $menungguAjudan ?? 0 }}</h3>
            <p class="text-xs text-slate-400 mt-2">Antrian verifikasi</p>
        </a>

        <a href="{{ route('surat-masuk.index', ['status' => 'menunggu_disposisi']) }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-amber-300 transition-all">
            <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Menunggu Disposisi</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $menungguDisposisi ?? 0 }}</h3>
            <p class="text-xs text-slate-400 mt-2">Siap didisposisi pimpinan</p>
        </a>

        <a href="{{ route('surat-keluar.index') }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-purple-300 transition-all">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Surat Keluar</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $totalSuratKeluar }}</h3>
            <p class="text-xs text-purple-600 font-semibold mt-2">Buka Buku Agenda →</p>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                Surat Masuk Terbaru
            </h3>
            <a href="{{ route('surat-masuk.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat Semua →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold uppercase tracking-wider">
                        <th class="py-2.5 px-3 w-20">No. Urut</th>
                        <th class="py-2.5 px-3">Pengirim</th>
                        <th class="py-2.5 px-3">Perihal</th>
                        <th class="py-2.5 px-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($recentSuratMasuks ?? [] as $sm)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-3 font-bold font-mono">{{ $sm->no_urut_format }} / {{ $sm->tahun_agenda }}</td>
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $sm->surat_dari }}</td>
                            <td class="py-3 px-3">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="hover:text-indigo-600 font-medium">{{ $sm->perihal }}</a>
                            </td>
                            <td class="py-3 px-3">{{ $sm->status_label }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400 italic">Belum ada surat masuk tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
