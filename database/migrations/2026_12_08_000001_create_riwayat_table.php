<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat kejadian KRS/KHS per mahasiswa (audit trail).
 * Ditampilkan sebagai timeline di halaman mahasiswa dan dosen wali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kejadian', 40);
            $table->year('tahun_akademik')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->string('keterangan', 1000)->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['mahasiswa_id', 'tahun_akademik', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat');
    }
};
