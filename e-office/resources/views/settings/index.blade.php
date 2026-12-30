@extends('layouts.app')

@section('content')
<div class="space-y-8 max-w-3xl">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Pengaturan Sistem</h2>
        <p class="text-xs text-slate-500 mt-1">Atur nama instansi, pola penomoran otomatis surat keluar, dan alur verifikasi ajudan.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-600 font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
        <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label for="nama_instansi" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                    Nama Instansi
                </label>
                <input type="text" id="nama_instansi" name="nama_instansi" value="{{ old('nama_instansi', $namaInstansi) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                @error('nama_instansi')
                    <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2" x-data="{
                template: @js(old('format_nomor_surat_keluar', $formatNomor)),
                get preview() {
                    const roman = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
                    const d = new Date();
                    return (this.template || '')
                        .replaceAll('{kode_arsip}', '800.11.4')
                        .replaceAll('{no_urut_4}', '0072')
                        .replaceAll('{no_urut_3}', '072')
                        .replaceAll('{no_urut}', '72')
                        .replaceAll('{bulan_romawi}', roman[d.getMonth()])
                        .replaceAll('{bulan}', String(d.getMonth() + 1).padStart(2, '0'))
                        .replaceAll('{tahun}', String(d.getFullYear()));
                }
            }">
                <label for="format_nomor_surat_keluar" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                    Format Nomor Surat Keluar
                </label>
                <input type="text" id="format_nomor_surat_keluar" name="format_nomor_surat_keluar" x-model="template" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 font-mono focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                @error('format_nomor_surat_keluar')
                    <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror

                <div class="p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-[11px] font-semibold text-indigo-700">Preview Nomor Surat:</span>
                    <code class="text-xs font-bold text-indigo-900 bg-white px-3 py-1 rounded-lg border border-indigo-200" x-text="preview">{{ $previewNomor }}</code>
                </div>

                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Token yang didukung:
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{kode_arsip}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{no_urut}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{no_urut_3}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{no_urut_4}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{bulan}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{bulan_romawi}</code>,
                    <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[10px]">{tahun}</code>.
                </p>
            </div>

            <div class="space-y-3 p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                <p class="text-xs font-bold text-slate-800 uppercase tracking-wider">Mode Alur Surat Keluar</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-white border cursor-pointer {{ old('mode_surat_keluar', $modeSuratKeluar) === 'mandiri_ttd_manual' ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                        <input type="radio" name="mode_surat_keluar" value="mandiri_ttd_manual" {{ old('mode_surat_keluar', $modeSuratKeluar) === 'mandiri_ttd_manual' ? 'checked' : '' }} class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-xs">
                            <span class="font-bold text-slate-800 block">Ambil Nomor Mandiri (TTD Manual)</span>
                            <span class="text-slate-500">Arsiparis Bidang langsung ambil nomor otomatis tanpa menunggu Admin Umum (solusi WFH Jumat). TTD dilakukan manual lalu scan final diunggah.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-white border cursor-pointer {{ old('mode_surat_keluar', $modeSuratKeluar) === 'verifikasi_berjenjang' ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                        <input type="radio" name="mode_surat_keluar" value="verifikasi_berjenjang" {{ old('mode_surat_keluar', $modeSuratKeluar) === 'verifikasi_berjenjang' ? 'checked' : '' }} class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-xs">
                            <span class="font-bold text-slate-800 block">Verifikasi & TTD Digital Berjenjang</span>
                            <span class="text-slate-500">Alur lengkap: Bidang → Penomoran Admin Umum → TTD Kabid → (opsional Ajudan) → TTD Kadis → Distribusi.</span>
                        </span>
                    </label>
                </div>
                @error('mode_surat_keluar')
                    <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200/60">
                <input type="checkbox" id="surat_keluar_lewat_ajudan" name="surat_keluar_lewat_ajudan" value="1" {{ old('surat_keluar_lewat_ajudan', $lewatAjudan) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="surat_keluar_lewat_ajudan" class="text-xs text-slate-700 cursor-pointer">
                    <span class="font-bold block">Surat Keluar melewati verifikasi Ajudan sebelum TTD Kepala Dinas</span>
                    <span class="text-slate-500">Berlaku saat mode <strong>Verifikasi & TTD Digital Berjenjang</strong> aktif.</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
