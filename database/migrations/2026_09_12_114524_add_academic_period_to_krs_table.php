<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('krs', 'tahun_akademik')) {
            Schema::table('krs', function (Blueprint $table) {
                $table->year('tahun_akademik')->after('matkul_id');
            });
        }

        if (! Schema::hasColumn('krs', 'semester')) {
            Schema::table('krs', function (Blueprint $table) {
                $table->unsignedTinyInteger('semester')->after('tahun_akademik');
            });
        }

        Schema::table('krs', function (Blueprint $table) {
            $table->unique(
                [
                    'mahasiswa_id',
                    'matkul_id',
                    'tahun_akademik',
                    'semester',
                ],
                'krs_mahasiswa_matkul_period_unique'
            );
        });

        Schema::table('krs', function (Blueprint $table) {
            $table->dropUnique('krs_mahasiswa_matkul_unique');
        });
    }

    public function down(): void
    {
        Schema::table('krs', function (Blueprint $table) {
            // Buat index lama lebih dulu: FK mahasiswa_id membutuhkan index
            // yang diawali mahasiswa_id sebelum index periode boleh dihapus.
            $table->unique(
                ['mahasiswa_id', 'matkul_id'],
                'krs_mahasiswa_matkul_unique'
            );

            $table->dropUnique('krs_mahasiswa_matkul_period_unique');

            $table->dropColumn([
                'tahun_akademik',
                'semester',
            ]);
        });
    }
};
