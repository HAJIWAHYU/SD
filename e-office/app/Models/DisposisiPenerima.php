<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisposisiPenerima extends Model
{
    public const STATUS_LABELS = [
        'menunggu_terima' => 'Menunggu Konfirmasi Terima',
        'diterima' => 'Diterima',
        'diteruskan' => 'Diteruskan',
        'diproses' => 'Sedang Diproses',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'disposisi_id',
        'bidang_id',
        'user_id',
        'status',
        'is_read',
        'read_at',
        'diterima_oleh',
        'diterima_at',
        'catatan_tindak_lanjut',
        'file_bukti',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'diterima_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function disposisi()
    {
        return $this->belongsTo(Disposisi::class);
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function diterimaOleh()
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
