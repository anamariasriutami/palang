<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKhsRequest;
use App\Models\Kh;
use App\Models\Riwayat;
use App\Services\AcademicTermResolver;
use App\Services\ActivityRecorder;
use App\Services\KhsVerificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use thiagoalessio\TesseractOCR\TesseractOCR;

class KHSController extends Controller
{
    public function __construct(
        private AcademicTermResolver $terms,
        private KhsVerificationService $verification
    ) {}

    public function index()
    {
        $mahasiswa = Auth::user()->mahasiswa;

        // KHS yang dibutuhkan = KHS semester sebelumnya (syarat KRS semester ini).
        $period = $this->terms->previousPeriod($mahasiswa);
        $tahunAkademik = $period['tahun_akademik'] ?? null;
        $semester = $period['semester'] ?? null;

        $khs = Kh::where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('tahun_akademik')
            ->orderByDesc('semester')
            ->paginate(10);

        $currentKhs = $period
            ? Kh::where('mahasiswa_id', $mahasiswa->id)
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester)
                ->latest('id')
                ->first()
            : null;

        $canUpload = $period !== null
            && (! $currentKhs || $currentKhs->status_verifikasi === 'invalid');

        return view('mahasiswa.khs.index', compact(
            'khs',
            'currentKhs',
            'tahunAkademik',
            'semester',
            'canUpload'
        ));
    }

    public function create()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $period = $this->terms->previousPeriod($mahasiswa);

        if ($period === null) {
            return redirect()
                ->route('mahasiswa.khs.index')
                ->with('warning', 'Mahasiswa semester 1 belum memiliki KHS untuk diunggah.');
        }

        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        $existingKhs = Kh::where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->first();

        if ($existingKhs && $existingKhs->status_verifikasi !== 'invalid') {
            return redirect()
                ->route('mahasiswa.khs.index')
                ->with('warning', 'KHS semester ini sudah tersedia.');
        }

        return view('mahasiswa.khs.create', compact('mahasiswa', 'tahunAkademik', 'semester'));
    }

    public function store(StoreKhsRequest $request)
    {
        $mahasiswa = Auth::user()->mahasiswa;

        $period = $this->terms->previousPeriod($mahasiswa);

        if ($period === null) {
            return redirect()
                ->route('mahasiswa.khs.index')
                ->with('warning', 'Mahasiswa semester 1 belum memiliki KHS untuk diunggah.');
        }

        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        /*
         * Satu mahasiswa hanya boleh memiliki satu KHS per periode.
         * Unggah ulang hanya diizinkan jika KHS sebelumnya ditolak.
         */
        $existingKhs = Kh::where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->first();

        if ($existingKhs && $existingKhs->status_verifikasi !== 'invalid') {
            return redirect()
                ->route('mahasiswa.khs.index')
                ->with('warning', 'KHS untuk semester ini sudah tersedia dan tidak dapat diunggah kembali.');
        }

        $validated = $request->validated();
        $file = $request->file('khs_file');
        $path = $file->store('khs', 'local');
        $ocrIps = null;

        try {
            $ocr = (new TesseractOCR(
                Storage::disk('local')->path($path)
            ))
                ->lang('eng')
                ->run();

            $ocrIps = $this->verification->extractIps($ocr);
        } catch (\Throwable $e) {
            Log::warning('KHS OCR failed', [
                'exception' => $e->getMessage(),
            ]);
        }

        // Keputusan valid/invalid selalu oleh dosen wali; OCR hanya petunjuk.
        $status = $this->verification->initialStatus();

        $data = [
            'mahasiswa_id' => $mahasiswa->id,
            'ips' => $validated['ips'],
            'khs_file' => $path,
            'ips_ocr' => $ocrIps,
            'tahun_akademik' => $tahunAkademik,
            'semester' => $semester,
            'status_verifikasi' => $status,
            'alasan_penolakan' => null,
        ];

        if ($existingKhs) {
            $oldPath = $existingKhs->khs_file;

            $existingKhs->update($data);

            if ($oldPath && $oldPath !== $path) {
                Storage::disk('local')->delete($oldPath);
            }
        } else {
            Kh::create($data);
        }

        app(ActivityRecorder::class)->record(
            $mahasiswa->id,
            Riwayat::KHS_DIUNGGAH,
            // Dicatat pada periode KRS yang dibuka oleh KHS ini.
            $this->terms->currentPeriod($mahasiswa)['tahun_akademik'],
            $this->terms->currentPeriod($mahasiswa)['semester'],
            null,
            ['ips' => (float) $validated['ips'], 'ips_ocr' => $ocrIps]
        );

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with(
                'warning',
                'KHS berhasil diunggah dan sedang menunggu verifikasi dosen.'
            );
    }

    public function file(Kh $kh)
    {
        $this->authorize('view', $kh);

        $disk = Storage::disk('local');

        if (! $kh->khs_file || ! $disk->exists($kh->khs_file)) {
            abort(404);
        }

        return response()->file(
            $disk->path($kh->khs_file)
        );
    }

    public function destroy(Kh $kh)
    {
        $this->authorize('delete', $kh);

        Storage::disk('local')->delete($kh->khs_file);
        $kh->delete();

        return back()->with('success', 'Data KHS berhasil dihapus.');
    }
}
