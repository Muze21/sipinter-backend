<?php
// database/migrations/2025_11_02_create_penempatan_magang_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatan_magang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa_profiles')->onDelete('cascade');
            $table->foreignId('perusahaan_id')->constrained('perusahaan_profiles')->onDelete('cascade');
            $table->foreignId('lowongan_id')->constrained('lowongan')->onDelete('cascade');
            $table->foreignId('lamaran_id')->nullable()->constrained('lamaran_magang')->onDelete('set null');
            
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            
            $table->text('catatan_penempatan')->nullable();
            $table->string('surat_penempatan')->nullable(); // file surat penempatan
            
            $table->timestamps();
            
            // Index untuk performa
            $table->index(['perusahaan_id', 'status']);
            $table->index(['siswa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_magang');
    }
};