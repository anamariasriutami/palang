<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalKuliah;
use App\Services\AcademicTermResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JadwalKuliahMhsController extends Controller
{
    public function __construct(private AcademicTermResolver $terms) {}

    public function index(Request $request)
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (! $mahasiswa) {
            return response()->json([
                'success' => false,
                'message' => 'Mahasiswa tidak ditemukan.',
            ], 404);
        }

        $period = $this->terms->currentPeriod($mahasiswa);

        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        $search = $request->query('search');

        $query = JadwalKuliah::where('mahasiswa_id', $mahasiswa->id)
            ->whereHas('jadwal_matkul', function ($q) use (
                $tahunAkademik,
                $semester,
                $search
            ) {
                $q->where('tahun_akademik', $tahunAkademik)
                    ->where('semester', $semester);

                if ($search) {
                    $q->where(function ($q) use ($search) {
                        $q->whereHas(
                            'matkul',
                            fn ($q2) => $q2->where(
                                'name',
                                'like',
                                "%$search%"
                            )
                        )
                            ->orWhereHas(
                                'kela',
                                fn ($q2) => $q2->where(
                                    'name',
                                    'like',
                                    "%$search%"
                                )
                            )
                            ->orWhere(
                                'hari',
                                'like',
                                "%$search%"
                            );
                    });
                }
            })
            ->with(['jadwal_matkul.matkul.dosen', 'jadwal_matkul.kela']);

        $totalSKS = (clone $query)
            ->get()
            ->sum(fn ($j) => $j->jadwal_matkul->matkul->sks);

        $jadwals = $query
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'semester' => $semester,
            'tahun_akademik' => $tahunAkademik,
            'total_sks' => $totalSKS,
            'data' => $jadwals,
        ]);
    }
}
