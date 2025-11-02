<?php
// app/Http/Controllers/PerusahaanSiswaMagangController.php

namespace App\Http\Controllers;

use App\Models\PenempatanMagang;
use App\Models\LogbookMagang;
use App\Models\PerusahaanProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerusahaanSiswaMagangController extends Controller
{
    /**
     * GET /api/perusahaan/siswa-magang
     * List semua siswa yang magang di perusahaan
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

            $query = PenempatanMagang::with([
                'siswa.user',
                'lowongan' => function($q) {
                    $q->select('id', 'judul', 'tipe_lowongan');
                },
                'logbook' => function($q) {
                    $q->select('penempatan_id', DB::raw('COUNT(*) as total_logbook'))
                      ->groupBy('penempatan_id');
                }
            ])
            ->where('perusahaan_id', $perusahaan->id);

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter by lowongan
            if ($request->has('lowongan_id')) {
                $query->where('lowongan_id', $request->lowongan_id);
            }

            // Search by nama siswa
            if ($request->has('search')) {
                $search = $request->search;
                $query->whereHas('siswa.user', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            }

            $siswaMagang = $query->orderBy('created_at', 'desc')
                                 ->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $siswaMagang
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data siswa magang: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/perusahaan/siswa-magang/statistics
     * Statistik siswa magang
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

            $stats = [
                'total_siswa' => PenempatanMagang::where('perusahaan_id', $perusahaan->id)->count(),
                'siswa_aktif' => PenempatanMagang::where('perusahaan_id', $perusahaan->id)
                                                  ->where('status', 'aktif')
                                                  ->count(),
                'siswa_selesai' => PenempatanMagang::where('perusahaan_id', $perusahaan->id)
                                                    ->where('status', 'selesai')
                                                    ->count(),
                'logbook_pending' => LogbookMagang::whereHas('penempatan', function($q) use ($perusahaan) {
                                                        $q->where('perusahaan_id', $perusahaan->id);
                                                    })
                                                    ->where('status_approval', 'pending')
                                                    ->count()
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
     * GET /api/perusahaan/siswa-magang/{id}
     * Detail siswa magang
     */
    public function show($id)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            $penempatan = PenempatanMagang::with([
                'siswa.user',
                'lowongan',
                'lamaran',
                'logbook' => function($q) {
                    $q->orderBy('tanggal', 'desc')->limit(10);
                }
            ])
            ->where('id', $id)
            ->where('perusahaan_id', $perusahaan->id)
            ->first();

            if (!$penempatan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            // Hitung statistik logbook
            $logbookStats = [
                'total_logbook' => $penempatan->logbook()->count(),
                'logbook_approved' => $penempatan->logbook()->where('status_approval', 'approved')->count(),
                'logbook_pending' => $penempatan->logbook()->where('status_approval', 'pending')->count(),
                'total_jam_kerja' => $this->hitungTotalJamKerja($penempatan->id)
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'penempatan' => $penempatan,
                    'logbook_stats' => $logbookStats
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/perusahaan/siswa-magang/{id}/logbook
     * List logbook siswa tertentu
     */
    public function logbook($id, Request $request)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            // Verifikasi penempatan milik perusahaan
            $penempatan = PenempatanMagang::where('id', $id)
                                          ->where('perusahaan_id', $perusahaan->id)
                                          ->first();

            if (!$penempatan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            $query = LogbookMagang::where('penempatan_id', $id)
                                  ->with('siswa.user');

            // Filter by status approval
            if ($request->has('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            // Filter by tanggal
            if ($request->has('tanggal_mulai') && $request->has('tanggal_selesai')) {
                $query->whereBetween('tanggal', [$request->tanggal_mulai, $request->tanggal_selesai]);
            }

            $logbook = $query->orderBy('tanggal', 'desc')
                             ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $logbook
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat logbook: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * PUT /api/perusahaan/siswa-magang/{penempatanId}/logbook/{logbookId}/approve
     * Approve logbook siswa
     */
    public function approveLogbook($penempatanId, $logbookId, Request $request)
    {
        try {
            $user = auth()->user();
            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();

            // Verifikasi penempatan
            $penempatan = PenempatanMagang::where('id', $penempatanId)
                                          ->where('perusahaan_id', $perusahaan->id)
                                          ->first();

            if (!$penempatan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            $logbook = LogbookMagang::where('id', $logbookId)
                                    ->where('penempatan_id', $penempatanId)
                                    ->first();

            if (!$logbook) {
                return response()->json([
                    'success' => false,
                    'message' => 'Logbook tidak ditemukan'
                ], 404);
            }

            $request->validate([
                'status_approval' => 'required|in:approved,rejected',
                'feedback_pembimbing' => 'nullable|string'
            ]);

            $logbook->update([
                'status_approval' => $request->status_approval,
                'feedback_pembimbing' => $request->feedback_pembimbing,
                'approved_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Logbook berhasil diupdate',
                'data' => $logbook
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update logbook: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper: Hitung total jam kerja
     */
    private function hitungTotalJamKerja($penempatanId)
    {
        $logbooks = LogbookMagang::where('penempatan_id', $penempatanId)
                                 ->where('status_approval', 'approved')
                                 ->get();

        $totalMenit = 0;
        foreach ($logbooks as $logbook) {
            $start = \Carbon\Carbon::parse($logbook->jam_masuk);
            $end = \Carbon\Carbon::parse($logbook->jam_kelout);
            $totalMenit += $start->diffInMinutes($end);
        }

        $jam = floor($totalMenit / 60);
        $menit = $totalMenit % 60;

        return "{$jam} jam {$menit} menit";
    }
}