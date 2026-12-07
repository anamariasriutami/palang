<?php

namespace App\Http\Controllers;

use App\Models\Kh;
use App\Models\Riwayat;
use App\Services\ActivityRecorder;
use App\Services\KhsVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KHSDosenController extends Controller
{
    public function index(Request $request)
    {
        $dosen = Auth::user()->dosens()->firstOrFail();

        $search = $request->get('search');
        $status = $request->get('status', 'pending');
        $status = $status === 'semua' ? null : $status;

        $khs = Kh::with(['mahasiswa.user'])
            ->whereHas('mahasiswa', function ($query) use ($dosen, $search) {
                $query->where('doswal_id', $dosen->id);

                if ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->whereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        })->orWhere('nim', 'like', "%{$search}%");
                    });
                }
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status_verifikasi', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('dosen.khs.index', compact(
            'khs',
            'search',
            'status'
        ));
    }

    public function show(Kh $kh, KhsVerificationService $verification)
    {
        $this->authorize('view', $kh);

        $kh->load([
            'mahasiswa.user',
            'mahasiswa.prodi',
            'mahasiswa.dosen',
        ]);

        // OCR hanya petunjuk untuk dosen, bukan keputusan otomatis.
        $ocrMatch = $verification->ocrMatches(
            $kh->ips !== null ? (float) $kh->ips : null,
            $kh->ips_ocr !== null ? (float) $kh->ips_ocr : null
        );

        return view('dosen.khs.show', compact('kh', 'ocrMatch'));
    }

    public function verify(Kh $kh)
    {
        $this->authorize('verify', $kh);

        if ($kh->status_verifikasi !== 'pending') {
            return redirect()
                ->route('dosen.khs.show', $kh)
                ->with('error', 'KHS ini sudah diproses sebelumnya.');
        }

        $kh->update([
            'status_verifikasi' => 'valid',
            'alasan_penolakan' => null,
        ]);

        $this->recordKhs($kh, Riwayat::KHS_DIVERIFIKASI);

        return redirect()
            ->route('dosen.khs.show', $kh)
            ->with('success', 'KHS berhasil diverifikasi.');
    }

    public function reject(Request $request, Kh $kh)
    {
        $this->authorize('verify', $kh);

        if ($kh->status_verifikasi !== 'pending') {
            return redirect()
                ->route('dosen.khs.show', $kh)
                ->with('error', 'KHS ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $kh->update([
            'status_verifikasi' => 'invalid',
            'alasan_penolakan' => $validated['alasan_penolakan'],
        ]);

        $this->recordKhs($kh, Riwayat::KHS_DITOLAK, $validated['alasan_penolakan']);

        return redirect()
            ->route('dosen.khs.show', $kh)
            ->with('success', 'KHS ditolak. Alasan penolakan telah disimpan.');
    }

    /**
     * KHS semester N adalah syarat KRS semester N + 1, jadi kejadiannya
     * dicatat di periode KRS yang dibukanya.
     */
    private function recordKhs(Kh $kh, string $kejadian, ?string $catatan = null): void
    {
        $next = $kh->semester + 1;

        app(ActivityRecorder::class)->record(
            $kh->mahasiswa_id,
            $kejadian,
            $kh->semester % 2 === 0 ? $kh->tahun_akademik + 1 : $kh->tahun_akademik,
            $next,
            $catatan,
            ['ips' => (float) $kh->ips, 'semester_khs' => $kh->semester]
        );
    }
}
