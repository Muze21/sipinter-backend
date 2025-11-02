<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SiswaProfile extends Model
{
    use HasFactory;

    protected $table = 'siswa_profiles';

    protected $fillable = [
        'user_id',
        'nisn',
        'nis',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'telepon',
        'jurusan',
        'kelas',
        'tahun_lulus',
        'foto_profil',
        'cv_file',
        'status_verifikasi',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tahun_lulus' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    // Relasi ke User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Lamaran Magang
    public function lamaranMagang(): HasMany
    {
        return $this->hasMany(LamaranMagang::class, 'siswa_id');
    }

    // Relasi ke Penempatan Magang
    public function penempatanMagang(): HasMany
    {
        return $this->hasMany(PenempatanMagang::class, 'siswa_id');
    }

    // Relasi ke Penempatan Aktif (status = aktif)
    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(PenempatanMagang::class, 'siswa_id')
                    ->where('status', 'aktif')
                    ->latest();
    }

    // Relasi ke Logbook Magang
    public function logbook(): HasMany
    {
        return $this->hasMany(LogbookMagang::class, 'siswa_id');
    }
}
