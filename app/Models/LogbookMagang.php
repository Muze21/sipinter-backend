<?php
// app/Models/LogbookMagang.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookMagang extends Model
{
    protected $table = 'logbook_magang';
    
    protected $fillable = [
        'penempatan_id',
        'siswa_id',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'aktivitas',
        'catatan_siswa',
        'feedback_pembimbing',
        'status_approval',
        'approved_at'
    ];

    protected $casts = [
        'tanggal' => 'date',
        'approved_at' => 'datetime',
    ];

    public function penempatan(): BelongsTo
    {
        return $this->belongsTo(PenempatanMagang::class, 'penempatan_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(SiswaProfile::class, 'siswa_id');
    }

    // Accessor untuk durasi kerja
    public function getDurasiKerjaAttribute(): string
    {
        $start = \Carbon\Carbon::parse($this->jam_masuk);
        $end = \Carbon\Carbon::parse($this->jam_keluar);
        $diff = $start->diff($end);
        
        return sprintf('%d jam %d menit', $diff->h, $diff->i);
    }

    public function scopePending($query)
    {
        return $query->where('status_approval', 'pending');
    }

    public function scopeByPenempatan($query, $penempatanId)
    {
        return $query->where('penempatan_id', $penempatanId);
    }
}