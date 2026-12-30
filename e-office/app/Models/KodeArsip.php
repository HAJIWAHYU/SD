<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeArsip extends Model
{
    protected $fillable = [
        'kode',
        'nama_klasifikasi',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function suratMasuks()
    {
        return $this->hasMany(SuratMasuk::class);
    }

    public function suratKeluars()
    {
        return $this->hasMany(SuratKeluar::class);
    }
}
