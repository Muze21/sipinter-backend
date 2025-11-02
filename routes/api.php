<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PerusahaanProfileController;
use App\Http\Controllers\AdminLowonganMagangController;
use App\Http\Controllers\AdminLamaranMagangController;
use App\Http\Controllers\PenempatanMagangController;
use App\Http\Controllers\PenilaianMagangController;
use App\Http\Controllers\SiswaProfileController;
use App\Http\Controllers\PerusahaanLowonganController;
use App\Http\Controllers\PerusahaanPelamarController;
use App\Http\Controllers\PerusahaanSiswaMagangController;
use App\Http\Controllers\PerusahaanPenilaianController;
use App\Http\Controllers\PenempatanController; // ✅ TAMBAHKAN IMPORT INI

// ============================================================================
// ✅ TEST ROUTES - TAMBAHKAN DI ATAS
// ============================================================================
Route::get('/test-simple', function() {
    return response()->json([
        'success' => true,
        'message' => 'Backend is working!',
        'timestamp' => now()
    ]);
});

Route::get('/test-cors', function() {
    return response()->json([
        'success' => true,
        'message' => 'CORS test berhasil!', 
        'timestamp' => now()
    ]);
});

// ============================================================================
// ✅ PUBLIC ROUTES
// ============================================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed'])
    ->name('verification.verify');
Route::post('/email/resend', [AuthController::class, 'resendVerification'])
    ->middleware('auth:sanctum');

