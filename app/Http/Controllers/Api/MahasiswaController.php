<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteAcademicAccount;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $query = Mahasiswa::with(['user', 'dosen', 'prodi']);

        if ($search) {
            $query->where(function ($query) use ($search) {
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%");
                })
                    ->orWhere('nim', 'like', "%$search%")
                    ->orWhereHas('prodi', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%");
                    });
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Data mahasiswa ditemukan',
            'data' => $query->orderBy('nim')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
            'nim' => 'required|unique:mahasiswas',
            'doswal_id' => 'required|exists:dosens,id',
            'prodi_id' => 'required|exists:prodis,id',
            'angkatan' => 'required',
            'alamat' => 'required',
            'no_telp' => 'required',
            'gender' => 'required|in:L,P',
            'religion' => 'required',
            'tahun_akademik' => 'required|digits:4',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $mahasiswa = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'mahasiswa',
                'status' => 'aktif',
            ]);

            return Mahasiswa::create([
                'user_id' => $user->id,
                'doswal_id' => $data['doswal_id'],
                'prodi_id' => $data['prodi_id'],
                'nim' => $data['nim'],
                'angkatan' => $data['angkatan'],
                'alamat' => $data['alamat'],
                'no_telp' => $data['no_telp'],
                'gender' => $data['gender'],
                'religion' => $data['religion'],
                'tahun_akademik' => $data['tahun_akademik'],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil ditambahkan',
            'data' => $mahasiswa->load(['user', 'dosen', 'prodi']),
        ]);
    }

    public function show($id)
    {
        $mahasiswa = Mahasiswa::with(['user', 'dosen', 'prodi'])->find($id);

        if (! $mahasiswa) {
            return response()->json([
                'success' => false,
                'message' => 'Mahasiswa tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail mahasiswa',
            'data' => $mahasiswa,
        ]);
    }

    public function update(Request $request, $id)
    {
        $mahasiswa = Mahasiswa::find($id);

        if (! $mahasiswa) {
            return response()->json([
                'success' => false,
                'message' => 'Mahasiswa tidak ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users,email,'.$mahasiswa->user_id,
            'nim' => 'required|unique:mahasiswas,nim,'.$mahasiswa->id,
            'doswal_id' => 'required|exists:dosens,id',
            'prodi_id' => 'required|exists:prodis,id',
            'angkatan' => 'required',
            'alamat' => 'required',
            'no_telp' => 'required',
            'gender' => 'required|in:L,P',
            'religion' => 'required',
            'tahun_akademik' => 'required|digits:4',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        DB::transaction(function () use ($mahasiswa, $data) {
            $mahasiswa->user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $mahasiswa->update([
                'doswal_id' => $data['doswal_id'],
                'prodi_id' => $data['prodi_id'],
                'nim' => $data['nim'],
                'angkatan' => $data['angkatan'],
                'alamat' => $data['alamat'],
                'no_telp' => $data['no_telp'],
                'gender' => $data['gender'],
                'religion' => $data['religion'],
                'tahun_akademik' => $data['tahun_akademik'],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil diupdate',
            'data' => $mahasiswa->load(['user', 'dosen', 'prodi']),
        ]);
    }

    public function destroy($id, DeleteAcademicAccount $action)
    {
        $mahasiswa = Mahasiswa::find($id);

        if (! $mahasiswa) {
            return response()->json([
                'success' => false,
                'message' => 'Mahasiswa tidak ditemukan',
            ], 404);
        }

        try {
            $action->mahasiswa($mahasiswa);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil dihapus',
        ]);
    }
}
