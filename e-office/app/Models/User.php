<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Administrator',
        'arsiparis_umum' => 'Arsiparis Umum (Sekretariat)',
        'ajudan' => 'Ajudan Pimpinan',
        'pimpinan' => 'Kepala Dinas (Pimpinan)',
        'kabid' => 'Kepala Bidang / UPTD',
        'arsiparis_bidang' => 'Arsiparis Bidang',
        'kasi' => 'Kepala Seksi',
        'staff' => 'Staff Pelaksana',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'bidang_id',
    ];

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function setRoleAttribute($value): void
    {
        $this->attributes['role'] = strtolower($value);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isArsiparisUmum(): bool
    {
        return $this->role === 'arsiparis_umum';
    }

    public function isArsiparisBidang(): bool
    {
        return $this->role === 'arsiparis_bidang';
    }

    public function isAjudan(): bool
    {
        return $this->role === 'ajudan';
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    public function isKabid(): bool
    {
        return $this->role === 'kabid';
    }

    public function isKasi(): bool
    {
        return $this->role === 'kasi';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function suratMasukDibuat()
    {
        return $this->hasMany(SuratMasuk::class, 'created_by');
    }

    public function suratKeluarDibuat()
    {
        return $this->hasMany(SuratKeluar::class, 'created_by');
    }

    public function disposisiDiterima()
    {
        return $this->hasMany(DisposisiPenerima::class, 'user_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
