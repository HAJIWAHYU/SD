@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'draft' => 'bg-slate-100 text-slate-600',
        'menunggu_penomoran' => 'bg-cyan-50 text-cyan-700',
        'menunggu_ttd_kabid' => 'bg-purple-50 text-purple-700',
        'menunggu_verifikasi_ajudan' => 'bg-sky-50 text-sky-700',
        'menunggu_ttd_pimpinan' => 'bg-amber-50 text-amber-700',
        'menunggu_upload_final' => 'bg-amber-50 text-amber-700',
        'ditandatangani' => 'bg-indigo-50 text-indigo-700',
        'terkirim' => 'bg-emerald-50 text-emerald-700',
        'revisi' => 'bg-rose-50 text-rose-700',
        'dibatalkan' => 'bg-rose-100 text-rose-700 line-through',
        'ditolak' => 'bg-rose-100 text-rose-800',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Buku Agenda Surat Keluar</h2>
            <p class="text-xs text-slate-500 mt-1">
                @if($modeSuratKeluar === 'mandiri_ttd_manual')
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px] mr-1">Mode Mandiri (TTD Manual)</span>
                    Bidang langsung mengambil nomor otomatis tanpa menunggu Admin Umum, lalu mengunggah scan final setelah TTD manual.
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px] mr-1">Mode Berjenjang Digital</span>
                    Arsiparis Bidang → Penomoran Umum → TTD Kabid → (opsional Ajudan) → TTD Kepala Dinas → Distribusi.
                @endif
            </p>
        </div>

        @if(auth()->user()->isArsiparisBidang())
            <a href="{{ route('surat-keluar.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors shrink-0">
                {{ $modeSuratKeluar === 'mandiri_ttd_manual' ? '+ Ambil Nomor Surat Keluar' : '+ Buat Draft Surat Keluar' }}
            </a>
        @endif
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

    <!-- Status Summary -->
    @if($modeSuratKeluar === 'mandiri_ttd_manual')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <a href="{{ route('surat-keluar.index') }}" class="p-3.5 rounded-2xl bg-white border {{ !request('status') ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['total'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_upload_final']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'menunggu_upload_final' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Menunggu Scan TTD</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_upload_final'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'terkirim']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'terkirim' ? 'border-emerald-400 ring-1 ring-emerald-200' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Terkirim / Diarsipkan</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['terkirim'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'dibatalkan']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'dibatalkan' ? 'border-rose-400 ring-1 ring-rose-200' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Dibatalkan</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['dibatalkan'] }}</p>
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
            <a href="{{ route('surat-keluar.index') }}" class="p-3.5 rounded-2xl bg-white border {{ !request('status') ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['total'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_penomoran']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'menunggu_penomoran' ? 'border-cyan-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-cyan-600">Penomoran</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_penomoran'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_ttd_kabid']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'menunggu_ttd_kabid' ? 'border-purple-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-purple-600">TTD Kabid</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_ttd_kabid'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_verifikasi_ajudan']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'menunggu_verifikasi_ajudan' ? 'border-sky-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Ajudan</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_ajudan'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'menunggu_ttd_pimpinan']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'menunggu_ttd_pimpinan' ? 'border-amber-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">TTD Kadis</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_pimpinan'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'ditandatangani']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'ditandatangani' ? 'border-indigo-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Siap Kirim</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['ditandatangani'] }}</p>
            </a>
            <a href="{{ route('surat-keluar.index', ['status' => 'terkirim']) }}" class="p-3.5 rounded-2xl bg-white border {{ request('status') === 'terkirim' ? 'border-emerald-400' : 'border-slate-200/60' }} shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Terkirim</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['terkirim'] }}</p>
            </a>
        </div>
    @endif

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
        <form method="GET" action="{{ route('surat-keluar.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nomor urut, nomor surat, perihal, tujuan..." class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700">
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Asal Bidang</label>
                <select name="bidang_id" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700">
                    <option value="">Semua Bidang</option>
                    @foreach($bidangs as $b)
                        <option value="{{ $b->id }}" {{ request('bidang_id') == $b->id ? 'selected' : '' }}>{{ $b->nama_bidang }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Status</label>
                <select name="status" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\SuratKeluar::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl">Filter</button>
                @if(request()->hasAny(['search', 'status', 'bidang_id', 'kode_arsip_id']))
                    <a href="{{ route('surat-keluar.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table (mirrors Buku Agenda Surat Keluar) -->
    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold uppercase tracking-wider">
                        <th class="py-3 px-3 w-20">No. Urut</th>
                        <th class="py-3 px-3 w-24">Kode</th>
                        <th class="py-3 px-3">Tanggal Kirim</th>
                        <th class="py-3 px-3">Asal Surat</th>
                        <th class="py-3 px-3">Perihal</th>
                        <th class="py-3 px-3">Tujuan</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($suratKeluars as $sk)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-3 font-bold font-mono text-slate-800 whitespace-nowrap">
                                {{ $sk->no_urut_format }}
                                @if($sk->tahun_agenda)
                                    <span class="block text-[10px] font-normal text-slate-400">{{ $sk->tahun_agenda }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if($sk->kodeArsip)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-50 text-indigo-700 font-mono">
                                        {{ $sk->kodeArsip->kode }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap text-slate-600">
                                {{ $sk->tanggal_kirim?->format('d/m/Y') ?? ($sk->tanggal_surat?->format('d/m/Y') ?? '-') }}
                            </td>
                            <td class="py-3.5 px-3 font-semibold text-slate-800">
                                {{ $sk->bidang->kode_singkat ?: $sk->bidang->nama_bidang }}
                            </td>
                            <td class="py-3.5 px-3">
                                <a href="{{ route('surat-keluar.show', $sk) }}" class="font-semibold text-slate-800 hover:text-indigo-600">
                                    {{ $sk->perihal }}
                                </a>
                                @if($sk->nomor_surat)
                                    <span class="block text-[10px] font-mono text-slate-400 mt-0.5">{{ $sk->nomor_surat }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-slate-600">
                                {{ $sk->tujuan_surat ?: '-' }}
                                <span class="block text-[10px] text-slate-400 uppercase">{{ $sk->tujuan_tipe }}</span>
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusBadges[$sk->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $sk->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <a href="{{ route('surat-keluar.show', $sk) }}" class="inline-flex items-center px-3 py-1.5 bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-600 font-semibold rounded-lg">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 italic">
                                Belum ada data surat keluar yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $suratKeluars->links() }}
        </div>
    </div>
</div>
@endsection
