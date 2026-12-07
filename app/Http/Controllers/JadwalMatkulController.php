<?php

namespace App\Http\Controllers;

use App\Models\JadwalMatkul;
use App\Models\Kela;
use App\Models\Matkul;
use App\Services\RoomScheduleGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JadwalMatkulController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $jadwals = JadwalMatkul::with(['kela', 'matkul'])
            ->withCount('jadwal_kuliahs')
            ->when($search, function ($q, $search) {
                return $q->where(function ($q) use ($search) {
                    $q->whereHas('kela', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%$search%");
                    })
                        ->orWhereHas('matkul', function ($q2) use ($search) {
                            $q2->where('name', 'like', "%$search%");
                        })
                        ->orWhere('hari', 'like', "%$search%");
                });
            })
            ->orderByDesc('tahun_akademik')
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view(
            'admin.jadwal_matkul.index',
            compact('jadwals', 'search')
        );
    }

    public function create()
    {
        $kelas = Kela::orderBy('name')->get();
        $matkuls = Matkul::orderBy('name')->get();

        return view(
            'admin.jadwal_matkul.create',
            compact('kelas', 'matkuls')
        );
    }

    public function store(Request $request, RoomScheduleGuard $guard)
    {
        $validator = Validator::make($request->all(), [
            'kelas_id' => 'required|exists:kelas,id',
            'matkul_id' => 'required|exists:matkuls,id',
            'tahun_akademik' => 'required|integer|min:2000|max:2100',
            'semester' => 'required|integer|between:1,8',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        if ($clash = $guard->conflictFor($validator->validated())) {
            return redirect()->back()->withInput()
                ->withErrors(['kelas_id' => $guard->message($clash)]);
        }

        JadwalMatkul::create($validator->validated());

        return redirect()
            ->route('admin.jadwal_matkul.index')
            ->with(
                'success',
                'Jadwal mata kuliah berhasil ditambahkan.'
            );
    }

    public function edit(JadwalMatkul $jadwal_matkul)
    {
        $kelas = Kela::orderBy('name')->get();
        $matkuls = Matkul::orderBy('name')->get();

        return view(
            'admin.jadwal_matkul.edit',
            compact('jadwal_matkul', 'kelas', 'matkuls')
        );
    }

    public function update(
        Request $request,
        JadwalMatkul $jadwal_matkul,
        RoomScheduleGuard $guard
    ) {
        $validator = Validator::make($request->all(), [
            'kelas_id' => 'required|exists:kelas,id',
            'matkul_id' => 'required|exists:matkuls,id',
            'tahun_akademik' => 'required|integer|min:2000|max:2100',
            'semester' => 'required|integer|between:1,8',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        if ($clash = $guard->conflictFor($validator->validated(), $jadwal_matkul->id)) {
            return redirect()->back()->withInput()
                ->withErrors(['kelas_id' => $guard->message($clash)]);
        }

        $jadwal_matkul->update($validator->validated());

        return redirect()
            ->route('admin.jadwal_matkul.index')
            ->with(
                'success',
                'Jadwal mata kuliah berhasil diupdate.'
            );
    }

    public function destroy(JadwalMatkul $jadwal_matkul)
    {
        $jadwal_matkul->delete();

        return redirect()
            ->route('admin.jadwal_matkul.index')
            ->with(
                'success',
                'Jadwal mata kuliah berhasil dihapus.'
            );
    }
}
