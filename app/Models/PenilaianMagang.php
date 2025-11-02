<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianMagang extends Model
{
    use HasFactory;

    protected $table = 'penilaian_magang';
    
    protected $fillable = [
        'penempatan_id',
        'penilai_type', 
        'penilai_id',
        'nilai_disiplin',
        'nilai_kerjasama',
        'nilai_inisiatif',
        'nilai_teknis',
        'nilai_komunikasi',
        'nilai_akhir',
        'komentar'
    ];

    protected $casts = [
        'nilai_disiplin' => 'integer',
        'nilai_kerjasama' => 'integer',
        'nilai_inisiatif' => 'integer',
        'nilai_teknis' => 'integer',
        'nilai_komunikasi' => 'integer',
        'nilai_akhir' => 'decimal:2',
    ];

    protected $appends = ['grade']; // ✅ Tambahkan ini untuk accessor

    // ✅ Auto calculate nilai_akhir sebelum save
    protected static function boot()
    {
        parent::boot();
        
        static::saving(function ($penilaian) {
            $penilaian->nilai_akhir = (
                $penilaian->nilai_disiplin +
                $penilaian->nilai_kerjasama +
                $penilaian->nilai_inisiatif +
                $penilaian->nilai_teknis +
                $penilaian->nilai_komunikasi
            ) / 5;
        });
    }

    // Relasi
    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(PenempatanMagang::class, 'penempatan_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }

    // Accessor untuk grade
    public function getGradeAttribute(): string
    {
        $nilai = $this->nilai_akhir;
        
        if ($nilai >= 90) return 'A';
        if ($nilai >= 80) return 'B';
        if ($nilai >= 70) return 'C';
        if ($nilai >= 60) return 'D';
        return 'E';
    }
}