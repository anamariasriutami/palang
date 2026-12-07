<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $fks = [
        'prodis' => ['fakultas_id'],
        'dosens' => ['user_id', 'prodi_id'],
        'mahasiswas' => ['user_id', 'doswal_id', 'prodi_id'],
        'matkuls' => ['prodi_id', 'dosen_id'],
        'jadwal_matkuls' => ['kelas_id', 'matkul_id'],
        'jadwal_kuliah' => ['jadwal_matkul_id', 'mahasiswa_id'],
        'krs' => ['mahasiswa_id', 'matkul_id'],
        'khs' => ['mahasiswa_id'],
    ];

    public function up(): void
    {
        foreach ($this->fks as $table => $columns) {
            foreach ($columns as $column) {
                Schema::table($table, function (Blueprint $t) use ($column) {
                    $t->dropForeign([$column]);
                });

                Schema::table($table, function (Blueprint $t) use ($column) {
                    $t->foreign($column)
                        ->references('id')
                        ->on($this->parent($column))
                        ->restrictOnDelete();
                });
            }
        }
    }

    private function parent(string $column): string
    {
        return match ($column) {
            'fakultas_id' => 'fakultas',
            'user_id' => 'users',
            'prodi_id' => 'prodis',
            'doswal_id' => 'dosens',
            'dosen_id' => 'dosens',
            'kelas_id' => 'kelas',
            'matkul_id' => 'matkuls',
            'jadwal_matkul_id' => 'jadwal_matkuls',
            'mahasiswa_id' => 'mahasiswas',
            default => $column,
        };
    }

    public function down(): void
    {
        // Academic foreign keys intentionally remain protected.
    }
};
