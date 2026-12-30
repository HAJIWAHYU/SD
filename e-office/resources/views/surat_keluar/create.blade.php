@extends('layouts.app')

@section('content')
<div class="space-y-6 max-w-4xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">
                {{ $modeSuratKeluar === 'mandiri_ttd_manual' ? 'Ambil Nomor Surat Keluar' : 'Buat Draft Surat Keluar' }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                Asal bidang: <strong>{{ auth()->user()->bidang->nama_bidang ?? '-' }}</strong>.
                @if($modeSuratKeluar === 'mandiri_ttd_manual')
                    Nomor agenda & nomor surat langsung terbit otomatis tanpa menunggu persetujuan Admin Umum (TTD dilakukan manual).
                @else
                    Nomor surat akan ditetapkan oleh Administrasi Umum.
                @endif
            </p>
        </div>
        <a href="{{ route('surat-keluar.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl">Kembali</a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
        <form action="{{ route('surat-keluar.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6"
              x-data="{ tujuanTipe: @js(old('tujuan_tipe', 'eksternal')) }">
            @csrf

            @if($modeSuratKeluar === 'mandiri_ttd_manual')
                <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-indigo-800">Mode Ambil Nomor Mandiri (TTD Manual)</p>
                        <p class="text-[11px] text-indigo-600">Pilih Kode Arsip lalu klik <strong>Ambil Nomor Surat Sekarang</strong>. Setelah TTD basah selesai, unggah scan finalnya.</p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-indigo-200 text-xs font-extrabold text-indigo-900 font-mono">
                            Berikutnya: {{ str_pad((string) $previewNoUrut, 3, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="block text-[10px] text-indigo-500 font-mono mt-0.5">{{ $previewFormat }}</span>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label for="tanggal_surat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tanggal Surat <span class="text-rose-500">*</span></label>
                    <input type="date" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', now()->format('Y-m-d')) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                    @error('tanggal_surat') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="kode_arsip_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                        {{ $modeSuratKeluar === 'mandiri_ttd_manual' ? 'Kode Arsip (Wajib untuk Ambil Nomor)' : 'Usulan Kode Arsip (Opsional)' }}
                    </label>
                    <select id="kode_arsip_id" name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- {{ $modeSuratKeluar === 'mandiri_ttd_manual' ? 'Pilih Kode Arsip' : 'Ditetapkan Admin Umum' }} --</option>
                        @foreach($kodeArsips as $ka)
                            <option value="{{ $ka->id }}" {{ old('kode_arsip_id') == $ka->id ? 'selected' : '' }}>{{ $ka->kode }} — {{ $ka->nama_klasifikasi }}</option>
                        @endforeach
                    </select>
                    @error('kode_arsip_id') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="pemohon_staff_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Atas Permintaan Staff (Opsional)</label>
                    <select id="pemohon_staff_id" name="pemohon_staff_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- Tidak Ada --</option>
                        @foreach($staffBidang as $s)
                            <option value="{{ $s->id }}" {{ old('pemohon_staff_id') == $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ strtoupper($s->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="surat_masuk_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Balasan dari Surat Masuk (Opsional)</label>
                    <select id="surat_masuk_id" name="surat_masuk_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- Bukan Surat Balasan --</option>
                        @foreach($suratMasuks as $sm)
                            <option value="{{ $sm->id }}" {{ old('surat_masuk_id', $selectedSuratMasukId) == $sm->id ? 'selected' : '' }}>
                                {{ $sm->no_urut_format }}/{{ $sm->tahun_agenda }} — {{ \Illuminate\Support\Str::limit($sm->perihal, 50) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="perihal" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Perihal <span class="text-rose-500">*</span></label>
                    <input type="text" id="perihal" name="perihal" value="{{ old('perihal') }}" required placeholder="Contoh: Rekomendasi Kelayakan Pengolahan" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                    @error('perihal') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Tujuan -->
                <div class="space-y-2 md:col-span-2 p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Tujuan Surat</p>
                    <div class="flex gap-4 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="tujuan_tipe" value="eksternal" x-model="tujuanTipe"> Eksternal (Instansi Luar)
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="tujuan_tipe" value="internal" x-model="tujuanTipe"> Internal (Staff / Pegawai)
                        </label>
                    </div>

                    <div x-show="tujuanTipe === 'eksternal'" class="pt-2">
                        <input type="text" name="tujuan_surat" value="{{ old('tujuan_surat') }}" placeholder="Nama instansi / pihak luar (opsional)" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                    </div>
                    <div x-show="tujuanTipe === 'internal'" x-cloak class="pt-2">
                        <select name="tujuan_user_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                            <option value="">-- Pilih Penerima Internal --</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}" {{ old('tujuan_user_id') == $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} — {{ $u->bidang->nama_bidang ?? $u->role_label }}
                                </option>
                            @endforeach
                        </select>
                        @error('tujuan_user_id') <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="isi" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Ringkasan / Isi Surat (Opsional)</label>
                    <textarea id="isi" name="isi" rows="4" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">{{ old('isi') }}</textarea>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="file_draft" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Upload Draft Surat (PDF, DOC, DOCX, JPG, PNG — maks 10MB)</label>
                    <input type="file" id="file_draft" name="file_draft" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-700 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-semibold">
                    @error('file_draft') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3">
                <button type="submit" name="aksi_simpan" value="draft" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                    Simpan sebagai Draft
                </button>
                <button type="submit" name="aksi_simpan" value="ajukan" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow">
                    {{ $modeSuratKeluar === 'mandiri_ttd_manual' ? 'Ambil Nomor Surat Sekarang' : 'Simpan & Ajukan ke Admin Umum' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
