<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('khs', 'status_verifikasi')) {
            Schema::table('khs', function (Blueprint $table) {
                $table->enum('status_verifikasi', ['valid', 'pending', 'invalid'])
                    ->default('pending')
                    ->after('ips_ocr');
            });
        }

        Schema::table('krs', function (Blueprint $table) {
            $table->unique(['mahasiswa_id', 'matkul_id'], 'krs_mahasiswa_matkul_unique');
        });

        Schema::table('jadwal_kuliah', function (Blueprint $table) {
            $table->unique(['mahasiswa_id', 'jadwal_matkul_id'], 'jadwal_kuliah_mahasiswa_jadwal_unique');
        });

        Schema::table('khs', function (Blueprint $table) {
            $table->unique(['mahasiswa_id', 'tahun_akademik', 'semester'], 'khs_mahasiswa_period_unique');
        });
    }

    public function down(): void
    {
        // FK mahasiswa_id memakai index unik di bawah ini. Sediakan index biasa
        // lebih dulu agar MySQL mengizinkan index unik dihapus saat rollback.
        Schema::table('krs', function (Blueprint $table) {
            $table->index('mahasiswa_id', 'krs_mahasiswa_id_index');
            $table->dropUnique('krs_mahasiswa_matkul_unique');
        });

        Schema::table('jadwal_kuliah', function (Blueprint $table) {
            $table->index('mahasiswa_id', 'jadwal_kuliah_mahasiswa_id_index');
            $table->dropUnique('jadwal_kuliah_mahasiswa_jadwal_unique');
        });

        Schema::table('khs', function (Blueprint $table) {
            $table->index('mahasiswa_id', 'khs_mahasiswa_id_index');
            $table->dropUnique('khs_mahasiswa_period_unique');
        });

        if (Schema::hasColumn('khs', 'status_verifikasi')) {
            Schema::table('khs', function (Blueprint $table) {
                $table->dropColumn('status_verifikasi');
            });
        }
    }
};
