@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'menunggu_terima' => 'bg-amber-50 text-amber-700',
        'diterima' => 'bg-cyan-50 text-cyan-700',
        'diteruskan' => 'bg-purple-50 text-purple-700',
        'diproses' => 'bg-blue-50 text-blue-700',
        'selesai' => 'bg-emerald-50 text-emerald-700',
    ];
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Kotak Masuk Disposisi</h2>
        <p class="text-xs text-slate-500 mt-1">Konfirmasi terima digital, penerusan disposisi berjenjang, dan pelaporan tindak lanjut.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-600 font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-600 font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Tabs -->
    <div class="flex flex-wrap gap-2">
        @php
            $tabs = [
                'menunggu' => ['label' => 'Menunggu Terima', 'count' => $counts['menunggu']],
                'aktif' => ['label' => 'Perlu Diproses', 'count' => $counts['aktif']],
                'diteruskan' => ['label' => 'Sudah Diteruskan', 'count' => $counts['diteruskan']],
                'selesai' => ['label' => 'Selesai', 'count' => $counts['selesai']],
                'semua' => ['label' => 'Semua', 'count' => $counts['semua']],
            ];
        @endphp
        @foreach($tabs as $key => $info)
            <a href="{{ route('disposisi.index', ['tab' => $key]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $tab === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                {{ $info['label'] }}
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $info['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold uppercase tracking-wider">
                        <th class="py-3 px-3 w-20">Agenda</th>
                        <th class="py-3 px-3">Surat & Pengirim</th>
                        <th class="py-3 px-3">Dari (Pemberi Disposisi)</th>
                        <th class="py-3 px-3">Tujuan</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($penerimas as $p)
                        @php $sm = $p->disposisi->suratMasuk; @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-3 font-bold text-slate-800 whitespace-nowrap">
                                {{ $sm->no_urut_format }}
                                <span class="block text-[10px] font-normal text-slate-400">{{ $sm->tahun_agenda }}</span>
                            </td>
                            <td class="py-3.5 px-3">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="font-semibold text-slate-800 hover:text-indigo-600">
                                    {{ $sm->perihal }}
                                </a>
                                <span class="block text-[10px] text-slate-400 mt-0.5">{{ $sm->surat_dari }}</span>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="font-semibold text-slate-700">{{ $p->disposisi->pengirim->name ?? '-' }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $p->disposisi->tanggal_disposisi->format('d/m/Y') }}</span>
                            </td>
                            <td class="py-3.5 px-3">
                                {{ $p->user->name ?? $p->bidang->nama_bidang ?? '-' }}
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusBadges[$p->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $p->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold rounded-lg transition-colors">
                                    Buka & Proses
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400 italic">
                                Tidak ada data disposisi pada tab ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $penerimas->links() }}
        </div>
    </div>
</div>
@endsection