// ============================================================================
// ✅ PROTECTED ROUTES
// ============================================================================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // === ADMIN ROUTES ===
    Route::middleware('check.role:admin')
        ->prefix('admin')
        ->group(function () {
            // Dashboard & Users
            Route::get('/stats', [AdminController::class, 'stats']);
            Route::get('/users', [AdminController::class, 'getUsers']);
            Route::get('/users/pending', [AdminController::class, 'pendingUsers']);
            Route::post('/users', [AdminController::class, 'storeUser']);
            Route::put('/users/{id}', [AdminController::class, 'updateUser']);
            Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);
            Route::post('/users/verify/{id}', [AdminController::class, 'verifyUser']);
            
            // Siswa Profile Management
            Route::get('/siswa-profiles', [SiswaProfileController::class, 'index']);
            Route::get('/siswa-profiles/{id}', [SiswaProfileController::class, 'showById']);
            Route::put('/siswa-profiles/{id}', [SiswaProfileController::class, 'update']);
            Route::delete('/siswa-profiles/{id}', [SiswaProfileController::class, 'destroy']);
            Route::post('/siswa-profiles/{id}/verify', [SiswaProfileController::class, 'verify']);
            Route::post('/siswa-profiles/{id}/reject', [SiswaProfileController::class, 'reject']);

            // Perusahaan Profile Management
            Route::get('/perusahaan-profiles', [PerusahaanProfileController::class, 'index']);
            Route::get('/perusahaan-profiles/{id}', [PerusahaanProfileController::class, 'showById']);
            Route::put('/perusahaan-profiles/{id}', [PerusahaanProfileController::class, 'update']);
            Route::delete('/perusahaan-profiles/{id}', [PerusahaanProfileController::class, 'destroy']);
            Route::post('/perusahaan-profiles/{id}/verify', [PerusahaanProfileController::class, 'verify']);
            Route::post('/perusahaan-profiles/{id}/reject', [PerusahaanProfileController::class, 'reject']);
            
            // Lowongan Management
            Route::get('/lowongan', [AdminLowonganMagangController::class, 'index']);
            Route::get('/lowongan/statistics', [AdminLowonganMagangController::class, 'statistics']);
            Route::get('/lowongan/{id}', [AdminLowonganMagangController::class, 'show']);
            Route::put('/lowongan/{id}', [AdminLowonganMagangController::class, 'update']);
            Route::delete('/lowongan/{id}', [AdminLowonganMagangController::class, 'destroy']);
            Route::post('/lowongan/{id}/approve', [AdminLowonganMagangController::class, 'approve']);
            Route::post('/lowongan/{id}/reject', [AdminLowonganMagangController::class, 'reject']);

            // Lamaran Management
            Route::get('/lamaran', [AdminLamaranMagangController::class, 'index']);
            Route::get('/lamaran/statistics', [AdminLamaranMagangController::class, 'statistics']);
            Route::get('/lamaran/{id}', [AdminLamaranMagangController::class, 'show']);
            Route::put('/lamaran/{id}', [AdminLamaranMagangController::class, 'update']);
            Route::delete('/lamaran/{id}', [AdminLamaranMagangController::class, 'destroy']);
            Route::post('/lamaran/{id}/set-interview', [AdminLamaranMagangController::class, 'setInterview']);
            Route::post('/lamaran/{id}/terima', [AdminLamaranMagangController::class, 'terima']);
            Route::post('/lamaran/{id}/tolak', [AdminLamaranMagangController::class, 'tolak']);
        
            // Penempatan Management
            Route::get('/penempatan', [PenempatanMagangController::class, 'index']);
            Route::get('/penempatan/lamaran-diterima', [PenempatanMagangController::class, 'lamaranDiterima']);
            Route::get('/penempatan/guru-pembimbing', [PenempatanMagangController::class, 'getGuruPembimbing']);
            Route::post('/penempatan', [PenempatanMagangController::class, 'store']);
            Route::get('/penempatan/{id}', [PenempatanMagangController::class, 'show']);
            Route::put('/penempatan/{id}', [PenempatanMagangController::class, 'update']);
            Route::delete('/penempatan/{id}', [PenempatanMagangController::class, 'destroy']);

            // Penilaian Management
            Route::get('/penilaian', [PenilaianMagangController::class, 'index']);
            Route::get('/penilaian/penempatan/{id}', [PenilaianMagangController::class, 'getByPenempatan']);
            Route::delete('/penilaian/{id}', [PenilaianMagangController::class, 'destroy']);
        });

    // === SISWA ROUTES ===
    Route::middleware('check.role:siswa')->prefix('siswa')->group(function () {
        Route::get('/dashboard', fn() => response()->json(['message' => 'Dashboard Siswa']));
        
        // Siswa Profile
        Route::get('/profile', [SiswaProfileController::class, 'show']);
        Route::post('/profile', [SiswaProfileController::class, 'store']);
        Route::put('/profile', [SiswaProfileController::class, 'update']);
        
        // Lamaran routes untuk siswa bisa ditambahkan di sini
        // Route::get('/lamaran', [SiswaLamaranController::class, 'index']);
        // Route::post('/lamaran', [SiswaLamaranController::class, 'store']);
    });

    // === GURU ROUTES ===
    Route::middleware('check.role:guru')->prefix('guru')->group(function () {
        Route::get('/dashboard', fn() => response()->json(['message' => 'Dashboard Guru']));
        
        // Routes untuk guru pembimbing bisa ditambahkan di sini
        // Route::get('/penempatan', [GuruPenempatanController::class, 'index']);
        // Route::get('/penilaian', [GuruPenilaianController::class, 'index']);
    });

    // === PERUSAHAAN ROUTES ===
    Route::middleware(['auth:sanctum', 'check.role:perusahaan'])->prefix('perusahaan')->group(function () {
        Route::get('/dashboard', fn() => response()->json(['message' => 'Dashboard Perusahaan']));

        // Profile Management
        Route::get('/profile', [PerusahaanProfileController::class, 'show']);
        Route::put('/profile', [PerusahaanProfileController::class, 'update']);
        
        // Lowongan Management
        Route::get('/lowongan', [PerusahaanLowonganController::class, 'index']);
        Route::post('/lowongan', [PerusahaanLowonganController::class, 'store']);
        Route::get('/lowongan/statistics', [PerusahaanLowonganController::class, 'statistics']);
        Route::get('/lowongan/{id}', [PerusahaanLowonganController::class, 'show']);
        Route::put('/lowongan/{id}', [PerusahaanLowonganController::class, 'update']);
        Route::delete('/lowongan/{id}', [PerusahaanLowonganController::class, 'destroy']);

        // Pelamar Management
        Route::prefix('pelamar')->group(function () {
            Route::get('/', [PerusahaanPelamarController::class, 'index']);
            Route::get('/statistics', [PerusahaanPelamarController::class, 'statistics']);
            Route::get('/lowongan-list', [PerusahaanPelamarController::class, 'lowonganList']);
            Route::get('/{id}', [PerusahaanPelamarController::class, 'show']);
            Route::put('/{id}/status', [PerusahaanPelamarController::class, 'updateStatus']);
            Route::get('/{id}/download/{type}', [PerusahaanPelamarController::class, 'downloadFile']);
        });

        // ✅ SISWA MAGANG ROUTES
        Route::prefix('siswa-magang')->group(function () {
            Route::get('/', [PerusahaanSiswaMagangController::class, 'index']);
            Route::get('/statistics', [PerusahaanSiswaMagangController::class, 'statistics']);
            Route::get('/{id}', [PerusahaanSiswaMagangController::class, 'show']);
            Route::get('/{id}/logbook', [PerusahaanSiswaMagangController::class, 'logbook']);
            Route::put('/{penempatanId}/logbook/{logbookId}/approve', [PerusahaanSiswaMagangController::class, 'approveLogbook']);
        });

        // ✅ PENILAIAN MANAGEMENT ROUTES
        Route::prefix('penilaian')->group(function () {
            Route::get('/', [PerusahaanPenilaianController::class, 'index']);
            Route::get('/statistics', [PerusahaanPenilaianController::class, 'statistics']);
            Route::get('/siswa-list', [PerusahaanPenilaianController::class, 'siswaList']);
            Route::get('/{penempatanId}', [PerusahaanPenilaianController::class, 'show']);
            Route::post('/', [PerusahaanPenilaianController::class, 'store']);
            Route::delete('/{id}', [PerusahaanPenilaianController::class, 'destroy']);
        });

        // ✅ DETAIL PENEMPATAN ROUTE - TAMBAHKAN DI SINI
        Route::get('/penempatan/{id}', [PenempatanController::class, 'show']);
    });
});

// ============================================================================
// ✅ PUBLIC TEST ROUTES
// ============================================================================
Route::get('/test-lowongan', function() {
    try {
        $lowongan = \App\Models\Lowongan::with('perusahaan')->get();
        return response()->json([
            'success' => true,
            'count' => $lowongan->count(),
            'data' => $lowongan
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ], 500);
    }
});

// Health check route
Route::get('/health', function() {
    return response()->json([
        'status' => 'OK',
        'timestamp' => now(),
        'environment' => app()->environment()
    ]);
});

// Additional test route untuk database connection
Route::get('/test-db', function() {
    try {
        \DB::connection()->getPdo();
        return response()->json([
            'success' => true,
            'message' => 'Database connection is working!',
            'database' => \DB::connection()->getDatabaseName()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => 'Database connection failed: ' . $e->getMessage()
        ], 500);
    }
});