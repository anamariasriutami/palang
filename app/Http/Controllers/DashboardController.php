<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\JadwalMatkul;
use App\Models\Kh;
use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Models\Matkul;
use App\Models\Riwayat;
use App\Services\AcademicTermResolver;
use App\Services\KrsEligibilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Beranda per peran. Semua angka diambil dari database
 * (versi lama menampilkan angka statis).
 */
class DashboardController extends Controller
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KrsEligibilityService $eligibility
    ) {}

    public function index()
    {
        $user = Auth::user();

        return match (true) {
            $user->isAdmin() => $this->admin(),
            $user->isDosen() => $this->dosen(),
            default => $this->mahasiswa(),
        };
    }

    private function admin()
    {
        $tahun = $this->terms->currentAcademicYear();
        $ganjil = $this->terms->isOddTerm();

        $counts = [
            'mahasiswa' => Mahasiswa::count(),
            'dosen' => Dosen::count(),
            'matkul' => Matkul::count(),
            'krs_pending' => Kr::where('status', 'pending')->distinct('mahasiswa_id')->count('mahasiswa_id'),
            'khs_pending' => Kh::where('status_verifikasi', 'pending')->count(),
        ];

        // Keterisian kelas pada tahun akademik & paruh semester berjalan.
        $jadwal = JadwalMatkul::with(['matkul', 'kela'])
            ->withCount('jadwal_kuliahs')
            ->where('tahun_akademik', $tahun)
            ->whereRaw('MOD(semester, 2) = ?', [$ganjil ? 1 : 0])
            ->get()
            ->sortByDesc(fn ($j) => $j->kela?->kapasitas ? $j->jadwal_kuliahs_count / $j->kela->kapasitas : 0)
            ->take(8)
            ->values();

        $tanpaJadwal = Matkul::whereDoesntHave('jadwal_matkuls', fn ($q) => $q->where('tahun_akademik', $tahun))
            ->orderBy('kode_mk')
            ->get(['id', 'kode_mk', 'name']);

        return view('dashboard.admin', compact('counts', 'jadwal', 'tanpaJadwal', 'tahun', 'ganjil'));
    }

    private function dosen()
    {
        $dosen = Auth::user()->dosens()->firstOrFail();

        $advisees = Mahasiswa::with('user')->where('doswal_id', $dosen->id)->orderBy('nim')->get();

        $krsPending = Kr::with('mahasiswa.user')
            ->whereIn('mahasiswa_id', $advisees->pluck('id'))
            ->where('status', 'pending')
            ->select('mahasiswa_id', DB::raw('COUNT(*) as jumlah'), DB::raw('MIN(created_at) as sejak'))
            ->groupBy('mahasiswa_id')
            ->orderBy('sejak')
            ->get();

        $khsPending = Kh::with('mahasiswa.user')
            ->whereIn('mahasiswa_id', $advisees->pluck('id'))
            ->where('status_verifikasi', 'pending')
            ->oldest()
            ->get();

        return view('dashboard.dosen', compact('dosen', 'advisees', 'krsPending', 'khsPending'));
    }

    private function mahasiswa()
    {
        $mahasiswa = Auth::user()->mahasiswa->load(['prodi', 'dosen']);
        $period = $this->terms->currentPeriod($mahasiswa);
        $check = $this->eligibility->check($mahasiswa);

        $krs = Kr::with('matkul')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $period['tahun_akademik'])
            ->where('semester', $period['semester'])
            ->get();

        $jadwal = JadwalKuliah::with(['jadwal_matkul.matkul', 'jadwal_matkul.kela'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereHas('jadwal_matkul', fn ($q) => $q
                ->where('tahun_akademik', $period['tahun_akademik'])
                ->where('semester', $period['semester']))
            ->get()
            ->sortBy(fn ($j) => array_search($j->jadwal_matkul->hari, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']).$j->jadwal_matkul->jam_mulai)
            ->values();

        $steps = $this->semesterSteps($check, $krs, $jadwal->isNotEmpty());

        $meter = $krs->whereIn('status', ['aktif', 'pending'])->map(fn ($k) => [
            'id' => $k->matkul_id,
            'name' => $k->matkul->name,
            'sks' => $k->matkul->sks,
            'draft' => $k->status === 'pending',
        ])->values()->all();

        $riwayat = Riwayat::with('user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.mahasiswa', compact('mahasiswa', 'period', 'check', 'steps', 'meter', 'jadwal', 'krs', 'riwayat'));
    }

    /**
     * Siklus satu semester sebagai urutan langkah.
     * state: done | current | todo | blocked
     */
    private function semesterSteps(array $check, $krs, bool $hasSchedule): array
    {
        $khsDone = $check['allowed'];
        $khsState = $khsDone ? 'done' : ($check['khs']?->status_verifikasi === 'invalid' ? 'blocked' : 'current');

        $submitted = $krs->whereIn('status', ['pending', 'aktif'])->isNotEmpty();
        $approved = $krs->where('status', 'aktif')->isNotEmpty();
        $pending = $krs->where('status', 'pending')->count();

        return [
            [
                'title' => $check['first_semester'] ? 'KHS tidak diperlukan' : 'KHS semester lalu terverifikasi',
                'text' => $khsDone
                    ? ($check['first_semester'] ? 'Semester pertama memakai batas '.$check['max_sks'].' SKS.' : 'Batas SKS Anda '.$check['max_sks'].'.')
                    : $check['reason'],
                'state' => $khsState,
                'route' => $khsDone ? null : 'mahasiswa.khs.index',
            ],
            [
                'title' => 'KRS dikirim ke dosen wali',
                'text' => $submitted ? 'Rencana studi sudah dikirim.' : 'Pilih mata kuliah lalu finalisasi.',
                'state' => $submitted ? 'done' : ($khsDone ? 'current' : 'todo'),
                'route' => $submitted ? null : 'mahasiswa.krs.index',
            ],
            [
                'title' => 'KRS divalidasi',
                'text' => $approved
                    ? ($pending ? "{$pending} mata kuliah masih menunggu kelas." : 'Semua mata kuliah disetujui.')
                    : 'Menunggu dosen wali.',
                'state' => $approved && ! $pending ? 'done' : ($submitted ? 'current' : 'todo'),
                'route' => null,
            ],
            [
                'title' => 'Jadwal kuliah terbit',
                'text' => $hasSchedule ? 'Kelas sudah ditetapkan.' : 'Muncul setelah KRS divalidasi.',
                'state' => $hasSchedule ? 'done' : 'todo',
                'route' => $hasSchedule ? 'mahasiswa.jadwal_kuliah.index' : null,
            ],
        ];
    }
}
