<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_verified',     // ← PASTIKAN INI ADA
        'is_active',       // ← Ini juga kalau pake
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_verified' => 'boolean',  // ← PASTIKAN INI ADA
        'is_active' => 'boolean',
    ];

    // Relasi ke profil siswa
    public function siswaProfile()
    {
        return $this->hasOne(SiswaProfile::class);
    }

    // Relasi ke profil perusahaan - VERSI 1 (alias)
    public function perusahaan()
    {
        return $this->hasOne(PerusahaanProfile::class, 'user_id');
    }

    // Relasi ke profil perusahaan - VERSI 2 (lebih eksplisit)
    public function perusahaanProfile()
    {
        return $this->hasOne(PerusahaanProfile::class, 'user_id');
    }

    // Relasi ke profil guru
    public function guruProfile()
    {
        return $this->hasOne(GuruProfile::class);
    }

    // Method helper untuk cek role
    public function isPerusahaan(): bool
    {
        return $this->role === 'perusahaan';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Method untuk mendapatkan profile berdasarkan role
    public function getProfile()
    {
        return match($this->role) {
            'siswa' => $this->siswaProfile,
            'perusahaan' => $this->perusahaanProfile,
            'guru' => $this->guruProfile,
            default => null
        };
    }

    // Scope queries untuk filter by role
    public function scopePerusahaan($query)
    {
        return $query->where('role', 'perusahaan');
    }

    public function scopeSiswa($query)
    {
        return $query->where('role', 'siswa');
    }

    public function scopeGuru($query)
    {
        return $query->where('role', 'guru');
    }

    public function scopeAdmin($query)
    {
        return $query->where('role', 'admin');
    }

    // Scope untuk user aktif
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }
}