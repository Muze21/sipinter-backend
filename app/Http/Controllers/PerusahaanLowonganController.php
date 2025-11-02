<?php

namespace App\Http\Controllers;

use App\Models\Lowongan;
use App\Models\PerusahaanProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PerusahaanLowonganController extends Controller
{
    /**
     * Get all lowongan for perusahaan
     */
    public function index()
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
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $lowongan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create new lowongan
     */
    public function store(Request $request)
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

            $validator = Validator::make($request->all(), [
                'judul' => 'required|string|max:255',
                'deskripsi' => 'required|string',
                'requirement' => 'required|string',
                'lokasi' => 'required|string|max:255',
                'tipe_lowongan' => 'required|in:fulltime,parttime,remote,internship',
                'gaji' => 'nullable|string',
                'kuota' => 'required|integer|min:1',
                'tanggal_mulai' => 'required|date',
                'tanggal_selesai' => 'required|date|after:tanggal_mulai'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $lowongan = Lowongan::create([
                'perusahaan_id' => $perusahaan->id,
                'judul' => $request->judul,
                'deskripsi' => $request->deskripsi,
                'requirement' => $request->requirement,
                'lokasi' => $request->lokasi,
                'tipe_lowongan' => $request->tipe_lowongan,
                'gaji' => $request->gaji,
                'kuota' => $request->kuota,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'status' => 'buka'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lowongan created successfully',
                'data' => $lowongan
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single lowongan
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

            $lowongan = Lowongan::where('id', $id)
                ->where('perusahaan_id', $perusahaan->id)
                ->first();

            if (!$lowongan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lowongan not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $lowongan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update lowongan
     */
    public function update(Request $request, $id)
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

            $lowongan = Lowongan::where('id', $id)
                ->where('perusahaan_id', $perusahaan->id)
                ->first();

            if (!$lowongan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lowongan not found'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'judul' => 'sometimes|string|max:255',
                'deskripsi' => 'sometimes|string',
                'requirement' => 'sometimes|string',
                'lokasi' => 'sometimes|string|max:255',
                'tipe_lowongan' => 'sometimes|in:fulltime,parttime,remote,internship',
                'gaji' => 'nullable|string',
                'kuota' => 'sometimes|integer|min:1',
                'tanggal_mulai' => 'sometimes|date',
                'tanggal_selesai' => 'sometimes|date|after:tanggal_mulai',
                'status' => 'sometimes|in:buka,tutup'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $lowongan->fill($request->all());
            $lowongan->save();

            return response()->json([
                'success' => true,
                'message' => 'Lowongan updated successfully',
                'data' => $lowongan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete lowongan
     */
    public function destroy($id)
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

            $lowongan = Lowongan::where('id', $id)
                ->where('perusahaan_id', $perusahaan->id)
                ->first();

            if (!$lowongan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lowongan not found'
                ], 404);
            }

            $lowongan->delete();

            return response()->json([
                'success' => true,
                'message' => 'Lowongan deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get lowongan statistics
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

            $totalLowongan = Lowongan::where('perusahaan_id', $perusahaan->id)->count();
            $lowonganAktif = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->where('status', 'buka')
                ->count();
            $lowonganNonAktif = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->where('status', 'tutup')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_lowongan' => $totalLowongan,
                    'lowongan_aktif' => $lowonganAktif,
                    'lowongan_non_aktif' => $lowonganNonAktif
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }
}