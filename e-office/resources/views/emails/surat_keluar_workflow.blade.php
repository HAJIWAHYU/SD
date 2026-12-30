<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; padding: 24px; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <p style="font-size: 11px; font-weight: bold; color: #4f46e5; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 8px;">
            E-Office DKP Provinsi Sumatera Selatan
        </p>
        <h2 style="font-size: 18px; margin: 0 0 12px;">{{ $judul }}</h2>
        <p style="font-size: 14px; line-height: 1.6; margin: 0 0 16px;">{{ $pesan }}</p>

        <table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 20px;">
            <tr>
                <td style="padding: 8px 0; color: #64748b; width: 140px;">Nomor Surat</td>
                <td style="padding: 8px 0; font-weight: bold;">{{ $suratKeluar->nomor_surat ?: 'Belum Dinomori' }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #64748b;">Asal Bidang</td>
                <td style="padding: 8px 0;">{{ $suratKeluar->bidang->nama_bidang ?? '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #64748b;">Perihal</td>
                <td style="padding: 8px 0; font-weight: bold;">{{ $suratKeluar->perihal }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #64748b;">Status</td>
                <td style="padding: 8px 0;">{{ $suratKeluar->status_label }}</td>
            </tr>
        </table>

        <a href="{{ route('surat-keluar.show', $suratKeluar) }}"
           style="display: inline-block; background-color: #4f46e5; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 13px; font-weight: bold;">
            Lihat Detail Surat Keluar
        </a>
    </div>
</body>
</html>
