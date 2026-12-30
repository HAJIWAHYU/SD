<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\KodeArsip;
use App\Models\Setting;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LaporanController extends Controller
{
    private const ALLOWED_ROLES = ['admin', 'arsiparis_umum', 'ajudan', 'pimpinan'];

    public function index(Request $request)
    {
        $this->authorizeReport();

        $kodeArsips = KodeArsip::orderBy('kode')->get();
        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $tahun = (int) $request->input('tahun', now()->format('Y'));

        $totalMasuk = SuratMasuk::where('tahun_agenda', $tahun)->count();
        $totalMasukSelesai = SuratMasuk::where('tahun_agenda', $tahun)->whereIn('status', ['selesai', 'diarsipkan'])->count();
        $totalKeluar = SuratKeluar::where('tahun_agenda', $tahun)->count();
        $totalKeluarTerkirim = SuratKeluar::where('tahun_agenda', $tahun)->where('status', 'terkirim')->count();

        return view('laporan.index', compact(
            'kodeArsips',
            'bidangs',
            'tahun',
            'totalMasuk',
            'totalMasukSelesai',
            'totalKeluar',
            'totalKeluarTerkirim'
        ));
    }

    public function cetakSuratMasuk(Request $request)
    {
        $this->authorizeReport();

        $rows = $this->querySuratMasuk($request)->get();
        $namaInstansi = Setting::getValue('nama_instansi', 'Dinas Kelautan dan Perikanan Provinsi Sumatera Selatan');
        $filterLabel = $this->buildFilterLabel($request);

        return view('laporan.cetak_masuk', compact('rows', 'namaInstansi', 'filterLabel'));
    }

    public function cetakSuratKeluar(Request $request)
    {
        $this->authorizeReport();

        $rows = $this->querySuratKeluar($request)->get();
        $namaInstansi = Setting::getValue('nama_instansi', 'Dinas Kelautan dan Perikanan Provinsi Sumatera Selatan');
        $filterLabel = $this->buildFilterLabel($request);

        return view('laporan.cetak_keluar', compact('rows', 'namaInstansi', 'filterLabel'));
    }

    public function exportCsvMasuk(Request $request)
    {
        $this->authorizeReport();

        $rows = $this->querySuratMasuk($request)->get();
        $filename = 'buku-agenda-surat-masuk-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Nomor Urut',
                'Tahun Agenda',
                'Nomor Kode',
                'Alamat Pengirim',
                'Nomor Surat',
                'Tanggal Surat',
                'Tanggal Diterima',
                'Waktu Diterima',
                'Sifat',
                'Perihal',
                'Keterangan Disposisi',
                'Status',
            ]);

            foreach ($rows as $row) {
                $root = $row->disposisis->firstWhere('parent_id', null);
                $ket = '';
                if ($root && $root->penerimas->isNotEmpty()) {
                    $tujuan = $root->penerimas->map(fn ($p) => $p->bidang?->kode_singkat ?: $p->bidang?->nama_bidang)->filter()->implode(', ');
                    $ket = $tujuan . ' (' . $root->tanggal_disposisi->format('d/m/Y') . ')';
                }

                fputcsv($handle, [
                    $row->no_urut_format,
                    $row->tahun_agenda,
                    $row->kodeArsip?->kode ?? '-',
                    $row->surat_dari,
                    $row->nomor_surat ?? '-',
                    $row->tanggal_surat?->format('d/m/Y') ?? '-',
                    $row->tanggal_diterima->format('d/m/Y'),
                    $row->waktu_diterima ?? '-',
                    $row->sifat_label,
                    $row->perihal,
                    $ket ?: '-',
                    $row->status_label,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportCsvKeluar(Request $request)
    {
        $this->authorizeReport();

        $rows = $this->querySuratKeluar($request)->get();
        $filename = 'buku-agenda-surat-keluar-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Nomor Urut',
                'Tahun Agenda',
                'Kode Arsip',
                'Nomor Surat',
                'Tanggal Kirim',
                'Asal Surat',
                'Perihal',
                'Tujuan',
                'Status',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->no_urut !== null ? $row->no_urut_format : '-',
                    $row->tahun_agenda ?? '-',
                    $row->kodeArsip?->kode ?? '-',
                    $row->nomor_surat ?? '-',
                    $row->tanggal_kirim?->format('d/m/Y') ?? ($row->tanggal_surat?->format('d/m/Y') ?? '-'),
                    $row->bidang?->kode_singkat ?: ($row->bidang?->nama_bidang ?? '-'),
                    $row->perihal,
                    $row->tujuan_surat ?? '-',
                    $row->status_label,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function querySuratMasuk(Request $request)
    {
        return SuratMasuk::with(['kodeArsip', 'disposisis.penerimas.bidang'])
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun_agenda', $request->input('tahun')))
            ->when($request->filled('kode_arsip_id'), fn ($q) => $q->where('kode_arsip_id', $request->input('kode_arsip_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('tanggal_diterima', '>=', $request->input('tanggal_dari')))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('tanggal_diterima', '<=', $request->input('tanggal_sampai')))
            ->orderBy('tahun_agenda')
            ->orderBy('no_urut');
    }

    private function querySuratKeluar(Request $request)
    {
        return SuratKeluar::with(['kodeArsip', 'bidang'])
            ->whereNotNull('no_urut')
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun_agenda', $request->input('tahun')))
            ->when($request->filled('kode_arsip_id'), fn ($q) => $q->where('kode_arsip_id', $request->input('kode_arsip_id')))
            ->when($request->filled('bidang_id'), fn ($q) => $q->where('bidang_id', $request->input('bidang_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('tanggal_surat', '>=', $request->input('tanggal_dari')))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('tanggal_surat', '<=', $request->input('tanggal_sampai')))
            ->orderBy('tahun_agenda')
            ->orderBy('no_urut');
    }

    private function buildFilterLabel(Request $request): string
    {
        $parts = [];
        if ($request->filled('tahun')) {
            $parts[] = 'Tahun ' . $request->input('tahun');
        }
        if ($request->filled('tanggal_dari') || $request->filled('tanggal_sampai')) {
            $parts[] = 'Periode ' . ($request->input('tanggal_dari') ?: 'awal') . ' s/d ' . ($request->input('tanggal_sampai') ?: 'sekarang');
        }

        return $parts ? implode(' • ', $parts) : 'Semua Data';
    }

    private function authorizeReport(): void
    {
        if (!in_array(Auth::user()->role, self::ALLOWED_ROLES, true)) {
            abort(403, 'Anda tidak memiliki hak mengakses laporan buku agenda.');
        }
    }
}
