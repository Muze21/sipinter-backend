<?php
// app/Http/Controllers/PerusahaanPenilaianController.php

namespace App\Http\Controllers;

use App\Models\PenilaianMagang;
use App\Models\PenempatanMagang;
use App\Models\PerusahaanProfile;
use Illuminate\Http\Request;

class PerusahaanPenilaianController extends Controller
{
    /**
     * GET /api/perusahaan/penilaian
     * List penilaian yang sudah dibuat perusahaan
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil perusahaan tidak ditemukan'
                ], 404);
            }

            $query = PenilaianMagang::with([
                'penempatan.siswa.user',
                'penempatan.lowongan'
            ])
            ->where('penilai_type', 'perusahaan')
            ->where('penilai_id', $user->id)
            ->whereHas('penempatan', function($q) use ($perusahaan) {
                $q->where('perusahaan_id', $perusahaan->id);
            });

            // Search
            if ($request->has('search')) {
                $search = $request->search;
                $query->whereHas('penempatan.siswa.user', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            }

            $penilaian = $query->orderBy('created_at', 'desc')
                               ->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $penilaian
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/perusahaan/penilaian/statistics
     * Statistik penilaian
     */
    public function statistics()
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil perusahaan tidak ditemukan'
                ], 404);
            }

            $totalSiswa = PenempatanMagang::where('perusahaan_id', $perusahaan->id)
                                          ->where('status', 'aktif')
                                          ->count();

            $sudahDinilai = PenilaianMagang::where('penilai_type', 'perusahaan')
                                           ->where('penilai_id', $user->id)
                                           ->count();

            $belumDinilai = $totalSiswa - $sudahDinilai;

            $rataRata = PenilaianMagang::where('penilai_type', 'perusahaan')
                                       ->where('penilai_id', $user->id)
                                       ->avg('nilai_akhir');

            $stats = [
                'total_siswa' => $totalSiswa,
                'sudah_dinilai' => $sudahDinilai,
                'belum_dinilai' => $belumDinilai > 0 ? $belumDinilai : 0,
                'rata_rata_nilai' => round($rataRata, 2) ?? 0
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/perusahaan/penilaian/siswa-list
     * List siswa yang bisa dinilai
     */
    public function siswaList()
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil perusahaan tidak ditemukan'
                ], 404);
            }

            $penempatan = PenempatanMagang::with([
                'siswa.user',
                'lowongan',
                'penilaianPerusahaan'
            ])
            ->where('perusahaan_id', $perusahaan->id)
            ->where('status', 'aktif')
            ->get();

            return response()->json([
                'success' => true,
                'data' => $penempatan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/perusahaan/penilaian/{penempatanId}
     * Get penilaian by penempatan
     */
    public function show($penempatanId)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            // Verifikasi penempatan milik perusahaan
            $penempatan = PenempatanMagang::with([
                'siswa.user',
                'lowongan',
                'penilaianPerusahaan'
            ])
            ->where('id', $penempatanId)
            ->where('perusahaan_id', $perusahaan->id)
            ->first();

            if (!$penempatan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $penempatan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/perusahaan/penilaian
     * Create or update penilaian
     */
    public function store(Request $request)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil perusahaan tidak ditemukan'
                ], 404);
            }

            $request->validate([
                'penempatan_id' => 'required|exists:penempatan_magang,id',
                'nilai_disiplin' => 'required|integer|min:0|max:100',
                'nilai_kerjasama' => 'required|integer|min:0|max:100',
                'nilai_inisiatif' => 'required|integer|min:0|max:100',
                'nilai_teknis' => 'required|integer|min:0|max:100',
                'nilai_komunikasi' => 'required|integer|min:0|max:100',
                'komentar' => 'nullable|string|max:1000',
            ]);

            // Verifikasi penempatan milik perusahaan
            $penempatan = PenempatanMagang::where('id', $request->penempatan_id)
                                          ->where('perusahaan_id', $perusahaan->id)
                                          ->first();

            if (!$penempatan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menilai siswa ini'
                ], 403);
            }

            // Cek apakah sudah ada penilaian
            $existing = PenilaianMagang::where('penempatan_id', $request->penempatan_id)
                                       ->where('penilai_type', 'perusahaan')
                                       ->where('penilai_id', $user->id)
                                       ->first();

            if ($existing) {
                // Update
                $existing->update([
                    'nilai_disiplin' => $request->nilai_disiplin,
                    'nilai_kerjasama' => $request->nilai_kerjasama,
                    'nilai_inisiatif' => $request->nilai_inisiatif,
                    'nilai_teknis' => $request->nilai_teknis,
                    'nilai_komunikasi' => $request->nilai_komunikasi,
                    'komentar' => $request->komentar,
                ]);

                $penilaian = $existing;
                $message = 'Penilaian berhasil diupdate';
            } else {
                // Create
                $penilaian = PenilaianMagang::create([
                    'penempatan_id' => $request->penempatan_id,
                    'penilai_type' => 'perusahaan',
                    'penilai_id' => $user->id,
                    'nilai_disiplin' => $request->nilai_disiplin,
                    'nilai_kerjasama' => $request->nilai_kerjasama,
                    'nilai_inisiatif' => $request->nilai_inisiatif,
                    'nilai_teknis' => $request->nilai_teknis,
                    'nilai_komunikasi' => $request->nilai_komunikasi,
                    'komentar' => $request->komentar,
                ]);

                $message = 'Penilaian berhasil disimpan';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $penilaian->load('penempatan.siswa.user')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan penilaian: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE /api/perusahaan/penilaian/{id}
     * Delete penilaian
     */
    public function destroy($id)
    {
        try {
            $user = auth()->user();

            $penilaian = PenilaianMagang::where('id', $id)
                                        ->where('penilai_type', 'perusahaan')
                                        ->where('penilai_id', $user->id)
                                        ->first();

            if (!$penilaian) {
                return response()->json([
                    'success' => false,
                    'message' => 'Penilaian tidak ditemukan'
                ], 404);
            }

            $penilaian->delete();

            return response()->json([
                'success' => true,
                'message' => 'Penilaian berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus penilaian: ' . $e->getMessage()
            ], 500);
        }
    }
}