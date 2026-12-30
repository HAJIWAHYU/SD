<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratKeluar extends Model
{
    use SoftDeletes;

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'menunggu_penomoran' => 'Menunggu Penomoran Umum',
        'menunggu_ttd_kabid' => 'Menunggu TTD Kabid',
        'menunggu_verifikasi_ajudan' => 'Menunggu Verifikasi Ajudan',
        'menunggu_ttd_pimpinan' => 'Menunggu TTD Kepala Dinas',
        'menunggu_upload_final' => 'Dinomori (Menunggu Scan TTD)',
        'ditandatangani' => 'Sudah Ditandatangani',
        'terkirim' => 'Terkirim / Didistribusikan',
        'revisi' => 'Perlu Revisi',
        'dibatalkan' => 'Dibatalkan',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'tahun_agenda',
        'no_urut',
        'kode_arsip_id',
        'nomor_surat',
        'tanggal_surat',
        'tanggal_kirim',
        'bidang_id',
        'pemohon_staff_id',
        'tujuan_tipe',
        'tujuan_surat',
        'tujuan_user_id',
        'perihal',
        'isi',
        'file_draft',
        'file_final',
        'surat_masuk_id',
        'status',
        'alasan_tolak',
        'created_by',
        'dinomori_by',
        'dinomori_at',
        'ttd_kabid_by',
        'ttd_kabid_at',
        'verifikasi_ajudan_by',
        'verifikasi_ajudan_at',
        'ttd_pimpinan_by',
        'ttd_pimpinan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_kirim' => 'date',
            'dinomori_at' => 'datetime',
            'ttd_kabid_at' => 'datetime',
            'verifikasi_ajudan_at' => 'datetime',
            'ttd_pimpinan_at' => 'datetime',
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

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function pemohonStaff()
    {
        return $this->belongsTo(User::class, 'pemohon_staff_id');
    }

    public function tujuanUser()
    {
        return $this->belongsTo(User::class, 'tujuan_user_id');
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dinomoriBy()
    {
        return $this->belongsTo(User::class, 'dinomori_by');
    }

    public function ttdKabidBy()
    {
        return $this->belongsTo(User::class, 'ttd_kabid_by');
    }

    public function verifikasiAjudanBy()
    {
        return $this->belongsTo(User::class, 'verifikasi_ajudan_by');
    }

    public function ttdPimpinanBy()
    {
        return $this->belongsTo(User::class, 'ttd_pimpinan_by');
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

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
