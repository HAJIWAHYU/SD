<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bidang extends Model
{
    protected $fillable = [
        'nama_bidang',
        'kode_singkat',
        'is_tujuan_disposisi',
    ];

    protected function casts(): array
    {
        return [
            'is_tujuan_disposisi' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function suratKeluars()
    {
        return $this->hasMany(SuratKeluar::class);
    }

    public function disposisiPenerimas()
    {
        return $this->hasMany(DisposisiPenerima::class);
    }

    public function scopeTujuanDisposisi($query)
    {
        return $query->where('is_tujuan_disposisi', true);
    }
}
