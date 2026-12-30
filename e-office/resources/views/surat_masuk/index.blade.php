@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'menunggu_verifikasi_ajudan' => 'bg-sky-50 text-sky-700',
        'ditolak_umum' => 'bg-rose-50 text-rose-700',
        'ditolak_ajudan' => 'bg-rose-50 text-rose-700',
        'menunggu_disposisi' => 'bg-amber-50 text-amber-700',
        'sudah_didisposisi' => 'bg-indigo-50 text-indigo-700',
        'diteruskan_unit' => 'bg-purple-50 text-purple-700',
        'diterima_unit' => 'bg-cyan-50 text-cyan-700',
        'diproses' => 'bg-blue-50 text-blue-700',
        'selesai' => 'bg-emerald-50 text-emerald-700',
        'diarsipkan' => 'bg-slate-100 text-slate-600',
    ];
    $sifatBadges = [
        'biasa' => 'bg-slate-100 text-slate-600',
        'segera' => 'bg-amber-50 text-amber-700',
        'sangat_segera' => 'bg-rose-50 text-rose-700',
        'rahasia' => 'bg-slate-800 text-white',
    ];
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Buku Agenda Surat Masuk</h2>
            <p class="text-xs text-slate-500 mt-1">
                {{ $isCentral ? 'Pencatatan surat masuk, verifikasi Ajudan, dan pemantauan disposisi.' : 'Daftar surat masuk yang telah didisposisikan kepada Anda atau bidang Anda.' }}
            </p>
        </div>

        @if(auth()->user()->isArsiparisUmum())
            <a href="{{ route('surat-masuk.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Catat Surat Masuk
            </a>
        @endif
    </div>

    <!-- Alert -->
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

    <!-- Quick Status Summary Cards -->
    @if($isCentral)
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('surat-masuk.index') }}" class="p-4 rounded-2xl bg-white border {{ !request('status') ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200/60' }} shadow-sm hover:border-indigo-300 transition-all">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['total'] }}</p>
            </a>
            <a href="{{ route('surat-masuk.index', ['status' => 'menunggu_verifikasi_ajudan']) }}" class="p-4 rounded-2xl bg-white border {{ request('status') === 'menunggu_verifikasi_ajudan' ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200/60' }} shadow-sm hover:border-sky-300 transition-all">
                <p class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Di Ajudan</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_ajudan'] }}</p>
            </a>
            <a href="{{ route('surat-masuk.index', ['status' => 'menunggu_disposisi']) }}" class="p-4 rounded-2xl bg-white border {{ request('status') === 'menunggu_disposisi' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-slate-200/60' }} shadow-sm hover:border-amber-300 transition-all">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Di Pimpinan</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['menunggu_disposisi'] }}</p>
            </a>
            <a href="{{ route('surat-masuk.index', ['status' => 'ditolak']) }}" class="p-4 rounded-2xl bg-white border {{ request('status') === 'ditolak' ? 'border-rose-400 ring-1 ring-rose-200' : 'border-slate-200/60' }} shadow-sm hover:border-rose-300 transition-all">
                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Ditolak</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['ditolak'] }}</p>
            </a>
            <div class="p-4 rounded-2xl bg-white border border-slate-200/60 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Proses Unit</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['aktif'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-slate-200/60 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Selesai</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $summary['selesai'] }}</p>
            </div>
        </div>
    @endif

    <!-- Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
        <form method="GET" action="{{ route('surat-masuk.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="No. urut, nomor surat, pengirim, perihal..." class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Kode Arsip</label>
                <select name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-indigo-500">
                    <option value="">Semua Kode</option>
                    @foreach($kodeArsips as $ka)
                        <option value="{{ $ka->id }}" {{ request('kode_arsip_id') == $ka->id ? 'selected' : '' }}>
                            {{ $ka->kode }} — {{ $ka->nama_klasifikasi }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Sifat</label>
                <select name="sifat" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-indigo-500">
                    <option value="">Semua Sifat</option>
                    @foreach(\App\Models\SuratMasuk::SIFAT_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ request('sifat') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Status</label>
                <select name="status" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-indigo-500">
                    <option value="">Semua Status</option>
                    <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak (Umum / Ajudan)</option>
                    @foreach(\App\Models\SuratMasuk::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition-colors">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'sifat', 'kode_arsip_id', 'tahun']))
                    <a href="{{ route('surat-masuk.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Card (mirrors Buku Agenda Surat Masuk) -->
    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold uppercase tracking-wider">
                        <th class="py-3 px-3 w-20">No. Urut</th>
                        <th class="py-3 px-3 w-24">Kode</th>
                        <th class="py-3 px-3">Alamat Pengirim</th>
                        <th class="py-3 px-3">No. / Tgl. Surat</th>
                        <th class="py-3 px-3">Perihal</th>
                        <th class="py-3 px-3 w-28">Sifat</th>
                        <th class="py-3 px-3">Status & Keterangan Disposisi</th>
                        <th class="py-3 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($suratMasuks as $sm)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-3 font-bold font-mono text-slate-800 whitespace-nowrap">
                                {{ $sm->no_urut_format }}
                                <span class="block text-[10px] font-medium text-slate-400">{{ $sm->tahun_agenda }}</span>
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if($sm->kodeArsip)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-50 text-indigo-700 font-mono">
                                        {{ $sm->kodeArsip->kode }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 font-semibold text-slate-800">
                                {{ $sm->surat_dari }}
                                <span class="block text-[10px] font-normal text-slate-400 mt-0.5">
                                    Diterima: {{ $sm->tanggal_diterima->format('d/m/Y') }}@if($sm->waktu_diterima) {{ \Illuminate\Support\Str::substr($sm->waktu_diterima, 0, 5) }}@endif
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-slate-600">
                                <span class="block font-medium">{{ $sm->nomor_surat ?: '-' }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $sm->tanggal_surat?->format('d/m/Y') ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="font-semibold text-slate-800 hover:text-indigo-600 transition-colors">
                                    {{ $sm->perihal }}
                                </a>
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sifatBadges[$sm->sifat] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $sm->sifat_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusBadges[$sm->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $sm->status_label }}
                                </span>
                                @php
                                    $rootDisp = $sm->disposisis->firstWhere('parent_id', null);
                                @endphp
                                @if($rootDisp && $rootDisp->penerimas->isNotEmpty())
                                    <span class="block text-[10px] text-slate-500 mt-1">
                                        {{ $rootDisp->penerimas->map(fn($p) => $p->bidang?->kode_singkat ?? $p->bidang?->nama_bidang)->filter()->implode(', ') }}
                                        • {{ $rootDisp->tanggal_disposisi->format('d/m') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <a href="{{ route('surat-masuk.show', $sm) }}" class="inline-flex items-center px-3 py-1.5 bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-600 font-semibold rounded-lg transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 px-4 text-center text-slate-400 italic">
                                Belum ada data surat masuk yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $suratMasuks->links() }}
        </div>
    </div>
</div>
@endsection
