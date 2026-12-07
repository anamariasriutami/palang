<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_matkuls', function (Blueprint $table) {
            $table->year('tahun_akademik')->after('matkul_id');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_matkuls', function (Blueprint $table) {
            $table->dropColumn('tahun_akademik');
        });
    }
};
