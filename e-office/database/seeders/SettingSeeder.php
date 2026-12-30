<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setValue(
            'nama_instansi',
            'Dinas Kelautan dan Perikanan Provinsi Sumatera Selatan',
            'Nama Instansi',
            'Nama instansi yang ditampilkan pada header dan cetakan lembar disposisi.'
        );

        Setting::setValue(
            'format_nomor_surat_keluar',
            '{kode_arsip}/{no_urut}/DKP/{tahun}',
            'Format Nomor Surat Keluar',
            'Token tersedia: {kode_arsip}, {no_urut}, {no_urut_3}, {no_urut_4}, {bulan}, {bulan_romawi}, {tahun}.'
        );

        Setting::setValue(
            'mode_surat_keluar',
            'mandiri_ttd_manual',
            'Mode Alur Surat Keluar',
            'mandiri_ttd_manual = Bidang langsung ambil nomor otomatis (TTD manual); verifikasi_berjenjang = penomoran Admin Umum & TTD digital berjenjang.'
        );

        Setting::setValue(
            'surat_keluar_lewat_ajudan',
            '1',
            'Surat Keluar Lewat Ajudan',
            'Jika aktif, surat keluar setelah TTD Kabid diverifikasi Ajudan dulu sebelum ke Kepala Dinas.'
        );
    }
}
