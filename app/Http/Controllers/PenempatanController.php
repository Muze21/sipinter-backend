<?php

namespace App\Http\Controllers;

use App\Models\PenempatanMagang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenempatanController extends Controller
{
    public function show($id)
    {
        try {
            $user = Auth::user();
            
            // Validasi perusahaan
            if (!$user->perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data perusahaan tidak ditemukan'
                ], 404);
            }
            
            // Ambil penempatan dengan relasi
            $penempatan = PenempatanMagang::with([
                'siswa.user',
                'lowongan',
                'penilaianPerusahaan'
            ])
            ->where('perusahaan_id', $user->perusahaan->id)
            ->findOrFail($id);

            // Format data siswa dengan null check
            $siswaData = [
                'id' => $penempatan->siswa->id,
                'nisn' => $penempatan->siswa->nisn ?? 'N/A',
                'user' => [
                    'name' => $penempatan->siswa->user->name ?? 'N/A',
                    'email' => $penempatan->siswa->user->email ?? 'N/A',
                ],
                'jurusan' => $penempatan->siswa->jurusan ?? null,
                'angkatan' => $penempatan->siswa->angkatan ?? null,
            ];

            // Format data lowongan dengan null check
            $lowonganData = null;
            if ($penempatan->lowongan) {
                $lowonganData = [
                    'id' => $penempatan->lowongan->id,
                    'judul' => $penempatan->lowongan->judul,
                    'deskripsi' => $penempatan->lowongan->deskripsi ?? '',
                    'lokasi' => $penempatan->lowongan->lokasi ?? '',
                ];
            }

            // Format data utama
            $data = [
                'id' => $penempatan->id,
                'siswa' => $siswaData,
                'lowongan' => $lowonganData,
                'tanggal_mulai' => $penempatan->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $penempatan->tanggal_selesai->format('Y-m-d'),
                'status' => $penempatan->status,
                'created_at' => $penempatan->created_at->format('Y-m-d H:i:s'),
            ];

            // Tambahkan penilaian jika ada
            if ($penempatan->penilaianPerusahaan) {
                $penilaian = $penempatan->penilaianPerusahaan;
                $nilaiAkhir = ($penilaian->nilai_disiplin + $penilaian->nilai_kerjasama + 
                              $penilaian->nilai_inisiatif + $penilaian->nilai_teknis + 
                              $penilaian->nilai_komunikasi) / 5;
                
                // Hitung grade
                if ($nilaiAkhir >= 90) $grade = 'A';
                elseif ($nilaiAkhir >= 80) $grade = 'B';
                elseif ($nilaiAkhir >= 70) $grade = 'C';
                elseif ($nilaiAkhir >= 60) $grade = 'D';
                else $grade = 'E';

                $data['penilaian_perusahaan'] = [
                    'nilai_disiplin' => (int) $penilaian->nilai_disiplin,
                    'nilai_kerjasama' => (int) $penilaian->nilai_kerjasama,
                    'nilai_inisiatif' => (int) $penilaian->nilai_inisiatif,
                    'nilai_teknis' => (int) $penilaian->nilai_teknis,
                    'nilai_komunikasi' => (int) $penilaian->nilai_komunikasi,
                    'komentar' => $penilaian->komentar ?? '',
                    'nilai_akhir' => (float) round($nilaiAkhir, 1),
                    'grade' => $grade,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data penempatan tidak ditemukan'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail penempatan: ' . $e->getMessage()
            ], 500);
        }
    }
}