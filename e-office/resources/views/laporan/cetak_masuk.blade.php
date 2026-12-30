<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Agenda Surat-Surat Masuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
        .agenda-table th, .agenda-table td {
            border: 1px solid #000000;
            padding: 5px 6px;
            vertical-align: top;
        }
    </style>
</head>
<body class="bg-slate-100 py-6 font-serif text-black">
    <div class="no-print max-w-[297mm] mx-auto mb-4 flex items-center justify-between px-4 font-sans">
        <a href="{{ route('laporan.index') }}" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700">← Kembali</a>
        <button onclick="window.print()" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet max-w-[297mm] mx-auto bg-white border border-slate-300 shadow-lg p-8 text-[11px]">
        <div class="text-center mb-4">
            <h1 class="text-[18px] font-extrabold tracking-wide uppercase">Buku Agenda</h1>
            <h2 class="text-[13px] font-semibold uppercase tracking-wider">Surat - Surat Masuk</h2>
            <p class="text-[10px] mt-1 font-sans text-slate-600">{{ $namaInstansi }} • {{ $filterLabel }}</p>
        </div>

        <table class="agenda-table w-full border-collapse">
            <thead>
                <tr class="bg-slate-50 text-center font-bold">
                    <th class="w-16">Nomor Urut</th>
                    <th class="w-20">Nomor Kode</th>
                    <th class="w-48">Alamat Pengirim</th>
                    <th class="w-40">Nomor / Tanggal</th>
                    <th>PERIHAL</th>
                    <th class="w-44">Keterangan Disposisi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $sm)
                    @php
                        $root = $sm->disposisis->firstWhere('parent_id', null);
                    @endphp
                    <tr>
                        <td class="text-center font-bold font-mono">{{ $sm->no_urut_format }}</td>
                        <td class="text-center font-mono">{{ $sm->kodeArsip?->kode ?? '' }}</td>
                        <td>
                            {{ $sm->surat_dari }}
                            <div class="text-[9px] text-slate-600 mt-0.5">Terima: {{ $sm->tanggal_diterima->format('d/m/Y') }}</div>
                        </td>
                        <td>
                            <div>{{ $sm->nomor_surat ?: '-' }}</div>
                            <div class="text-[10px]">{{ $sm->tanggal_surat?->format('d/m/Y') ?? '-' }}</div>
                        </td>
                        <td>{{ $sm->perihal }}</td>
                        <td>
                            @if($root && $root->penerimas->isNotEmpty())
                                {{ $root->penerimas->map(fn($p) => $p->bidang?->kode_singkat ?: $p->bidang?->nama_bidang)->filter()->implode(', ') }}
                                <div class="text-[10px] mt-0.5">{{ $root->tanggal_disposisi->format('d/m/Y') }}</div>
                            @else
                                <span class="text-slate-500">{{ $sm->status_label }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-6 italic text-slate-500">Tidak ada data surat masuk pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
