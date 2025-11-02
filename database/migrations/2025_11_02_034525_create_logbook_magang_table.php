<?php
// database/migrations/2025_11_02_create_logbook_magang_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_magang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')->constrained('penempatan_magang')->onDelete('cascade');
            $table->foreignId('siswa_id')->constrained('siswa_profiles')->onDelete('cascade');
            
            $table->date('tanggal');
            $table->time('jam_masuk');
            $table->time('jam_keluar');
            $table->text('aktivitas'); // kegiatan yang dilakukan
            $table->text('catatan_siswa')->nullable();
            $table->text('feedback_pembimbing')->nullable();
            
            $table->enum('status_approval', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
            
            $table->index(['penempatan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_magang');
    }
};