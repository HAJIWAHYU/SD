<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Agenda Surat-Surat Keluar</title>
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
        <button onclick="window.print()" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold shadow">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet max-w-[297mm] mx-auto bg-white border border-slate-300 shadow-lg p-8 text-[11px]">
        <div class="text-center mb-4">
            <h1 class="text-[18px] font-extrabold tracking-wide uppercase">Buku Agenda</h1>
            <h2 class="text-[13px] font-semibold uppercase tracking-wider">Surat - Surat Keluar</h2>
            <p class="text-[10px] mt-1 font-sans text-slate-600">{{ $namaInstansi }} • {{ $filterLabel }}</p>
        </div>

        <table class="agenda-table w-full border-collapse">
            <thead>
                <tr class="bg-slate-50 text-center font-bold">
                    <th class="w-16">NOMOR URUT</th>
                    <th class="w-24">KODE ARSIP</th>
                    <th class="w-28">TANGGAL KIRIM</th>
                    <th class="w-32">ASAL SURAT</th>
                    <th>PERIHAL</th>
                    <th class="w-48">TUJUAN</th>
                </tr>
                <tr class="bg-slate-50 text-center text-[10px] font-bold">
                    <th>1</th>
                    <th>2</th>
                    <th>3</th>
                    <th>4</th>
                    <th>5</th>
                    <th>6</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $sk)
                    <tr>
                        <td class="text-center font-bold font-mono">{{ $sk->no_urut_format }}</td>
                        <td class="text-center font-mono">{{ $sk->kodeArsip?->kode ?? '' }}</td>
                        <td class="text-center">{{ $sk->tanggal_kirim?->format('d-m-Y') ?? ($sk->tanggal_surat?->format('d-m-Y') ?? '-') }}</td>
                        <td class="text-center">{{ $sk->bidang?->kode_singkat ?: ($sk->bidang?->nama_bidang ?? '-') }}</td>
                        <td>
                            @if($sk->status === 'dibatalkan')
                                <span class="font-bold uppercase">[DIBATALKAN]</span>
                            @endif
                            {{ $sk->perihal }}
                            @if($sk->nomor_surat)
                                <div class="text-[9px] font-mono text-slate-600 mt-0.5">{{ $sk->nomor_surat }}</div>
                            @endif
                            @if($sk->status === 'dibatalkan' && $sk->alasan_tolak)
                                <div class="text-[9px] italic text-slate-600">Alasan: {{ $sk->alasan_tolak }}</div>
                            @endif
                        </td>
                        <td>{{ $sk->tujuan_surat ?: '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-6 italic text-slate-500">Tidak ada data surat keluar pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
