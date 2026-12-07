<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu kejadian pada riwayat KRS/KHS mahasiswa.
 */
class Riwayat extends Model
{
    public const KRS_DIAJUKAN = 'krs.diajukan';

    public const KRS_DITARIK = 'krs.ditarik';

    public const KRS_DISETUJUI = 'krs.disetujui';

    public const KRS_DITOLAK = 'krs.ditolak';

    public const KHS_DIUNGGAH = 'khs.diunggah';

    public const KHS_DIVERIFIKASI = 'khs.diverifikasi';

    public const KHS_DITOLAK = 'khs.ditolak';

    public const UPDATED_AT = null;

    protected $table = 'riwayat';

    protected $fillable = [
        'mahasiswa_id',
        'user_id',
        'kejadian',
        'tahun_akademik',
        'semester',
        'keterangan',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
        'tahun_akademik' => 'int',
        'semester' => 'int',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Hanya kejadian satu periode akademik. */
    public function scopePeriode($query, int $tahunAkademik, int $semester)
    {
        return $query->where('tahun_akademik', $tahunAkademik)->where('semester', $semester);
    }
}
