<?php

namespace App\Http\Controllers;

use App\Actions\ApproveKrs;
use App\Actions\RejectKrs;
use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Models\Riwayat;
use App\Services\AcademicTermResolver;
use App\Services\KrsReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Validasi KRS oleh dosen wali.
 * Dosen hanya dapat melihat & memproses KRS mahasiswa bimbingannya sendiri.
 */
class KRSDosenController extends Controller
{
    public function index(Request $request)
    {
        $dosen = Auth::user()->dosens()->firstOrFail();
        $search = $request->get('search');
        $filter = $request->get('filter', 'menunggu');

        // Satu baris per mahasiswa (bukan per mata kuliah), agar KRS seorang
        // mahasiswa tidak terpotong di dua halaman pagination.
        $mahasiswas = Mahasiswa::with('user')
            ->where('doswal_id', $dosen->id)
            ->withCount([
                'krs as pending_count' => fn ($q) => $q->where('status', 'pending'),
                'krs as aktif_count' => fn ($q) => $q->where('status', 'aktif'),
                'krs as ditolak_count' => fn ($q) => $q->where('status', 'ditolak'),
            ])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhere('nim', 'like', "%{$search}%")))
            ->when($filter === 'menunggu', fn ($q) => $q->whereHas('krs', fn ($k) => $k->where('status', 'pending')))
            ->orderBy('nim')
            ->paginate(15)
            ->withQueryString();

        return view('dosen.krs.index', compact('mahasiswas', 'search', 'filter'));
    }

    public function show($mahasiswa_id, AcademicTermResolver $terms)
    {
        $mahasiswa = Mahasiswa::with('user')->findOrFail($mahasiswa_id);
        $this->authorize('viewStudentKrs', $mahasiswa);

        $period = $terms->currentPeriod($mahasiswa);
        $tahunAkademik = $period['tahun_akademik'];
        $semester = $period['semester'];

        $krs = Kr::with('matkul')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get();

        $hasPending = $krs->contains('status', 'pending');
        $totalSks = $krs->whereIn('status', ['aktif', 'pending'])
            ->sum(fn ($item) => $item->matkul->sks ?? 0);

        $review = app(KrsReview::class)->run(
            $mahasiswa,
            $krs->where('status', 'pending')->pluck('matkul')->filter()->values(),
            (int) $totalSks
        );

        $riwayat = Riwayat::with('user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->periode($tahunAkademik, $semester)
            ->latest('id')
            ->get();

        $nomor = Kr::nomor($mahasiswa, $tahunAkademik, $semester);

        return view('dosen.krs.show', compact(
            'review',
            'riwayat',
            'nomor',
            'mahasiswa',
            'krs',
            'tahunAkademik',
            'semester',
            'hasPending',
            'totalSks'
        ));
    }

    public function approveKrs($id, ApproveKrs $action)
    {
        $mahasiswa = $this->ownAdvisee($id);

        try {
            $result = $action->execute($mahasiswa->id);
        } catch (\RuntimeException $e) {
            return redirect()->route('dosen.krs.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error approving KRS', ['exception' => $e, 'mahasiswa_id' => $mahasiswa->id]);

            return redirect()->route('dosen.krs.index')->with('error', 'Terjadi kesalahan saat memvalidasi KRS.');
        }

        if ($result['success'] > 0 && ! $result['failed']) {
            return redirect()->route('dosen.krs.index')
                ->with('success', "KRS mahasiswa berhasil divalidasi. {$result['success']} mata kuliah berhasil dijadwalkan.");
        }

        if ($result['success'] > 0) {
            return redirect()->route('dosen.krs.index')
                ->with('warning', "KRS sebagian berhasil divalidasi. {$result['success']} berhasil. Belum mendapat kelas: ".implode(', ', $result['failed']));
        }

        return redirect()->route('dosen.krs.index')
            ->with('error', 'Gagal memvalidasi KRS. Semua mata kuliah bentrok jadwal, kelas penuh, atau belum memiliki jadwal.');
    }

    public function rejectKrs(Request $request, $id, RejectKrs $action)
    {
        $mahasiswa = $this->ownAdvisee($id);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $action->execute($mahasiswa->id, $validated['catatan'] ?? null);
        } catch (\RuntimeException $e) {
            return redirect()->route('dosen.krs.index')->with('error', $e->getMessage());
        }

        return redirect()->route('dosen.krs.index')->with('success', 'KRS mahasiswa berhasil ditolak.');
    }

    /** Mahasiswa bimbingan dosen yang login; 404 jika bukan bimbingannya. */
    private function ownAdvisee($id): Mahasiswa
    {
        $dosen = Auth::user()->dosens()->firstOrFail();

        return Mahasiswa::where('doswal_id', $dosen->id)->findOrFail($id);
    }
}
