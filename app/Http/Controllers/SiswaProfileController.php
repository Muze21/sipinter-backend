<?php

namespace App\Http\Controllers;

use App\Models\SiswaProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SiswaProfileController extends Controller
{
    // Get profile siswa yang login
    public function show()
    {
    $user = Auth::user();
        $profile = SiswaProfile::with('user')->where('user_id', $user->id)->first();

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile siswa tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $profile
        ]);
    }

    // Get profile siswa by ID (untuk admin)
    public function showById($id)
    {
        $profile = SiswaProfile::with('user')->find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile siswa tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $profile
        ]);
    }

    // Get all siswa profiles (untuk admin)
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        $status = $request->get('status_verifikasi', '');

        $query = SiswaProfile::with('user');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nisn', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($status) {
            $query->where('status_verifikasi', $status);
        }

        $profiles = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $profiles
        ]);
    }

    // Create or Update profile siswa - SESUAIKAN DENGAN FILLABLE
    public function store(Request $request)
    {
    $user = Auth::user();

        // Cek apakah siswa sudah punya profile
        $profile = SiswaProfile::where('user_id', $user->id)->first();

        $rules = [
            'nisn' => [
                'required',
                'string',
                'max:10',
                Rule::unique('siswa_profiles')->ignore($profile?->id)
            ],
            'nis' => [
                'required',
                'string',
                'max:20',
                Rule::unique('siswa_profiles')->ignore($profile?->id)
            ],
            'jurusan' => 'required|string|max:100',
            'kelas' => 'required|string|max:20',
            'alamat' => 'required|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            // HAPUS FIELD YANG TIDAK ADA DI FILLABLE:
            // 'tanggal_lahir', 'jenis_kelamin', 'telepon', 'tahun_lulus', 'foto_profil', 'cv_file'
        ];

        $request->validate($rules);

        $data = $request->only([
            'nisn',
            'nis',
            'jurusan',
            'kelas',
            'alamat',
        ]);

        // Upload foto (gunakan 'foto' bukan 'foto_profil')
        if ($request->hasFile('foto')) {
            // Hapus foto lama jika ada
            if ($profile && $profile->foto) {
                Storage::disk('public')->delete($profile->foto);
            }

            $foto = $request->file('foto');
            $fotoPath = $foto->store('siswa/foto', 'public');
            $data['foto'] = $fotoPath;
        }

        if ($profile) {
            // Update existing profile
            $profile->update($data);
            $message = 'Profile berhasil diupdate';
        } else {
            // Create new profile
            $data['user_id'] = $user->id;
            $data['status_verifikasi'] = 'pending';
            $profile = SiswaProfile::create($data);
            $message = 'Profile berhasil dibuat';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $profile
        ], $profile->wasRecentlyCreated ? 201 : 200);
    }

    // Update profile (untuk admin) - SESUAIKAN DENGAN FILLABLE
    public function update(Request $request, $id)
    {
        $profile = SiswaProfile::find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan'
            ], 404);
        }

        $rules = [
            'nisn' => [
                'sometimes',
                'required',
                'string',
                'max:10',
                Rule::unique('siswa_profiles')->ignore($id)
            ],
            'nis' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('siswa_profiles')->ignore($id)
            ],
            'jurusan' => 'sometimes|required|string|max:100',
            'kelas' => 'sometimes|required|string|max:20',
            'alamat' => 'sometimes|required|string',
            'status_verifikasi' => 'sometimes|required|in:pending,approved,rejected',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        $request->validate($rules);

        $data = $request->only([
            'nisn',
            'nis',
            'jurusan',
            'kelas',
            'alamat',
            'status_verifikasi',
        ]);

        // Upload foto (gunakan 'foto' bukan 'foto_profil')
        if ($request->hasFile('foto')) {
            if ($profile->foto) {
                Storage::disk('public')->delete($profile->foto);
            }
            $fotoPath = $request->file('foto')->store('siswa/foto', 'public');
            $data['foto'] = $fotoPath;
        }

        $profile->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Profile berhasil diupdate',
            'data' => $profile
        ]);
    }

    // Delete profile (untuk admin)
    public function destroy($id)
    {
        $profile = SiswaProfile::find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan'
            ], 404);
        }

        // Hapus file
        if ($profile->foto) {
            Storage::disk('public')->delete($profile->foto);
        }

        $profile->delete();

        return response()->json([
            'success' => true,
            'message' => 'Profile berhasil dihapus'
        ]);
    }

    // Verify profile siswa (untuk admin)
    public function verify($id)
    {
        $profile = SiswaProfile::find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan'
            ], 404);
        }

        $profile->update(['status_verifikasi' => 'approved']);

        return response()->json([
            'success' => true,
            'message' => 'Profile siswa berhasil diverifikasi',
            'data' => $profile
        ]);
    }

    // Reject profile siswa (untuk admin)
    public function reject($id)
    {
        $profile = SiswaProfile::find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan'
            ], 404);
        }

        $profile->update(['status_verifikasi' => 'rejected']);

        return response()->json([
            'success' => true,
            'message' => 'Profile siswa ditolak',
            'data' => $profile
        ]);
    }
}