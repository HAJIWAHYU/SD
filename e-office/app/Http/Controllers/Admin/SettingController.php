<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $namaInstansi = Setting::getValue('nama_instansi', 'Dinas Kelautan dan Perikanan Provinsi Sumatera Selatan');
        $formatNomor = Setting::getValue('format_nomor_surat_keluar', '{kode_arsip}/{no_urut}/DKP/{tahun}');
        $modeSuratKeluar = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual');
        $lewatAjudan = Setting::getBool('surat_keluar_lewat_ajudan', true);
        $previewNomor = Setting::formatNomorSuratKeluar('800.11.4', 72, now(), $formatNomor);

        return view('settings.index', compact(
            'namaInstansi',
            'formatNomor',
            'modeSuratKeluar',
            'lewatAjudan',
            'previewNomor'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_instansi' => 'required|string|max:255',
            'format_nomor_surat_keluar' => 'required|string|max:255',
            'mode_surat_keluar' => 'required|in:mandiri_ttd_manual,verifikasi_berjenjang',
            'surat_keluar_lewat_ajudan' => 'nullable|boolean',
        ]);

        Setting::setValue(
            'nama_instansi',
            $validated['nama_instansi'],
            'Nama Instansi',
            'Nama instansi yang ditampilkan pada header dan cetakan lembar disposisi.'
        );

        Setting::setValue(
            'format_nomor_surat_keluar',
            trim($validated['format_nomor_surat_keluar']),
            'Format Nomor Surat Keluar',
            'Token tersedia: {kode_arsip}, {no_urut}, {no_urut_3}, {no_urut_4}, {bulan}, {bulan_romawi}, {tahun}.'
        );

        Setting::setValue(
            'mode_surat_keluar',
            $validated['mode_surat_keluar'],
            'Mode Alur Surat Keluar',
            'mandiri_ttd_manual = Bidang langsung ambil nomor otomatis (TTD manual); verifikasi_berjenjang = penomoran Admin Umum & TTD digital berjenjang.'
        );

        Setting::setValue(
            'surat_keluar_lewat_ajudan',
            $request->boolean('surat_keluar_lewat_ajudan'),
            'Surat Keluar Lewat Ajudan',
            'Jika aktif (pada mode verifikasi berjenjang), surat keluar setelah TTD Kabid diverifikasi Ajudan dulu sebelum ke Kepala Dinas.'
        );

        return redirect()->route('settings.index')->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
