@extends('layouts.app')

@section('content')
<div class="space-y-6 max-w-4xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Catat Surat Masuk Baru</h2>
            <p class="text-xs text-slate-500 mt-1">Formulir sesuai Buku Agenda Surat Masuk dan header Lembar Disposisi DKP Sumsel.</p>
        </div>
        <a href="{{ route('surat-masuk.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
        <form action="{{ route('surat-masuk.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6"
              x-data="{ hasil: @js(old('hasil_pemeriksaan', 'lolos')) }">
            @csrf

            <!-- Info Nomor Agenda Otomatis -->
            <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <p class="text-xs font-bold text-indigo-800">Nomor Urut Agenda Otomatis</p>
                    <p class="text-[11px] text-indigo-600">Ditetapkan otomatis saat disimpan berdasarkan tahun tanggal diterima.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-xs font-extrabold text-indigo-900 font-mono">
                    {{ str_pad((string) $previewNoUrut, 3, '0', STR_PAD_LEFT) }} / {{ $defaultTahun }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Kode Arsip -->
                <div class="space-y-1.5">
                    <label for="kode_arsip_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kode Klasifikasi / Arsip</label>
                    <select id="kode_arsip_id" name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        <option value="">-- Pilih Kode Arsip --</option>
                        @foreach($kodeArsips as $ka)
                            <option value="{{ $ka->id }}" {{ old('kode_arsip_id') == $ka->id ? 'selected' : '' }}>
                                {{ $ka->kode }} — {{ $ka->nama_klasifikasi }}
                            </option>
                        @endforeach
                    </select>
                    @error('kode_arsip_id') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Sifat -->
                <div class="space-y-1.5">
                    <label for="sifat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sifat Surat <span class="text-rose-500">*</span></label>
                    <select id="sifat" name="sifat" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        @foreach(\App\Models\SuratMasuk::SIFAT_LABELS as $key => $label)
                            <option value="{{ $key }}" {{ old('sifat', 'biasa') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('sifat') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Surat Dari -->
                <div class="space-y-1.5 md:col-span-2">
                    <label for="surat_dari" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Alamat Pengirim / Surat Dari <span class="text-rose-500">*</span></label>
                    <input type="text" id="surat_dari" name="surat_dari" value="{{ old('surat_dari') }}" required placeholder="Contoh: Direktorat Kepolisian Perairan dan Udara / Setda SS" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('surat_dari') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Nomor Surat -->
                <div class="space-y-1.5">
                    <label for="nomor_surat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Nomor Surat</label>
                    <input type="text" id="nomor_surat" name="nomor_surat" value="{{ old('nomor_surat') }}" placeholder="Contoh: B/427/XII/2026/Dit Polairud" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('nomor_surat') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Tanggal Surat -->
                <div class="space-y-1.5">
                    <label for="tanggal_surat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tanggal Surat</label>
                    <input type="date" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat') }}" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('tanggal_surat') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Tanggal Diterima -->
                <div class="space-y-1.5">
                    <label for="tanggal_diterima" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tanggal Diterima <span class="text-rose-500">*</span></label>
                    <input type="date" id="tanggal_diterima" name="tanggal_diterima" value="{{ old('tanggal_diterima', now()->format('Y-m-d')) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('tanggal_diterima') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Waktu Diterima -->
                <div class="space-y-1.5">
                    <label for="waktu_diterima" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Waktu Diterima</label>
                    <input type="time" id="waktu_diterima" name="waktu_diterima" value="{{ old('waktu_diterima', now()->format('H:i')) }}" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('waktu_diterima') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Perihal -->
                <div class="space-y-1.5 md:col-span-2">
                    <label for="perihal" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Perihal / Hal <span class="text-rose-500">*</span></label>
                    <input type="text" id="perihal" name="perihal" value="{{ old('perihal') }}" required placeholder="Contoh: Permohonan Rekomendasi Kelayakan Pengolahan" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @error('perihal') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Ringkasan -->
                <div class="space-y-1.5 md:col-span-2">
                    <label for="ringkasan" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Ringkasan / Catatan Awal (Opsional)</label>
                    <textarea id="ringkasan" name="ringkasan" rows="3" placeholder="Ringkasan isi surat bila diperlukan..." class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">{{ old('ringkasan') }}</textarea>
                    @error('ringkasan') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- File Surat -->
                <div class="space-y-1.5 md:col-span-2">
                    <label for="file_surat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Scan / Lampiran Surat (PDF, DOC, DOCX, JPG, PNG — maks 10MB)</label>
                    <input type="file" id="file_surat" name="file_surat" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-700 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @error('file_surat') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- BPMN AS-IS Gateway: Lolos Pemeriksaan? -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-3">
                <p class="text-xs font-bold text-slate-800 uppercase tracking-wider">Hasil Pemeriksaan Administrasi Umum</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3 rounded-xl bg-white border cursor-pointer transition-all" :class="hasil === 'lolos' ? 'border-emerald-400 ring-1 ring-emerald-200' : 'border-slate-200'">
                        <input type="radio" name="hasil_pemeriksaan" value="lolos" x-model="hasil" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-xs">
                            <span class="font-bold text-slate-800 block">Lolos Pemeriksaan</span>
                            <span class="text-slate-500">Catat di buku agenda & teruskan ke Ajudan.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 p-3 rounded-xl bg-white border cursor-pointer transition-all" :class="hasil === 'tolak' ? 'border-rose-400 ring-1 ring-rose-200' : 'border-slate-200'">
                        <input type="radio" name="hasil_pemeriksaan" value="tolak" x-model="hasil" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <span class="text-xs">
                            <span class="font-bold text-slate-800 block">Tolak / Tidak Lolos</span>
                            <span class="text-slate-500">Surat tidak lengkap atau salah alamat.</span>
                        </span>
                    </label>
                </div>

                <div x-show="hasil === 'tolak'" x-cloak class="space-y-1.5 pt-2">
                    <label for="alasan_tolak" class="text-xs font-semibold text-rose-600 uppercase tracking-wider block">Alasan Penolakan <span class="text-rose-500">*</span></label>
                    <textarea id="alasan_tolak" name="alasan_tolak" rows="2" placeholder="Tuliskan alasan surat tidak lolos pemeriksaan..." class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-slate-700 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500">{{ old('alasan_tolak') }}</textarea>
                    @error('alasan_tolak') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('surat-masuk.index') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                    Simpan Surat Masuk
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
