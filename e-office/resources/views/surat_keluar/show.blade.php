@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'draft' => 'bg-slate-100 text-slate-600 border-slate-200',
        'menunggu_penomoran' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
        'menunggu_ttd_kabid' => 'bg-purple-50 text-purple-700 border-purple-200',
        'menunggu_verifikasi_ajudan' => 'bg-sky-50 text-sky-700 border-sky-200',
        'menunggu_ttd_pimpinan' => 'bg-amber-50 text-amber-700 border-amber-200',
        'menunggu_upload_final' => 'bg-amber-50 text-amber-700 border-amber-200',
        'ditandatangani' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'revisi' => 'bg-rose-50 text-rose-700 border-rose-200',
        'dibatalkan' => 'bg-rose-100 text-rose-700 border-rose-300',
        'ditolak' => 'bg-rose-100 text-rose-800 border-rose-300',
    ];
@endphp

<div class="space-y-6 max-w-6xl">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[10px] font-bold font-mono">
                    {{ $suratKeluar->nomor_surat ?: 'Belum Dinomori' }}
                </span>
                <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusBadges[$suratKeluar->status] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                    {{ $suratKeluar->status_label }}
                </span>
            </div>
            <h2 class="text-2xl font-bold text-slate-800">{{ $suratKeluar->perihal }}</h2>
            <p class="text-xs text-slate-500 mt-1">Asal Bidang: <strong class="text-slate-700">{{ $suratKeluar->bidang->nama_bidang ?? '-' }}</strong></p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('surat-keluar.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl">Kembali</a>
            @if($canEdit)
                <a href="{{ route('surat-keluar.edit', $suratKeluar) }}" class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-xl">Edit / Ajukan</a>
            @endif
            @if(auth()->user()->isArsiparisBidang() && (int) auth()->user()->bidang_id === (int) $suratKeluar->bidang_id && $suratKeluar->status === 'draft')
                <form action="{{ route('surat-keluar.destroy', $suratKeluar) }}" method="POST" onsubmit="return confirm('Hapus draft surat keluar ini?')" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-xl">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-600 font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-600 font-semibold">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    @if(in_array($suratKeluar->status, ['revisi', 'dibatalkan'], true) && $suratKeluar->alasan_tolak)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
            <span class="font-bold block mb-1">{{ $suratKeluar->status === 'dibatalkan' ? 'Alasan Pembatalan:' : 'Alasan / Catatan Revisi:' }}</span>
            {{ $suratKeluar->alasan_tolak }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                    Informasi Surat Keluar
                </h3>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">No. Urut Agenda</dt>
                        <dd class="font-semibold font-mono text-slate-800 mt-1">{{ $suratKeluar->no_urut !== null ? "{$suratKeluar->no_urut_format} / {$suratKeluar->tahun_agenda}" : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kode Arsip</dt>
                        <dd class="font-semibold text-slate-800 mt-1">
                            @if($suratKeluar->kodeArsip)
                                <span class="font-mono text-indigo-700">{{ $suratKeluar->kodeArsip->kode }}</span> — {{ $suratKeluar->kodeArsip->nama_klasifikasi }}
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Surat</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratKeluar->tanggal_surat?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Kirim</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratKeluar->tanggal_kirim?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tujuan</dt>
                        <dd class="font-semibold text-slate-800 mt-1">
                            {{ $suratKeluar->tujuan_surat ?: '-' }}
                            <span class="text-[10px] text-slate-400 uppercase">({{ $suratKeluar->tujuan_tipe }})</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pembuat Draft</dt>
                        <dd class="font-semibold text-slate-800 mt-1">{{ $suratKeluar->creator->name ?? '-' }}</dd>
                    </div>
                    @if($suratKeluar->pemohonStaff)
                        <div>
                            <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pemohon Staff</dt>
                            <dd class="font-semibold text-slate-800 mt-1">{{ $suratKeluar->pemohonStaff->name }}</dd>
                        </div>
                    @endif
                    @if($suratKeluar->suratMasuk)
                        <div>
                            <dt class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Balasan Dari</dt>
                            <dd class="mt-1">
                                <a href="{{ route('surat-masuk.show', $suratKeluar->suratMasuk) }}" class="font-semibold text-indigo-600 hover:underline">
                                    SM {{ $suratKeluar->suratMasuk->no_urut_format }}/{{ $suratKeluar->suratMasuk->tahun_agenda }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>

                @if($suratKeluar->isi)
                    <div class="pt-4 border-t border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Ringkasan / Isi</p>
                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $suratKeluar->isi }}</p>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600">File Draft</span>
                        @if($suratKeluar->file_draft)
                            <a href="{{ route('surat-keluar.download', [$suratKeluar, 'draft']) }}" class="text-xs font-bold text-indigo-600 hover:underline">Unduh Draft</a>
                        @else
                            <span class="text-[11px] text-slate-400 italic">Tidak ada</span>
                        @endif
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-100 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-emerald-700">File Final (TTD)</span>
                        @if($suratKeluar->file_final)
                            <a href="{{ route('surat-keluar.download', [$suratKeluar, 'final']) }}" class="text-xs font-bold text-emerald-700 hover:underline">Unduh Final</a>
                        @else
                            <span class="text-[11px] text-slate-400 italic">Belum diunggah</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Status TTD Progress -->
            <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 mb-4">Status Pengesahan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl border {{ $suratKeluar->dinomori_at ? 'bg-cyan-50 border-cyan-200' : 'bg-slate-50 border-slate-100' }}">
                        <p class="text-[10px] font-bold uppercase text-slate-400">1. Penomoran</p>
                        <p class="font-bold text-slate-800 mt-1">{{ $suratKeluar->dinomoriBy->name ?? 'Menunggu' }}</p>
                        <p class="text-[10px] text-slate-500">{{ $suratKeluar->dinomori_at?->format('d/m/Y H:i') ?? '-' }}</p>
                    </div>
                    <div class="p-3 rounded-xl border {{ $suratKeluar->ttd_kabid_at ? 'bg-purple-50 border-purple-200' : 'bg-slate-50 border-slate-100' }}">
                        <p class="text-[10px] font-bold uppercase text-slate-400">2. TTD Kabid</p>
                        <p class="font-bold text-slate-800 mt-1">{{ $suratKeluar->ttdKabidBy->name ?? 'Menunggu' }}</p>
                        <p class="text-[10px] text-slate-500">{{ $suratKeluar->ttd_kabid_at?->format('d/m/Y H:i') ?? '-' }}</p>
                    </div>
                    @if($lewatAjudan || $suratKeluar->verifikasi_ajudan_at)
                        <div class="p-3 rounded-xl border {{ $suratKeluar->verifikasi_ajudan_at ? 'bg-sky-50 border-sky-200' : 'bg-slate-50 border-slate-100' }}">
                            <p class="text-[10px] font-bold uppercase text-slate-400">3. Ajudan</p>
                            <p class="font-bold text-slate-800 mt-1">{{ $suratKeluar->verifikasiAjudanBy->name ?? 'Menunggu' }}</p>
                            <p class="text-[10px] text-slate-500">{{ $suratKeluar->verifikasi_ajudan_at?->format('d/m/Y H:i') ?? '-' }}</p>
                        </div>
                    @endif
                    <div class="p-3 rounded-xl border {{ $suratKeluar->ttd_pimpinan_at ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-100' }}">
                        <p class="text-[10px] font-bold uppercase text-slate-400">{{ $lewatAjudan || $suratKeluar->verifikasi_ajudan_at ? '4.' : '3.' }} TTD Kadis</p>
                        <p class="font-bold text-slate-800 mt-1">{{ $suratKeluar->ttdPimpinanBy->name ?? 'Menunggu' }}</p>
                        <p class="text-[10px] text-slate-500">{{ $suratKeluar->ttd_pimpinan_at?->format('d/m/Y H:i') ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Action Panels + Audit Trail -->
        <div class="lg:col-span-5 space-y-6">
            @if($canNomor)
                <div class="bg-white rounded-2xl border border-cyan-300 p-6 shadow-sm space-y-4" x-data="{ keputusan: 'nomor' }">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100">Penomoran Administrasi Umum</h3>
                    <form action="{{ route('surat-keluar.beri-nomor', $suratKeluar) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'nomor' ? 'border-cyan-400 bg-cyan-50 text-cyan-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="nomor" x-model="keputusan"> Beri Nomor
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'revisi' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="revisi" x-model="keputusan"> Minta Revisi
                            </label>
                        </div>

                        <div x-show="keputusan === 'nomor'" class="space-y-3">
                            <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-100 text-[11px] text-indigo-800">
                                Nomor urut berikutnya: <strong class="font-mono">{{ str_pad((string) $previewNoUrut, 3, '0', STR_PAD_LEFT) }}</strong><br>
                                Pola template: <code class="font-mono">{{ $previewFormat }}</code>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Kode Arsip <span class="text-rose-500">*</span></label>
                                <select name="kode_arsip_id" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                                    <option value="">-- Pilih Kode Arsip --</option>
                                    @foreach($kodeArsips as $ka)
                                        <option value="{{ $ka->id }}" {{ $suratKeluar->kode_arsip_id == $ka->id ? 'selected' : '' }}>{{ $ka->kode }} — {{ $ka->nama_klasifikasi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Override Nomor Manual (Opsional)</label>
                                <input type="text" name="nomor_surat_manual" placeholder="Kosongkan untuk generate otomatis" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div x-show="keputusan === 'revisi'" x-cloak class="space-y-1">
                            <label class="text-[10px] font-bold text-rose-600 uppercase tracking-wider block">Alasan Revisi <span class="text-rose-500">*</span></label>
                            <textarea name="alasan_tolak" rows="2" class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 text-white text-xs font-semibold rounded-xl shadow" :class="keputusan === 'nomor' ? 'bg-cyan-600 hover:bg-cyan-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="keputusan === 'nomor' ? 'Tetapkan Nomor & Kirim ke Kabid' : 'Kembalikan untuk Revisi'"></span>
                        </button>
                    </form>
                </div>
            @endif

            @if($canTtdKabid)
                <div class="bg-white rounded-2xl border border-purple-300 p-6 shadow-sm space-y-4" x-data="{ keputusan: 'setujui' }">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100">Persetujuan / TTD Kepala Bidang</h3>
                    <form action="{{ route('surat-keluar.ttd-kabid', $suratKeluar) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'setujui' ? 'border-purple-400 bg-purple-50 text-purple-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="setujui" x-model="keputusan"> Setujui / TTD
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'revisi' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="revisi" x-model="keputusan"> Minta Revisi
                            </label>
                        </div>
                        <div x-show="keputusan === 'setujui'">
                            <textarea name="catatan" rows="2" placeholder="Catatan opsional..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <div x-show="keputusan === 'revisi'" x-cloak>
                            <textarea name="alasan_tolak" rows="2" placeholder="Tuliskan catatan revisi..." class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 text-white text-xs font-semibold rounded-xl shadow" :class="keputusan === 'setujui' ? 'bg-purple-600 hover:bg-purple-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="keputusan === 'setujui' ? '{{ $lewatAjudan ? 'TTD & Teruskan ke Ajudan' : 'TTD & Teruskan ke Kepala Dinas' }}' : 'Kembalikan untuk Revisi'"></span>
                        </button>
                    </form>
                </div>
            @endif

            @if($canVerifikasiAjudan)
                <div class="bg-white rounded-2xl border border-sky-300 p-6 shadow-sm space-y-4" x-data="{ keputusan: 'setujui' }">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100">Verifikasi Ajudan</h3>
                    <form action="{{ route('surat-keluar.verifikasi-ajudan', $suratKeluar) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'setujui' ? 'border-sky-400 bg-sky-50 text-sky-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="setujui" x-model="keputusan"> Teruskan ke Kadis
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'revisi' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="revisi" x-model="keputusan"> Minta Revisi
                            </label>
                        </div>
                        <div x-show="keputusan === 'setujui'">
                            <textarea name="catatan" rows="2" placeholder="Catatan opsional..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <div x-show="keputusan === 'revisi'" x-cloak>
                            <textarea name="alasan_tolak" rows="2" placeholder="Tuliskan catatan revisi..." class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 text-white text-xs font-semibold rounded-xl shadow" :class="keputusan === 'setujui' ? 'bg-sky-600 hover:bg-sky-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="keputusan === 'setujui' ? 'Verifikasi & Teruskan ke Kadis' : 'Kembalikan untuk Revisi'"></span>
                        </button>
                    </form>
                </div>
            @endif

            @if($canTtdPimpinan)
                <div class="bg-white rounded-2xl border border-amber-300 p-6 shadow-sm space-y-4" x-data="{ keputusan: 'setujui' }">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100">TTD Akhir Kepala Dinas</h3>
                    <form action="{{ route('surat-keluar.ttd-pimpinan', $suratKeluar) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'setujui' ? 'border-emerald-400 bg-emerald-50 text-emerald-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="setujui" x-model="keputusan"> TTD / Setujui
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold" :class="keputusan === 'revisi' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200'">
                                <input type="radio" name="keputusan" value="revisi" x-model="keputusan"> Minta Revisi
                            </label>
                        </div>
                        <div x-show="keputusan === 'setujui'">
                            <textarea name="catatan" rows="2" placeholder="Catatan opsional..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <div x-show="keputusan === 'revisi'" x-cloak>
                            <textarea name="alasan_tolak" rows="2" placeholder="Tuliskan catatan revisi..." class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 text-white text-xs font-semibold rounded-xl shadow" :class="keputusan === 'setujui' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                            <span x-text="keputusan === 'setujui' ? 'Sahkan & Kembalikan ke Bidang' : 'Kembalikan untuk Revisi'"></span>
                        </button>
                    </form>
                </div>
            @endif

            @if($canDistribusi)
                <div class="bg-white rounded-2xl border border-emerald-300 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100">
                        {{ $suratKeluar->status === 'menunggu_upload_final' ? 'Upload Scan Final (TTD Manual) & Kirim' : 'Distribusi / Kirim Surat Final' }}
                    </h3>
                    @if($suratKeluar->status === 'menunggu_upload_final')
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Cantumkan nomor <strong class="font-mono text-slate-800">{{ $suratKeluar->nomor_surat }}</strong> pada surat fisik, lakukan TTD basah Kabid & Kadis secara manual, lalu unggah scan finalnya di sini.
                        </p>
                    @endif
                    <form action="{{ route('surat-keluar.distribusi', $suratKeluar) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Tanggal Kirim <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_kirim" value="{{ old('tanggal_kirim', now()->format('Y-m-d')) }}" required class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Tujuan Akhir (opsional perbarui)</label>
                            <input type="text" name="tujuan_surat" value="{{ old('tujuan_surat', $suratKeluar->tujuan_surat) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">
                                Upload Scan Final Bertanda Tangan @if($suratKeluar->status === 'menunggu_upload_final')<span class="text-rose-500">*</span>@endif
                            </label>
                            <input type="file" name="file_final" {{ $suratKeluar->status === 'menunggu_upload_final' ? 'required' : '' }} accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold">
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow">
                            Tandai Terkirim & Arsipkan di Buku Agenda
                        </button>
                    </form>
                </div>
            @endif

            @if($canBatalkan)
                <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm space-y-3" x-data="{ open: false }">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold text-rose-700">Batalkan Nomor Surat Ini?</h3>
                            <p class="text-[10px] text-slate-500">Nomor tetap tersimpan di Buku Agenda (tidak loncat/terhapus).</p>
                        </div>
                        <button type="button" @click="open = !open" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold rounded-lg shrink-0">
                            <span x-text="open ? 'Tutup' : 'Batalkan'"></span>
                        </button>
                    </div>
                    <form x-show="open" x-cloak action="{{ route('surat-keluar.batalkan', $suratKeluar) }}" method="POST" onsubmit="return confirm('Tandai nomor surat ini sebagai DIBATALKAN?')" class="space-y-3 pt-2 border-t border-rose-100">
                        @csrf
                        <textarea name="alasan_tolak" rows="2" required placeholder="Tuliskan alasan pembatalan nomor..." class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs"></textarea>
                        <button type="submit" class="w-full px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl">
                            Konfirmasi Batalkan Nomor
                        </button>
                    </form>
                </div>
            @endif

            <!-- Audit Trail -->
            <div class="bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-purple-500 rounded-full"></span>
                    Riwayat Proses (Audit Trail)
                </h3>
                <ol class="space-y-4">
                    @forelse($suratKeluar->logs as $log)
                        <li class="relative pl-5 border-l-2 border-slate-200">
                            <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-indigo-500"></span>
                            <p class="text-xs font-bold text-slate-800">{{ $log->aksi }}</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">{{ $log->user->name ?? 'Sistem' }} • {{ $log->created_at->format('d/m/Y H:i') }}</p>
                            @if($log->catatan)
                                <p class="text-[11px] text-slate-600 mt-1 bg-slate-50 rounded-lg px-3 py-2 border border-slate-100">{{ $log->catatan }}</p>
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
