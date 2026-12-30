<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Disposisi {{ $suratMasuk->no_urut_format }}/{{ $suratMasuk->tahun_agenda }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
        .doc-table td, .doc-table th {
            border: 1px solid #000000;
            padding: 5px 8px;
            vertical-align: top;
        }
        .checkbox-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 13px;
            height: 13px;
            border: 1px solid #000000;
            font-size: 10px;
            line-height: 1;
            margin-right: 6px;
            flex-shrink: 0;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-slate-100 py-8 font-serif text-black">
    <!-- Toolbar -->
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex items-center justify-between gap-3 px-4 font-sans">
        <a href="{{ route('surat-masuk.show', $suratMasuk) }}" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← Kembali ke Detail
        </a>
        <button onclick="window.print()" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- Official Sheet -->
    <div class="sheet max-w-[210mm] mx-auto bg-white border border-slate-300 shadow-lg p-10 text-[12px] leading-snug">
        <!-- Kop Surat Resmi -->
        <div class="border-b-4 border-double border-black pb-3 mb-4 text-center">
            <p class="text-[13px] tracking-wide uppercase font-semibold">Pemerintah Provinsi Sumatera Selatan</p>
            <h1 class="text-[19px] tracking-wide uppercase font-extrabold mt-0.5">Dinas Kelautan dan Perikanan</h1>
            <p class="text-[10px] mt-1">JL. Pangeran Ratu, Jakabaring Kec. Seberang Ulu I, Palembang</p>
            <p class="text-[10px]">Telp./Fax. (0711) 518757 Kodepos 30257</p>
            <p class="text-[10px]">Website: www.dislutkan.sumselprov.go.id &nbsp;&nbsp; Email: dkp@dislutkan.sumselprov.go.id</p>
        </div>

        <table class="doc-table w-full border-collapse">
            <tr>
                <th colspan="2" class="text-center text-[13px] font-bold uppercase tracking-wider py-2">
                    Lembar Disposisi
                </th>
            </tr>
            <tr>
                <td class="w-1/2 p-0">
                    <table class="w-full border-collapse">
                        <tr>
                            <td class="border-0 border-b border-black w-28">Surat dari</td>
                            <td class="border-0 border-b border-black">: {{ $suratMasuk->surat_dari }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 border-b border-black">No. Surat</td>
                            <td class="border-0 border-b border-black">: {{ $suratMasuk->nomor_surat ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td class="border-0">Tgl. Surat</td>
                            <td class="border-0">: {{ $suratMasuk->tanggal_surat?->format('d/m/Y') ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
                <td class="w-1/2 p-0">
                    <table class="w-full border-collapse">
                        <tr>
                            <td class="border-0 border-b border-black w-28">Diterima tgl</td>
                            <td class="border-0 border-b border-black">: {{ $suratMasuk->tanggal_diterima->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 border-b border-black">Waktu</td>
                            <td class="border-0 border-b border-black">: {{ $suratMasuk->waktu_diterima ? \Illuminate\Support\Str::substr($suratMasuk->waktu_diterima, 0, 5) : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 border-b border-black">No. Agenda</td>
                            <td class="border-0 border-b border-black font-bold font-mono">: {{ $suratMasuk->no_urut_format }}@if($suratMasuk->kodeArsip) ({{ $suratMasuk->kodeArsip->kode }})@endif</td>
                        </tr>
                        <tr>
                            <td class="border-0" colspan="2">
                                <div class="mb-1">Sifat :</div>
                                <div class="flex flex-wrap gap-3 text-[11px]">
                                    <span class="inline-flex items-center">
                                        <span class="checkbox-box">{{ $suratMasuk->sifat === 'sangat_segera' ? '✓' : '' }}</span>Sangat segera
                                    </span>
                                    <span class="inline-flex items-center">
                                        <span class="checkbox-box">{{ $suratMasuk->sifat === 'segera' ? '✓' : '' }}</span>Segera
                                    </span>
                                    <span class="inline-flex items-center">
                                        <span class="checkbox-box">{{ $suratMasuk->sifat === 'rahasia' ? '✓' : '' }}</span>Rahasia
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="py-3">
                    <span class="inline-block w-24 font-semibold">Hal</span>: {{ $suratMasuk->perihal }}
                </td>
            </tr>
            <tr>
                <td class="w-1/2 py-2">
                    <p class="font-semibold mb-2">Diteruskan kepada Yth Sdr :</p>
                    <ul class="space-y-1.5 text-[11px]">
                        @foreach($tujuanBidangs as $bidang)
                            <li class="flex items-center">
                                <span class="checkbox-box">{{ in_array($bidang->id, $selectedBidangIds, true) ? '✓' : '' }}</span>
                                <span>{{ $bidang->nama_bidang }}</span>
                            </li>
                        @endforeach
                    </ul>
                </td>
                <td class="w-1/2 py-2">
                    <p class="font-semibold mb-2">Disposisi :</p>
                    <ul class="space-y-1.5 text-[11px]">
                        @foreach(\App\Models\Disposisi::INSTRUKSI_OPTIONS as $key => $label)
                            <li class="flex items-center">
                                <span class="checkbox-box">{{ in_array($key, $selectedInstruksi, true) ? '✓' : '' }}</span>
                                <span>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="h-44 relative">
                    <p class="font-semibold mb-1">Catatan :</p>
                    <p class="whitespace-pre-line text-[11px] min-h-[70px]">{{ $rootDisposisi?->catatan }}</p>

                    <div class="mt-10 text-right pr-6">
                        <p>
                            Palembang,
                            {{ $rootDisposisi?->tanggal_disposisi ? $rootDisposisi->tanggal_disposisi->translatedFormat('d F Y') : '..........................' }}
                        </p>
                        <p class="mt-10 font-bold underline">
                            {{ $rootDisposisi?->pengirim?->name ?? 'Kepala Dinas' }}
                        </p>
                    </div>
                </td>
            </tr>
        </table>

        @if($rootDisposisi && $rootDisposisi->penerimas->isNotEmpty())
            <div class="mt-5 font-sans">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Bukti Tanda Terima Digital (Pengganti Tanda Tangan 3 Rangkap)
                </p>
                <table class="w-full text-[10px] border-collapse">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-400 px-2 py-1 text-left">Unit Tujuan</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Status</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Diterima Oleh</th>
                            <th class="border border-slate-400 px-2 py-1 text-left">Waktu Terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rootDisposisi->penerimas as $p)
                            <tr>
                                <td class="border border-slate-400 px-2 py-1">{{ $p->bidang->nama_bidang ?? '-' }}</td>
                                <td class="border border-slate-400 px-2 py-1">{{ $p->status_label }}</td>
                                <td class="border border-slate-400 px-2 py-1">{{ $p->diterimaOleh->name ?? '-' }}</td>
                                <td class="border border-slate-400 px-2 py-1">{{ $p->diterima_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</body>
</html>
