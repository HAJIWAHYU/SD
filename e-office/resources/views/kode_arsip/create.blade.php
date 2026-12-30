@extends('layouts.app')

@section('content')
<div class="space-y-8 max-w-2xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Tambah Kode Arsip</h2>
            <p class="text-xs text-slate-500 mt-1">Tambahkan kode klasifikasi arsip baru sesuai tata naskah dinas.</p>
        </div>
        <div>
            <a href="{{ route('kode-arsip.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
        <form action="{{ route('kode-arsip.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="space-y-1.5">
                <label for="kode" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                    Kode Klasifikasi
                </label>
                <input type="text" id="kode" name="kode" value="{{ old('kode') }}" required placeholder="Contoh: 800.11.4" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 font-mono focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                @error('kode')
                    <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="nama_klasifikasi" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                    Nama Klasifikasi
                </label>
                <input type="text" id="nama_klasifikasi" name="nama_klasifikasi" value="{{ old('nama_klasifikasi') }}" required placeholder="Contoh: Cuti Tahunan" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                @error('nama_klasifikasi')
                    <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="deskripsi" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                    Deskripsi (Opsional)
                </label>
                <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Keterangan tambahan penggunaan kode klasifikasi..." class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                    <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200/60">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="is_active" class="text-xs text-slate-700 font-semibold cursor-pointer">
                    Aktif (tampilkan pada pilihan dropdown surat)
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('kode-arsip.index') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                    Simpan Kode Arsip
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
