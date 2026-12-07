<?php

namespace App\Http\Controllers;

use App\Actions\AddTempKrs;
use App\Actions\FinalizeKrs;
use App\Http\Requests\AddTempKrsRequest;
use App\Models\Kr;
use App\Models\Matkul;
use App\Models\Riwayat;
use App\Services\AcademicTermResolver;
use App\Services\ActivityRecorder;
use App\Services\KrsEligibilityService;
use App\Services\KrsReview;
use Illuminate\Support\Facades\Auth;

/**
 * KRS dari sisi mahasiswa.
 * Business rule ada di App\Actions dan App\Services; controller hanya
 * mengatur request/response.
 */
class KRSController extends Controller
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KrsEligibilityService $eligibility
    ) {}

    public function index()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $period = $this->terms->currentPeriod($mahasiswa);
        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        $check = $this->eligibility->check($mahasiswa);
        $khsValid = $check['allowed'];
        $isFirstSemester = $check['first_semester'];
        $eligibilityReason = $check['reason'];
        $currentKhs = $check['khs'];
        $hasCurrentKhs = $currentKhs !== null;
        $ips = $khsValid && $currentKhs ? $currentKhs->ips : null;
        $maxSKS = $check['max_sks'];

        $krs = Kr::with(['matkul.dosen'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderByDesc('created_at')
            ->get();

        $tempIds = array_map('intval', session('temp_krs', []));
        $tempKRS = Matkul::with('dosen')->whereIn('id', $tempIds)->get();

        // Mata kuliah yang ditolak boleh dipilih lagi (diajukan ulang).
        $used = array_merge(
            $krs->whereIn('status', ['aktif', 'pending'])->pluck('matkul_id')->all(),
            $tempIds
        );

        $availableMatkul = Matkul::with('dosen')
            ->where('prodi_id', $mahasiswa->prodi_id)
            ->whereNotIn('id', $used)
            ->orderBy('semester')
            ->orderBy('name')
            ->get();

        $totalSKS = $krs->whereIn('status', ['aktif', 'pending'])
            ->sum(fn ($item) => $item->matkul->sks)
            + $tempKRS->sum('sks');

        // KRS dianggap sudah difinalisasi jika masih ada yang pending/aktif.
        // Jika semua ditolak, mahasiswa boleh mengajukan ulang.
        $hasFinalized = $krs->whereIn('status', ['aktif', 'pending'])->isNotEmpty();

        // Pemeriksaan otomatis atas draf (atau atas yang sedang menunggu dosen wali).
        $toPlace = $tempKRS->isNotEmpty()
            ? $tempKRS
            : $krs->where('status', 'pending')->pluck('matkul')->filter()->values();
        $review = app(KrsReview::class)->run($mahasiswa, $toPlace, (int) $totalSKS);

        $riwayat = Riwayat::with('user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->periode($tahunAkademik, $semester)
            ->latest('id')
            ->get();

        $nomor = Kr::nomor($mahasiswa, $tahunAkademik, $semester);

        return view('mahasiswa.krs.index', compact(
            'krs',
            'tempKRS',
            'availableMatkul',
            'totalSKS',
            'tahunAkademik',
            'semester',
            'khsValid',
            'isFirstSemester',
            'eligibilityReason',
            'hasCurrentKhs',
            'currentKhs',
            'ips',
            'maxSKS',
            'hasFinalized',
            'review',
            'riwayat',
            'nomor'
        ));
    }

    public function addTemp(
        AddTempKrsRequest $request,
        AddTempKrs $action
    ) {
        $mahasiswa = Auth::user()->mahasiswa;
        $matkulId = (int) $request->validated()['matkul_id'];

        try {
            $action->execute($mahasiswa, $matkulId);

            return redirect()
                ->route('mahasiswa.krs.index')
                ->with(
                    'success',
                    'Ditambahkan ke rencana. Kirim ke dosen wali jika sudah lengkap.'
                );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeTemp(int $matkulId)
    {
        $ids = array_values(array_diff(
            array_map('intval', session('temp_krs', [])),
            [$matkulId]
        ));

        session(['temp_krs' => $ids]);

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with('success', 'Dikeluarkan dari rencana.');
    }

    public function finalize(FinalizeKrs $action)
    {
        try {
            $action->execute(Auth::user()->mahasiswa, session('temp_krs', []));
            session()->forget('temp_krs');

            return redirect()
                ->route('mahasiswa.krs.index')
                ->with('success', 'KRS dikirim ke dosen wali.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Kr $krs)
    {
        $this->authorize('delete', $krs);

        $matkul = $krs->matkul?->name;
        $krs->delete();

        app(ActivityRecorder::class)->record(
            $krs->mahasiswa_id,
            Riwayat::KRS_DITARIK,
            $krs->tahun_akademik,
            $krs->semester,
            null,
            ['matkul' => [$matkul]]
        );

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with('success', 'Mata kuliah ditarik dari KRS.');
    }
}
