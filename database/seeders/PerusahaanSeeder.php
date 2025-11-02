<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\PerusahaanProfile;

class PerusahaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Buat user perusahaan
        $user = User::create([
            'name' => 'PT Maju Bersama',
            'email' => 'perusahaan@test.com',
            'password' => Hash::make('password123'),
            'role' => 'perusahaan',
            'is_active' => true,
        ]);

        // 2. Buat perusahaan profile (SUDAH DIVERIFIKASI)
        PerusahaanProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Maju Bersama Sejahtera',
            'bidang_usaha' => 'Teknologi Informasi',
            'alamat' => 'Jl. Sudirman No. 123',
            'kota' => 'Surabaya',
            'provinsi' => 'Jawa Timur',
            'telepon' => '031-1234567',
            'website' => 'https://majubersama.com',
            'deskripsi' => 'Perusahaan teknologi terkemuka di Indonesia',
            'logo' => null,
            'pic_name' => 'Budi Santoso',
            'pic_jabatan' => 'HR Manager',
            'pic_telepon' => '081234567890',
            'pic_email' => 'budi@majubersama.com',
            'status_verifikasi' => 'approved', // PENTING: sudah approved
        ]);

        echo "✅ User perusahaan berhasil dibuat:\n";
        echo "   Email: perusahaan@test.com\n";
        echo "   Password: password123\n";
        echo "   Status: APPROVED (bisa langsung login)\n";
    }
}