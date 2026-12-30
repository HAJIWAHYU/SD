@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'menunggu_verifikasi_ajudan' => 'bg-sky-50 text-sky-700 border-sky-200',
        'ditolak_umum' => 'bg-rose-50 text-rose-700 border-rose-200',
        'ditolak_ajudan' => 'bg-rose-50 text-rose-700 border-rose-200',
        'menunggu_disposisi' => 'bg-amber-50 text-amber-700 border-amber-200',
        'sudah_didisposisi' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'diteruskan_unit' => 'bg-purple-50 text-purple-700 border-purple-200',
        'diterima_unit' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
        'diproses' => 'bg-blue-50 text-blue-700 border-blue-200',
        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'diarsipkan' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
    $penerimaBadges = [
        'menunggu_terima' => 'bg-amber-50 text-amber-700',
        'diterima' => 'bg-cyan-50 text-cyan-700',
        'diteruskan' => 'bg-purple-50 text-purple-700',
        'diproses' => 'bg-blue-50 text-blue-700',
        'selesai' => 'bg-emerald-50 text-emerald-700',
    ];
@endphp

<div class="space-y-6 max-w-6xl">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[10px] font-bold font-mono">
                    No. Agenda {{ $suratMasuk->no_urut_format }} / {{ $suratMasuk->tahun_agenda }}
                </span>
                <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusBadges[$suratMasuk->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                    {{ $suratMasuk->status_label }}
                </span>
            </div>
            <h2 class="text-2xl font-bold text-slate-800">{{ $suratMasuk->perihal }}</h2>
            <p class="text-xs text-slate-500 mt-1">Dari: <strong class="text-slate-700">{{ $suratMasuk->surat_dari }}</strong></p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('surat-masuk.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-colors">
                Kembali
            </a>
            <a href="{{ route('surat-masuk.lembar-disposisi', $suratMasuk) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak Lembar Disposisi
            </a>
            @if(auth()->user()->isArsiparisBidang())
                <a href="{{ route('surat-keluar.create', ['surat_masuk_id' => $suratMasuk->id]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition-colors">
                    + Buat Surat Balasan
                </a>
            @endif
            @if($canEdit)
                <a href="{{ route('surat-masuk.edit', $suratMasuk) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-xl transition-colors">
                    Edit
                </a>
                <form action="{{ route('surat-masuk.destroy', $suratMasuk) }}" method="POST" onsubmit="return confirm('Hapus surat masuk {{ $suratMasuk->no_urut_format }}?')" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-xl transition-colors">
                        Hapus
                    </button>
                </form>
            @endif
        </div>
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
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    @if(in_array($suratMasuk->status, ['ditolak_umum', 'ditolak_ajudan'], true) && $suratMasuk->alasan_tolak)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
            <span class="font-bold block mb-1">Alasan Penolakan:</span>
            {{ $suratMasuk->alasan_tolak }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Metadata Surat Masuk -->
            <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                    Informasi Surat Masuk
                </h3>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Surat Dari</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratMasuk->surat_dari }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kode Klasifikasi</dt>
                        <dd class="font-semibold text-slate-800 mt-1">
                            @if($suratMasuk->kodeArsip)
                                <span class="font-mono text-indigo-700">{{ $suratMasuk->kodeArsip->kode }}</span> — {{ $suratMasuk->kodeArsip->nama_klasifikasi }}
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nomor Surat</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratMasuk->nomor_surat ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Surat</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratMasuk->tanggal_surat?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Diterima Tanggal / Waktu</dt>
                        <dd class="font-semibold text-slate-800 mt-1">
                            {{ $suratMasuk->tanggal_diterima->format('d/m/Y') }}
                            @if($suratMasuk->waktu_diterima) • {{ \Illuminate\Support\Str::substr($suratMasuk->waktu_diterima, 0, 5) }} @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sifat</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratMasuk->sifat_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Dicatat Oleh</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratMasuk->creator->name ?? '-' }}</dd>
                    </div>
                    @if($suratMasuk->ajudan)
                        <div>
                            <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Diverifikasi Ajudan</dt>
                            <dd class="font-semibold text-slate-800 mt-1">
                                {{ $suratMasuk->ajudan->name }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $suratMasuk->ajudan_verified_at?->format('d/m/Y H:i') }}</span>
                            </dd>
                        </div>
                    @endif
                </dl>

                @if($suratMasuk->ringkasan)
                    <div class="pt-4 border-t border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Ringkasan</p>
                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $suratMasuk->ringkasan }}</p>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Lampiran Surat</span>
                    @if($suratMasuk->file_surat)
                        <a href="{{ route('surat-masuk.download', $suratMasuk) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors">
                            Unduh Berkas
                        </a>
                    @else
                        <span class="text-xs text-slate-400 italic">Tidak ada lampiran</span>
                    @endif
                </div>
            </div>

            <!-- Form Disposisi Kepala Dinas -->
            @if($canDisposisiPimpinan)
                <div class="bg-white rounded-2xl border border-amber-300 p-6 shadow-sm space-y-5">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-amber-500 rounded-full"></span>
                        Form Disposisi Kepala Dinas
                    </h3>

                    <form action="{{ route('surat-masuk.disposisi.store', $suratMasuk) }}" method="POST" class="space-y-5">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="tanggal_disposisi" class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Tanggal Disposisi</label>
                            <input type="date" id="tanggal_disposisi" name="tanggal_disposisi" value="{{ old('tanggal_disposisi', now()->format('Y-m-d')) }}" required class="w-full sm:w-56 bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-2">
                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Diteruskan kepada Yth Sdr : <span class="text-rose-500">*</span></p>
                                <div class="space-y-2 p-3 rounded-xl bg-slate-50 border border-slate-200/60">
                                    @foreach($tujuanBidangs as $bidang)
                                        <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="bidang_ids[]" value="{{ $bidang->id }}" {{ in_array($bidang->id, old('bidang_ids', [])) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>{{ $bidang->nama_bidang }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="space-y-2">
                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Instruksi Disposisi : <span class="text-rose-500">*</span></p>
                                <div class="space-y-2 p-3 rounded-xl bg-slate-50 border border-slate-200/60">
                                    @foreach(\App\Models\Disposisi::INSTRUKSI_OPTIONS as $key => $label)
                                        <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="instruksi[]" value="{{ $key }}" {{ in_array($key, old('instruksi', [])) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="catatan_disposisi" class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Catatan Tambahan</label>
                            <textarea id="catatan_disposisi" name="catatan" rows="3" placeholder="Tuliskan arahan khusus bila ada..." class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-700">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                                Simpan Disposisi & Kembalikan ke Ajudan
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Panel Aksi Penerima Disposisi (Kabid / Kasi / Staff) -->
            @foreach($myPenerimas as $p)
                @if($suratMasuk->diteruskan_unit_at && in_array($p->status, ['menunggu_terima', 'diterima', 'diproses'], true))
                    <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-800">
                                Tindakan Anda ({{ $p->user->name ?? $p->bidang->nama_bidang ?? 'Unit' }})
                            </h3>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $penerimaBadges[$p->status] ?? 'bg-slate-100 text-slate-600' }}">
                                {{ $p->status_label }}
                            </span>
                        </div>

                        @if($p->status === 'menunggu_terima')
                            <p class="text-xs text-slate-500">
                                Konfirmasi terima digital ini menggantikan tanda tangan penerimaan lembar disposisi 3 rangkap kertas.
                            </p>
                            <form action="{{ route('disposisi-penerima.terima', $p) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-5 py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                                    Konfirmasi Terima Digital
                                </button>
                            </form>
                        @else
                            <div x-data="{ mode: '{{ $forwardTargets->isNotEmpty() ? 'teruskan' : 'tindak_lanjut' }}' }" class="space-y-4">
                                @if($forwardTargets->isNotEmpty())
                                    <div class="flex gap-2">
                                        <button type="button" @click="mode = 'teruskan'" :class="mode === 'teruskan' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                                            Teruskan ke {{ auth()->user()->isKabid() ? 'Kasi / Staff' : 'Staff' }}
                                        </button>
                                        <button type="button" @click="mode = 'tindak_lanjut'" :class="mode === 'tindak_lanjut' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                                            Tindak Lanjuti Sendiri
                                        </button>
                                    </div>

                                    <form x-show="mode === 'teruskan'" action="{{ route('disposisi-penerima.teruskan', $p) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <div class="space-y-2">
                                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Pilih Penerima di Bidang Anda <span class="text-rose-500">*</span></p>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200/60">
                                                @foreach($forwardTargets as $target)
                                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                                        <input type="checkbox" name="user_ids[]" value="{{ $target->id }}" class="rounded border-slate-300 text-indigo-600">
                                                        <span><strong>{{ $target->name }}</strong> <span class="text-slate-400">({{ strtoupper($target->role) }})</span></span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Arahan / Catatan Tambahan</label>
                                            <textarea name="catatan" rows="2" placeholder="Tuliskan arahan lanjutan untuk Kasi/Staff..." class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700"></textarea>
                                        </div>

                                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                                            Kirim Disposisi Lanjutan
                                        </button>
                                    </form>
                                @endif

                                <form x-show="mode === 'tindak_lanjut'" action="{{ route('disposisi-penerima.tindak-lanjut', $p) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                                    @csrf
                                    <div class="space-y-1.5">
                                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Status Tindak Lanjut</label>
                                        <select name="status_tindak_lanjut" class="w-full sm:w-56 bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700">
                                            <option value="diproses" {{ $p->status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                                            <option value="selesai">Selesai</option>
                                        </select>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Catatan / Laporan Hasil Tindak Lanjut <span class="text-rose-500">*</span></label>
                                        <textarea name="catatan_tindak_lanjut" rows="3" required placeholder="Laporkan progres atau hasil pelaksanaan instruksi..." class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700">{{ $p->catatan_tindak_lanjut }}</textarea>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Upload Bukti / Dokumen Hasil (Opsional)</label>
                                        <input type="file" name="file_bukti" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold">
                                    </div>

                                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                                        Simpan Tindak Lanjut
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach

            <!-- Rantai Disposisi Berjenjang -->
            @if($suratMasuk->disposisis->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-emerald-500 rounded-full"></span>
                        Rantai Disposisi & Tindak Lanjut
                    </h3>

                    <div class="space-y-4">
                        @foreach($suratMasuk->disposisis as $disp)
                            <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/60 space-y-3 {{ $disp->parent_id ? 'ml-4 sm:ml-8 border-l-4 border-l-indigo-400' : 'border-l-4 border-l-amber-500' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">
                                            Level: {{ strtoupper($disp->level) }}
                                        </span>
                                        <p class="text-xs font-bold text-slate-800">
                                            {{ $disp->pengirim->name ?? '-' }}
                                            <span class="font-normal text-slate-400">• {{ $disp->tanggal_disposisi->format('d/m/Y') }}</span>
                                        </p>
                                    </div>
                                </div>

                                @if(!empty($disp->instruksi))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($disp->instruksi as $kode)
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-semibold">
                                                {{ \App\Models\Disposisi::INSTRUKSI_OPTIONS[$kode] ?? $kode }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if($disp->catatan)
                                    <p class="text-xs text-slate-700 bg-white rounded-lg px-3 py-2 border border-slate-100">{{ $disp->catatan }}</p>
                                @endif

                                <div class="space-y-2 pt-1">
                                    @foreach($disp->penerimas as $p)
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-lg bg-white border border-slate-100 text-xs">
                                            <div>
                                                <span class="font-semibold text-slate-800">{{ $p->user->name ?? $p->bidang->nama_bidang ?? '-' }}</span>
                                                @if($p->diterima_at)
                                                    <span class="block text-[10px] text-slate-400">Diterima {{ $p->diterimaOleh->name ?? '' }} • {{ $p->diterima_at->format('d/m/Y H:i') }}</span>
                                                @endif
                                                @if($p->catatan_tindak_lanjut)
                                                    <p class="text-[11px] text-slate-600 mt-1">{{ $p->catatan_tindak_lanjut }}</p>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($p->file_bukti)
                                                    <a href="{{ route('disposisi-penerima.bukti', $p) }}" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10px] font-semibold">
                                                        Unduh Bukti
                                                    </a>
                                                @endif
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $penerimaBadges[$p->status] ?? 'bg-slate-100 text-slate-600' }}">
                                                    {{ $p->status_label }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Contextual Action Panels + Audit Trail -->
        <div class="lg:col-span-5 space-y-6">
            @if($canVerifyAjudan)
                <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm space-y-4" x-data="{ keputusan: 'setujui' }">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-sky-500 rounded-full"></span>
                        Verifikasi Ajudan
                    </h3>
                    <form action="{{ route('surat-masuk.verifikasi-ajudan', $suratMasuk) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'setujui' ? 'border-emerald-400 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600'">
                                <input type="radio" name="keputusan" value="setujui" x-model="keputusan" class="text-emerald-600">
                                Setujui & Teruskan
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'tolak' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200 text-slate-600'">
                                <input type="radio" name="keputusan" value="tolak" x-model="keputusan" class="text-rose-600">
                                Tolak
                            </label>
                        </div>

                        <div x-show="keputusan === 'setujui'" class="space-y-1.5">
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Catatan untuk Pimpinan (Opsional)</label>
                            <textarea name="catatan" rows="2" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-700"></textarea>
                        </div>

                        <div x-show="keputusan === 'tolak'" x-cloak class="space-y-1.5">
                            <label class="text-[10px] font-bold text-rose-600 uppercase tracking-wider block">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea name="alasan_tolak" rows="2" class="w-full bg-white border border-rose-200 rounded-xl px-3.5 py-2 text-xs text-slate-700"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 text-white text-xs font-semibold rounded-xl shadow transition-colors" :class="keputusan === 'setujui' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="keputusan === 'setujui' ? 'Verifikasi & Teruskan ke Kepala Dinas' : 'Tolak Surat Masuk'"></span>
                        </button>
                    </form>
                </div>
            @endif

            @if($canKembalikanAdmin)
                <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-slate-800">Kembalikan ke Administrasi Umum</h3>
                    <p class="text-xs text-slate-500">Kepala Dinas telah selesai memberikan disposisi. Serahkan kembali ke Administrasi Umum untuk dikirim ke unit tujuan.</p>
                    <form action="{{ route('surat-masuk.kembalikan-admin', $suratMasuk) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                            Serahkan ke Administrasi Umum
                        </button>
                    </form>
                </div>
            @endif

            @if($canKirimUnit)
                <div class="bg-white rounded-2xl border border-purple-200 p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-slate-800">Teruskan ke Unit Tujuan</h3>
                    <p class="text-xs text-slate-500">Kirim surat dan lembar disposisi secara digital kepada bidang/unit tujuan agar dapat dikonfirmasi terima.</p>
                    <form action="{{ route('surat-masuk.kirim-unit', $suratMasuk) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                            Kirim ke Bidang / Unit Tujuan
                        </button>
                    </form>
                </div>
            @endif

            @if($canArsipkan)
                <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-slate-800">Arsipkan Surat Masuk</h3>
                    <p class="text-xs text-slate-500">Seluruh tindak lanjut telah selesai. Pindahkan surat ini ke status arsip.</p>
                    <form action="{{ route('surat-masuk.arsipkan', $suratMasuk) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow transition-colors">
                            Arsipkan Surat
                        </button>
                    </form>
                </div>
            @endif

            <!-- Audit Trail Timeline -->
            @if($suratMasuk->suratKeluarBalasan->isNotEmpty())
                <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-slate-800">Surat Keluar Balasan Terkait</h3>
                    <ul class="space-y-2 text-xs">
                        @foreach($suratMasuk->suratKeluarBalasan as $sk)
                            <li class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <div>
                                    <span class="font-bold text-slate-800 block">{{ $sk->nomor_surat ?: 'Belum Dinomori' }}</span>
                                    <span class="text-slate-500">{{ $sk->perihal }}</span>
                                </div>
                                <a href="{{ route('surat-keluar.show', $sk) }}" class="text-indigo-600 font-semibold hover:underline shrink-0">Buka</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-purple-500 rounded-full"></span>
                    Riwayat Proses (Audit Trail)
                </h3>

                <ol class="space-y-4">
                    @forelse($suratMasuk->logs as $log)
                        <li class="relative pl-5 border-l-2 border-slate-200">
                            <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-indigo-500"></span>
                            <p class="text-xs font-bold text-slate-800">{{ $log->aksi }}</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">
                                {{ $log->user->name ?? 'Sistem' }} • {{ $log->created_at->format('d/m/Y H:i') }}
                            </p>
                            @if($log->catatan)
                                <p class="text-[11px] text-slate-600 mt-1 bg-slate-50 rounded-lg px-3 py-2 border border-slate-100">
                                    {{ $log->catatan }}
                                </p>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs text-slate-400 italic">Belum ada riwayat aktivitas.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
