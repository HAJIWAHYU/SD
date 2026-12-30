<?php

namespace Database\Seeders;

use App\Models\KodeArsip;
use Illuminate\Database\Seeder;

class KodeArsipSeeder extends Seeder
{
    public function run(): void
    {
        // Kode klasifikasi berdasarkan foto Buku Agenda Masuk & Keluar + kode umum tata naskah dinas
        $kodes = [
            ['kode' => '000', 'nama_klasifikasi' => 'Umum', 'deskripsi' => 'Surat-surat urusan umum dan ketatausahaan'],
            ['kode' => '000.2.3.2', 'nama_klasifikasi' => 'Aset / Barang Milik Daerah & Persediaan', 'deskripsi' => 'Permintaan data persediaan dan pengelolaan aset'],
            ['kode' => '005', 'nama_klasifikasi' => 'Undangan', 'deskripsi' => 'Undangan rapat, upacara, dan kegiatan dinas'],
            ['kode' => '100', 'nama_klasifikasi' => 'Pemerintahan', 'deskripsi' => 'Koordinasi pemerintahan dan antar instansi'],
            ['kode' => '400', 'nama_klasifikasi' => 'Kesejahteraan Rakyat', 'deskripsi' => 'Kegiatan sosial dan kesejahteraan masyarakat'],
            ['kode' => '500.5', 'nama_klasifikasi' => 'Kelautan dan Perikanan', 'deskripsi' => 'Urusan teknis bidang kelautan dan perikanan'],
            ['kode' => '500.5.4', 'nama_klasifikasi' => 'Pengolahan & Rekomendasi Kelayakan', 'deskripsi' => 'Rekomendasi kelayakan pengolahan hasil perikanan'],
            ['kode' => '800', 'nama_klasifikasi' => 'Kepegawaian', 'deskripsi' => 'Administrasi kepegawaian umum'],
            ['kode' => '800.1.4.2', 'nama_klasifikasi' => 'Cuti Sakit', 'deskripsi' => 'Permohonan dan surat cuti sakit pegawai'],
            ['kode' => '800.11.4', 'nama_klasifikasi' => 'Cuti Tahunan', 'deskripsi' => 'Formulir dan surat cuti tahunan pegawai'],
            ['kode' => '900', 'nama_klasifikasi' => 'Keuangan', 'deskripsi' => 'Penganggaran, bantuan dana, dan pelaporan keuangan'],
        ];

        foreach ($kodes as $kode) {
            KodeArsip::updateOrCreate(
                ['kode' => $kode['kode']],
                [
                    'nama_klasifikasi' => $kode['nama_klasifikasi'],
                    'deskripsi' => $kode['deskripsi'],
                    'is_active' => true,
                ]
            );
        }
    }
}
