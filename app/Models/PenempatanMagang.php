<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PenempatanMagang extends Model
{
    protected $table = 'penempatan_magang';
    
    protected $fillable = [
        'siswa_id',
        'perusahaan_id',
        'lowongan_id',
        'lamaran_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'catatan_penempatan',
        'surat_penempatan'
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    protected $appends = ['durasi_hari', 'is_aktif']; // ✅ Tambahkan appends

    // Relasi utama
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(SiswaProfile::class, 'siswa_id');
    }

    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(PerusahaanProfile::class, 'perusahaan_id');
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(LamaranMagang::class, 'lamaran_id');
    }

    public function logbook(): HasMany
    {
        return $this->hasMany(LogbookMagang::class, 'penempatan_id');
    }

    // ✅ RELASI PENILAIAN - Versi yang lebih baik
    public function penilaianMagang(): HasMany
    {
        return $this->hasMany(PenilaianMagang::class, 'penempatan_id');
    }

    public function penilaianPerusahaan(): HasOne
    {
        return $this->hasOne(PenilaianMagang::class, 'penempatan_id')
                    ->where('penilai_type', 'perusahaan');
    }

    public function penilaianGuru(): HasOne
    {
        return $this->hasOne(PenilaianMagang::class, 'penempatan_id')
                    ->where('penilai_type', 'guru');
    }

    // ✅ Accessor untuk durasi magang (hari)
    public function getDurasiHariAttribute(): int
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return 0;
        }
        
        return $this->tanggal_mulai->diffInDays($this->tanggal_selesai);
    }

    // ✅ Accessor untuk cek status aktif
    public function getIsAktifAttribute(): bool
    {
        return $this->status === 'aktif';
    }

    // ✅ Scope queries
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeSelesai($query)
    {
        return $query->where('status', 'selesai');
    }

    public function scopeDibatalkan($query)
    {
        return $query->where('status', 'dibatalkan');
    }

    public function scopeByPerusahaan($query, $perusahaanId)
    {
        return $query->where('perusahaan_id', $perusahaanId);
    }

    public function scopeBySiswa($query, $siswaId)
    {
        return $query->where('siswa_id', $siswaId);
    }

    // ✅ Method helper untuk business logic
    public function bisaDinilai(): bool
    {
        return $this->status === 'aktif' || $this->status === 'selesai';
    }

    public function isBerjalan(): bool
    {
        $today = now()->format('Y-m-d');
        return $this->status === 'aktif' && 
               $today >= $this->tanggal_mulai->format('Y-m-d') && 
               $today <= $this->tanggal_selesai->format('Y-m-d');
    }

    public function getProgressPercentage(): float
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return 0;
        }

        $totalDays = $this->durasi_hari;
        $daysPassed = $this->tanggal_mulai->diffInDays(now());
        
        if ($daysPassed <= 0) return 0;
        if ($daysPassed >= $totalDays) return 100;
        
        return round(($daysPassed / $totalDays) * 100, 2);
    }
}