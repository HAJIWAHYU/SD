<?php

namespace Database\Seeders;

use App\Models\Bidang;
use Illuminate\Database\Seeder;

class BidangSeeder extends Seeder
{
    public function run(): void
    {
        // 9 tujuan resmi pada Lembar Disposisi DKP Provinsi Sumatera Selatan
        $bidangs = [
            ['nama_bidang' => 'Sekretaris', 'kode_singkat' => 'SEK', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kabid Perikanan Tangkap', 'kode_singkat' => 'PT', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kabid Perikanan Budidaya', 'kode_singkat' => 'PB', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kabid PUPMHKP', 'kode_singkat' => 'PUPMHKP', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kabid PRL & PSDKP', 'kode_singkat' => 'PRL', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kepala UPTD PPMHP', 'kode_singkat' => 'PPMHP', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kepala UPTD BBPAPL', 'kode_singkat' => 'BBPAPL', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kepala Pelabuhan', 'kode_singkat' => 'PEL', 'is_tujuan_disposisi' => true],
            ['nama_bidang' => 'Kepala Syahbandar', 'kode_singkat' => 'SYH', 'is_tujuan_disposisi' => true],

            // Unit pendukung yang muncul di kolom Asal Surat pada Buku Agenda Keluar
            ['nama_bidang' => 'Umpeg', 'kode_singkat' => 'UMPEG', 'is_tujuan_disposisi' => false],
            ['nama_bidang' => 'Kepegawaian', 'kode_singkat' => 'KEPEG', 'is_tujuan_disposisi' => false],
            ['nama_bidang' => 'Aset', 'kode_singkat' => 'ASET', 'is_tujuan_disposisi' => false],
            ['nama_bidang' => 'Binus', 'kode_singkat' => 'BINUS', 'is_tujuan_disposisi' => false],
        ];

        foreach ($bidangs as $bidang) {
            Bidang::updateOrCreate(
                ['nama_bidang' => $bidang['nama_bidang']],
                [
                    'kode_singkat' => $bidang['kode_singkat'],
                    'is_tujuan_disposisi' => $bidang['is_tujuan_disposisi'],
                ]
            );
        }
    }
}
