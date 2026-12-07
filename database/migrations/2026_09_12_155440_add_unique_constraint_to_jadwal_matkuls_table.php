<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_matkuls', function (Blueprint $table) {
            $table->unique(
                [
                    'kelas_id',
                    'matkul_id',
                    'tahun_akademik',
                    'semester',
                    'hari',
                    'jam_mulai',
                    'jam_selesai',
                ],
                'jadwal_matkuls_unique_schedule'
            );
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_matkuls', function (Blueprint $table) {
            // FK kelas_id memakai index unik ini; sediakan index biasa dulu
            // agar MySQL mengizinkan index unik dihapus.
            $table->index('kelas_id', 'jadwal_matkuls_kelas_id_index');
            $table->dropUnique('jadwal_matkuls_unique_schedule');
        });
    }
};
