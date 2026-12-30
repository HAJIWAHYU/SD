<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposisi extends Model
{
    public const INSTRUKSI_OPTIONS = [
        'acc_laksanakan' => 'ACC / Laksanakan',
        'proses_puu' => 'Proses sesuai PUU',
        'tanggapan_saran' => 'Tanggapan dan saran',
        'lapor_bicarakan' => 'Lapor dan bicarakan bersama',
        'koordinasi_konfirmasi' => 'Koordinasi / konfirmasi',
        'siapkan_bahan' => 'Siapkan bahan / pointers / sambutan',
        'jadwalkan' => 'Jadwalkan',
        'hadir_wakili' => 'Hadir / wakili / dampingi',
        'pelajari_referensi' => 'Pelajari / sbg bahan referensi / masukan',
        'ump_udk' => 'UMP / UDK',
        'file_simpan' => 'File / Simpan',
    ];

    protected $fillable = [
        'surat_masuk_id',
        'parent_id',
        'pengirim_id',
        'level',
        'instruksi',
        'catatan',
        'tanggal_disposisi',
        'dikembalikan_ke_admin_at',
    ];

    protected function casts(): array
    {
        return [
            'instruksi' => 'array',
            'tanggal_disposisi' => 'date',
            'dikembalikan_ke_admin_at' => 'datetime',
        ];
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function parent()
    {
        return $this->belongsTo(Disposisi::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Disposisi::class, 'parent_id');
    }

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    public function penerimas()
    {
        return $this->hasMany(DisposisiPenerima::class);
    }
}
