<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LamaranMagang extends Model
{
    use HasFactory;

    protected $table = 'lamaran_magang';

    protected $fillable = [
        'siswa_id',
        'lowongan_id',
        'status',
        'cv_path',
        'portofolio_path',
        'surat_lamaran_path',
        'tanggal_apply',
        'tanggal_interview',
        'tanggal_konfirmasi',
        'catatan'
    ];

    protected $casts = [
        'tanggal_apply' => 'date',
        'tanggal_interview' => 'datetime',
        'tanggal_konfirmasi' => 'datetime',
    ];

    /**
     * ✅ FIXED: Relasi ke SiswaProfile (sesuai migration)
     */
    public function siswa()
    {
        return $this->belongsTo(\App\Models\SiswaProfile::class, 'siswa_id');
    }

    /**
     * Relasi ke Lowongan
     */
    public function lowongan()
    {
        return $this->belongsTo(\App\Models\Lowongan::class, 'lowongan_id');
    }

    /**
     * Relasi ke PenempatanMagang (jika ada)
     */
    public function penempatan()
    {
        return $this->hasOne(\App\Models\PenempatanMagang::class, 'lamaran_id');
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope untuk filter berdasarkan lowongan perusahaan
     */
    public function scopeByPerusahaan($query, $perusahaanId)
    {
        return $query->whereHas('lowongan', function($q) use ($perusahaanId) {
            $q->where('perusahaan_id', $perusahaanId);
        });
    }
}