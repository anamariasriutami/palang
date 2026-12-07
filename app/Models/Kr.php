<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kr extends Model
{
    protected $table = 'krs';

    protected $fillable = [
        'mahasiswa_id',
        'matkul_id',
        'tahun_akademik',
        'semester',
        'status',
    ];

    protected $casts = [
        'mahasiswa_id' => 'int',
        'matkul_id' => 'int',
        'tahun_akademik' => 'int',
        'semester' => 'int',
    ];

    /**
     * Nomor pengajuan yang mudah disebut di chat/lisan:
     * KRS-{NIM}-{tahun akademik}{semester}, misalnya KRS-2318001-2026-7.
     */
    public static function nomor(Mahasiswa $mahasiswa, int $tahunAkademik, int $semester): string
    {
        return "KRS-{$mahasiswa->nim}-{$tahunAkademik}-{$semester}";
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function matkul()
    {
        return $this->belongsTo(Matkul::class);
    }
}
