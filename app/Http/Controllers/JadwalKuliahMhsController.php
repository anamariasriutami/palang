<?php

namespace App\Http\Controllers;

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
        $period = $this->terms->currentPeriod($mahasiswa);

        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];
        $hariUrutan = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];

        // Satu minggu penuh, tanpa pagination: jadwal dibaca sebagai satu lembar.
        $jadwals = JadwalKuliah::where('mahasiswa_id', $mahasiswa->id)
            ->whereHas('jadwal_matkul', fn ($q) => $q
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester))
            ->with(['jadwal_matkul.matkul.dosen', 'jadwal_matkul.kela'])
            ->get()
            ->sortBy(fn ($j) => sprintf('%d-%s', $hariUrutan[$j->jadwal_matkul->hari] ?? 7, $j->jadwal_matkul->jam_mulai->format('H:i')))
            ->values();

        $totalSKS = $jadwals->sum(fn ($j) => $j->jadwal_matkul->matkul->sks);

        return view('mahasiswa.jadwal_kuliah.index', compact('jadwals', 'semester', 'tahunAkademik', 'totalSKS'));
    }
}
