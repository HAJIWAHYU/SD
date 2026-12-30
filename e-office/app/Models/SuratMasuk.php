<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratMasuk extends Model
{
    use SoftDeletes;

    public const SIFAT_LABELS = [
        'biasa' => 'Biasa',
        'segera' => 'Segera',
        'sangat_segera' => 'Sangat Segera',
        'rahasia' => 'Rahasia',
    ];

    public const STATUS_LABELS = [
        'menunggu_verifikasi_ajudan' => 'Menunggu Verifikasi Ajudan',
        'ditolak_umum' => 'Ditolak Admin Umum',
        'ditolak_ajudan' => 'Ditolak Ajudan',
        'menunggu_disposisi' => 'Menunggu Disposisi Pimpinan',
        'sudah_didisposisi' => 'Sudah Didisposisi (Di Ajudan)',
        'diteruskan_unit' => 'Diteruskan ke Unit Tujuan',
        'diterima_unit' => 'Diterima Unit Tujuan',
        'diproses' => 'Sedang Diproses',
        'selesai' => 'Selesai',
        'diarsipkan' => 'Diarsipkan',
    ];

    protected $fillable = [
        'tahun_agenda',
        'no_urut',
        'kode_arsip_id',
        'surat_dari',
        'nomor_surat',
        'tanggal_surat',
        'tanggal_diterima',
        'waktu_diterima',
        'sifat',
        'perihal',
        'ringkasan',
        'file_surat',
        'status',
        'alasan_tolak',
        'created_by',
        'ajudan_id',
        'ajudan_verified_at',
        'diteruskan_unit_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
            'ajudan_verified_at' => 'datetime',
            'diteruskan_unit_at' => 'datetime',
        ];
    }

    public static function nextNoUrut(int $tahun): int
    {
        $max = static::withTrashed()->where('tahun_agenda', $tahun)->max('no_urut');

        return ($max ?? 0) + 1;
    }

    public function kodeArsip()
    {
        return $this->belongsTo(KodeArsip::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ajudan()
    {
        return $this->belongsTo(User::class, 'ajudan_id');
    }

    public function disposisis()
    {
        return $this->hasMany(Disposisi::class);
    }

    public function suratKeluarBalasan()
    {
        return $this->hasMany(SuratKeluar::class, 'surat_masuk_id');
    }

    public function logs()
    {
        return $this->morphMany(SuratLog::class, 'loggable')->latest('created_at');
    }

    public function getNoUrutFormatAttribute(): string
    {
        return $this->no_urut !== null
            ? str_pad((string) $this->no_urut, 3, '0', STR_PAD_LEFT)
            : '-';
    }

    public function getSifatLabelAttribute(): string
    {
        return self::SIFAT_LABELS[$this->sifat] ?? ucfirst($this->sifat);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
