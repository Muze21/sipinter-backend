<?php

namespace App\Http\Controllers;

use App\Models\LamaranMagang;
use App\Models\Lowongan;
use App\Models\PerusahaanProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PerusahaanPelamarController extends Controller
{
    /**
     * Get all pelamar with filters
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            // Debug: Check if we get perusahaan data
            Log::info("Perusahaan ID: " . $perusahaan->id);
            
            // Get lowongan IDs for this perusahaan
            $lowonganIds = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->pluck('id')
                ->toArray();

            // Debug: Check lowongan IDs
            Log::info("Lowongan IDs: " . json_encode($lowonganIds));

            $query = LamaranMagang::with(['siswa.user', 'lowongan'])
                ->whereIn('lowongan_id', $lowonganIds);

            // Apply filters
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->whereHas('siswa.user', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            if ($request->has('lowongan_id') && $request->lowongan_id) {
                $query->where('lowongan_id', $request->lowongan_id);
            }

            $pelamar = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $pelamar
            ]);

        } catch (\Exception $e) {
            Log::error('Error in pelamar index: ' . $e->getMessage());
            Log::error('Error trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single pelamar detail
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            $lowonganIds = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->pluck('id')
                ->toArray();

            $lamaran = LamaranMagang::with(['siswa.user', 'lowongan'])
                ->where('id', $id)
                ->whereIn('lowongan_id', $lowonganIds)
                ->first();

            if (!$lamaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lamaran not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $lamaran
            ]);

        } catch (\Exception $e) {
            Log::error('Error in pelamar show: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update status lamaran
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            $lowonganIds = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->pluck('id')
                ->toArray();

            $lamaran = LamaranMagang::where('id', $id)
                ->whereIn('lowongan_id', $lowonganIds)
                ->first();

            if (!$lamaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lamaran not found'
                ], 404);
            }

            $request->validate([
                'status' => 'required|in:pending,diproses,interview,diterima,ditolak',
                'catatan_perusahaan' => 'nullable|string',
                'tanggal_interview' => 'nullable|date'
            ]);

            $lamaran->status = $request->status;
            $lamaran->catatan_perusahaan = $request->catatan_perusahaan;

            if ($request->status === 'interview' && $request->tanggal_interview) {
                $lamaran->tanggal_interview = $request->tanggal_interview;
            }

            if ($request->status === 'diterima' || $request->status === 'ditolak') {
                $lamaran->tanggal_konfirmasi = now();
            }

            $lamaran->save();

            return response()->json([
                'success' => true,
                'message' => 'Status lamaran updated successfully',
                'data' => $lamaran
            ]);

        } catch (\Exception $e) {
            Log::error('Error in updateStatus: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get pelamar statistics
     */
    public function statistics()
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            $lowonganIds = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->pluck('id')
                ->toArray();

            $total = LamaranMagang::whereIn('lowongan_id', $lowonganIds)->count();
            $pending = LamaranMagang::whereIn('lowongan_id', $lowonganIds)
                ->where('status', 'pending')->count();
            $diproses = LamaranMagang::whereIn('lowongan_id', $lowonganIds)
                ->where('status', 'diproses')->count();
            $interview = LamaranMagang::whereIn('lowongan_id', $lowonganIds)
                ->where('status', 'interview')->count();
            $diterima = LamaranMagang::whereIn('lowongan_id', $lowonganIds)
                ->where('status', 'diterima')->count();
            $ditolak = LamaranMagang::whereIn('lowongan_id', $lowonganIds)
                ->where('status', 'ditolak')->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total' => $total,
                    'pending' => $pending,
                    'diproses' => $diproses,
                    'interview' => $interview,
                    'diterima' => $diterima,
                    'ditolak' => $ditolak
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in statistics: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download file (CV/Portfolio)
     */
    public function downloadFile($id, $type)
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            $lowonganIds = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->pluck('id')
                ->toArray();

            $lamaran = LamaranMagang::where('id', $id)
                ->whereIn('lowongan_id', $lowonganIds)
                ->first();

            if (!$lamaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lamaran not found'
                ], 404);
            }

            $filePath = null;
            $filename = '';

            if ($type === 'cv' && $lamaran->cv_file) {
                $filePath = $lamaran->cv_file;
                $filename = 'CV_' . $lamaran->siswa->user->name . '.pdf';
            } elseif ($type === 'portfolio' && $lamaran->portofolio_file) {
                $filePath = $lamaran->portofolio_file;
                $filename = 'Portfolio_' . $lamaran->siswa->user->name . '.pdf';
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'File not found'
                ], 404);
            }

            if (!Storage::disk('public')->exists($filePath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File not found on server'
                ], 404);
            }

            $file = Storage::disk('public')->get($filePath);
            
            // Get mime type manually
            $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
            $mimeTypes = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
            ];
            
            $mimeType = $mimeTypes[$fileExtension] ?? 'application/octet-stream';

            return response($file, 200)
                ->header('Content-Type', $mimeType)
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');

        } catch (\Exception $e) {
            Log::error('Error in downloadFile: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get lowongan list for filter
     */
    public function lowonganList()
    {
        try {
            $user = Auth::user();
            
            if (!$user || $user->role !== 'perusahaan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $perusahaan = PerusahaanProfile::where('user_id', $user->id)->first();
            
            if (!$perusahaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perusahaan profile not found'
                ], 404);
            }

            $lowongan = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->select('id', 'judul')
                ->orderBy('judul')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $lowongan
            ]);

        } catch (\Exception $e) {
            Log::error('Error in lowonganList: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }
}