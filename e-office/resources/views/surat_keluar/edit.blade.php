@extends('layouts.app')

@section('content')
<div class="space-y-6 max-w-4xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Edit / Revisi Surat Keluar</h2>
            <p class="text-xs text-slate-500 mt-1">
                @if($suratKeluar->nomor_surat)
                    Nomor surat <strong class="font-mono">{{ $suratKeluar->nomor_surat }}</strong> akan tetap dipertahankan setelah revisi diajukan ulang.
                @else
                    Perbarui draft surat keluar sebelum diajukan ke Administrasi Umum.
                @endif
            </p>
        </div>
        <a href="{{ route('surat-keluar.show', $suratKeluar) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl">Kembali</a>
    </div>

    @if($suratKeluar->alasan_tolak)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
            <span class="font-bold block mb-1">Catatan Revisi:</span>
            {{ $suratKeluar->alasan_tolak }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
        <form action="{{ route('surat-keluar.update', $suratKeluar) }}" method="POST" enctype="multipart/form-data" class="space-y-6"
              x-data="{ tujuanTipe: @js(old('tujuan_tipe', $suratKeluar->tujuan_tipe)) }">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label for="tanggal_surat" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tanggal Surat <span class="text-rose-500">*</span></label>
                    <input type="date" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', $suratKeluar->tanggal_surat?->format('Y-m-d')) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                </div>

                <div class="space-y-1.5">
                    <label for="kode_arsip_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kode Arsip</label>
                    <select id="kode_arsip_id" name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- Ditetapkan Admin Umum --</option>
                        @foreach($kodeArsips as $ka)
                            <option value="{{ $ka->id }}" {{ old('kode_arsip_id', $suratKeluar->kode_arsip_id) == $ka->id ? 'selected' : '' }}>{{ $ka->kode }} — {{ $ka->nama_klasifikasi }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="pemohon_staff_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Atas Permintaan Staff</label>
                    <select id="pemohon_staff_id" name="pemohon_staff_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- Tidak Ada --</option>
                        @foreach($staffBidang as $s)
                            <option value="{{ $s->id }}" {{ old('pemohon_staff_id', $suratKeluar->pemohon_staff_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="surat_masuk_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Balasan dari Surat Masuk</label>
                    <select id="surat_masuk_id" name="surat_masuk_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                        <option value="">-- Bukan Surat Balasan --</option>
                        @foreach($suratMasuks as $sm)
                            <option value="{{ $sm->id }}" {{ old('surat_masuk_id', $suratKeluar->surat_masuk_id) == $sm->id ? 'selected' : '' }}>
                                {{ $sm->no_urut_format }}/{{ $sm->tahun_agenda }} — {{ \Illuminate\Support\Str::limit($sm->perihal, 50) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="perihal" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Perihal <span class="text-rose-500">*</span></label>
                    <input type="text" id="perihal" name="perihal" value="{{ old('perihal', $suratKeluar->perihal) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                </div>

                <div class="space-y-2 md:col-span-2 p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Tujuan Surat</p>
                    <div class="flex gap-4 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="tujuan_tipe" value="eksternal" x-model="tujuanTipe"> Eksternal
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="tujuan_tipe" value="internal" x-model="tujuanTipe"> Internal
                        </label>
                    </div>
                    <div x-show="tujuanTipe === 'eksternal'" class="pt-2">
                        <input type="text" name="tujuan_surat" value="{{ old('tujuan_surat', $suratKeluar->tujuan_surat) }}" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                    </div>
                    <div x-show="tujuanTipe === 'internal'" x-cloak class="pt-2">
                        <select name="tujuan_user_id" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">
                            <option value="">-- Pilih Penerima Internal --</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}" {{ old('tujuan_user_id', $suratKeluar->tujuan_user_id) == $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} — {{ $u->bidang->nama_bidang ?? $u->role_label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="isi" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Ringkasan / Isi Surat</label>
                    <textarea id="isi" name="isi" rows="4" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">{{ old('isi', $suratKeluar->isi) }}</textarea>
                </div>

                <div class="space-y-1.5 md:col-span-2">
                    <label for="file_draft" class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Ganti Draft Surat (Opsional)</label>
                    <input type="file" id="file_draft" name="file_draft" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-700 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-semibold">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3">
                <button type="submit" name="aksi_simpan" value="draft" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">
                    Simpan Perubahan
                </button>
                <button type="submit" name="aksi_simpan" value="ajukan" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow">
                    @if($suratKeluar->no_urut)
                        Ajukan Ulang ke Kabid
                    @elseif($modeSuratKeluar === 'mandiri_ttd_manual')
                        Ambil Nomor Surat Sekarang
                    @else
                        Ajukan ke Admin Umum
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
