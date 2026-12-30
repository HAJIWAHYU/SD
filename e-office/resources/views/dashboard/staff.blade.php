@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 p-8 shadow-lg border border-slate-800">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <span class="text-blue-300 text-xs font-semibold uppercase tracking-wider bg-blue-500/10 px-3 py-1 rounded-full border border-blue-500/20">
                    Staff Pelaksana
                </span>
                <h2 class="mt-3 text-3xl font-extrabold text-white tracking-tight">
                    Selamat Datang, {{ auth()->user()->name }}
                </h2>
                <p class="mt-2 text-slate-400 max-w-xl text-sm leading-relaxed">
                    Pantau arahan disposisi yang masuk kepada Anda dan laporkan hasil tindak lanjut secara digital.
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <a href="{{ route('disposisi.index', ['tab' => 'menunggu']) }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-amber-300 transition-all">
            <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Disposisi Menunggu Terima</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $disposisiMenunggu }}</h3>
            <p class="text-xs text-slate-400 mt-2">Klik untuk konfirmasi terima digital →</p>
        </a>

        <a href="{{ route('disposisi.index') }}" class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200/60 hover:border-blue-300 transition-all">
            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Total Disposisi Diterima</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $totalDisposisi }}</h3>
            <p class="text-xs text-slate-400 mt-2">Seluruh arahan tugas Anda</p>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span class="w-1.5 h-4 bg-blue-500 rounded-full"></span>
                Disposisi Terkini
            </h3>
            <a href="{{ route('disposisi.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Semua →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold uppercase tracking-wider">
                        <th class="py-2.5 px-3">Dari</th>
                        <th class="py-2.5 px-3">Perihal</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($recentDisposisis as $p)
                        @php $sm = $p->disposisi->suratMasuk; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $p->disposisi->pengirim->name ?? '-' }}</td>
                            <td class="py-3 px-3">{{ $sm->perihal }}</td>
                            <td class="py-3 px-3">{{ $p->status_label }}</td>
                            <td class="py-3 px-3 text-center">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg font-semibold text-[10px]">Buka</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400 italic">Belum ada disposisi yang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
