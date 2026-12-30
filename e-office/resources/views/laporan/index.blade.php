@extends('layouts.app')

@section('content')
<div class="space-y-8 max-w-5xl">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Laporan & Buku Agenda</h2>
        <p class="text-xs text-slate-500 mt-1">Cetak format resmi Buku Agenda Surat Masuk dan Buku Agenda Surat Keluar atau ekspor ke Excel (CSV).</p>
    </div>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Surat Masuk ({{ $tahun }})</p>
            <p class="text-3xl font-extrabold text-slate-800 mt-1">{{ $totalMasuk }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
            <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Masuk Selesai/Arsip</p>
            <p class="text-3xl font-extrabold text-slate-800 mt-1">{{ $totalMasukSelesai }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
            <p class="text-[10px] font-bold text-indigo-600 uppercase tracking-wider">Surat Keluar ({{ $tahun }})</p>
            <p class="text-3xl font-extrabold text-slate-800 mt-1">{{ $totalKeluar }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
            <p class="text-[10px] font-bold text-purple-600 uppercase tracking-wider">Keluar Terkirim</p>
            <p class="text-3xl font-extrabold text-slate-800 mt-1">{{ $totalKeluarTerkirim }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Buku Agenda Surat Masuk -->
        <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                    Buku Agenda Surat Masuk
                </h3>
                <p class="text-xs text-slate-500 mt-1">Kolom sesuai buku fisik: Nomor Urut, Nomor Kode, Alamat Pengirim, Nomor/Tanggal, Perihal, Keterangan Disposisi.</p>
            </div>

            <form method="GET" action="{{ route('laporan.cetak-masuk') }}" target="_blank" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Tahun</label>
                        <input type="number" name="tahun" value="{{ $tahun }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Kode Arsip</label>
                        <select name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                            <option value="">Semua</option>
                            @foreach($kodeArsips as $ka)
                                <option value="{{ $ka->id }}">{{ $ka->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_dari" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_sampai" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                        Cetak Buku Agenda (PDF)
                    </button>
                    <button type="submit" formaction="{{ route('laporan.csv-masuk') }}" formtarget="_self" class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl transition-colors">
                        Ekspor CSV / Excel
                    </button>
                </div>
            </form>
        </div>

        <!-- Buku Agenda Surat Keluar -->
        <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-purple-500 rounded-full"></span>
                    Buku Agenda Surat Keluar
                </h3>
                <p class="text-xs text-slate-500 mt-1">Kolom sesuai buku fisik: Nomor Urut, Kode Arsip, Tanggal Kirim, Asal Surat, Perihal, Tujuan.</p>
            </div>

            <form method="GET" action="{{ route('laporan.cetak-keluar') }}" target="_blank" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Tahun</label>
                        <input type="number" name="tahun" value="{{ $tahun }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Asal Bidang</label>
                        <select name="bidang_id" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                            <option value="">Semua</option>
                            @foreach($bidangs as $b)
                                <option value="{{ $b->id }}">{{ $b->nama_bidang }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_dari" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_sampai" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                        Cetak Buku Agenda (PDF)
                    </button>
                    <button type="submit" formaction="{{ route('laporan.csv-keluar') }}" formtarget="_self" class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl transition-colors">
                        Ekspor CSV / Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
