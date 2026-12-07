<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalMatkul;
use App\Services\RoomScheduleGuard;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JadwalMatkulController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $jadwals = JadwalMatkul::with(['kela', 'matkul'])
            ->when($search, function ($q, $search) {
                return $q->where(function ($query) use ($search) {
                    $query->whereHas('kela', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%$search%");
                    })
                        ->orWhereHas('matkul', function ($q2) use ($search) {
                            $q2->where('name', 'like', "%$search%");
                        })
                        ->orWhere('hari', 'like', "%$search%");
                });
            })
            ->orderBy('hari')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $jadwals,
        ]);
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
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($clash = $guard->conflictFor($validator->validated())) {
            return response()->json(['success' => false, 'message' => $guard->message($clash), 'errors' => ['kelas_id' => [$guard->message($clash)]]], 422);
        }

        $data = JadwalMatkul::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dibuat',
            'data' => $data,
        ], 201);
    }

    public function show(JadwalMatkul $jadwal_matkul)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail jadwal mata kuliah berhasil diambil.',
            'data' => $jadwal_matkul->load(['matkul', 'kela']),
        ]);
    }

    public function update(Request $request, JadwalMatkul $jadwal_matkul, RoomScheduleGuard $guard)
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
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($clash = $guard->conflictFor($validator->validated(), $jadwal_matkul->id)) {
            return response()->json(['success' => false, 'message' => $guard->message($clash), 'errors' => ['kelas_id' => [$guard->message($clash)]]], 422);
        }

        $jadwal_matkul->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil diperbarui',
            'data' => $jadwal_matkul,
        ]);
    }

    public function destroy(JadwalMatkul $jadwal_matkul)
    {
        try {
            $jadwal_matkul->delete();

            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil dihapus',
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'success' => false,
                    'message' => 'Jadwal tidak dapat dihapus karena sudah digunakan oleh mahasiswa.',
                ], 409);
            }

            throw $e;
        }
    }
}
