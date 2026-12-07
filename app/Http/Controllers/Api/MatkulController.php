<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MatkulController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $query = Matkul::with(['prodi', 'dosen']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('kode_mk', 'like', "%{$search}%")
                    ->orWhereHas('prodi', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('dosen', function ($q3) use ($search) {
                        $q3->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $matkul = $query->orderBy('kode_mk')->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar mata kuliah berhasil diambil.',
            'data' => $matkul,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_mk' => 'required|string|max:255|unique:matkuls,kode_mk',
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1',
            'semester' => 'required|integer|between:1,8',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Tambah data gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $matkul = Matkul::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Mata kuliah berhasil ditambahkan.',
            'data' => $matkul,
        ]);
    }

    public function show(Matkul $matkul)
    {
        $matkul->load(['prodi', 'dosen']);

        return response()->json([
            'success' => true,
            'message' => 'Detail mata kuliah berhasil diambil.',
            'data' => $matkul,
        ]);
    }

    public function update(Request $request, Matkul $matkul)
    {
        $validator = Validator::make($request->all(), [
            'kode_mk' => 'required|string|max:255|unique:matkuls,kode_mk,'.$matkul->id,
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1',
            'semester' => 'required|integer|between:1,8',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Update data gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $matkul->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Mata kuliah berhasil diupdate.',
            'data' => $matkul,
        ]);
    }

    public function destroy(Matkul $matkul)
    {
        try {
            $matkul->delete();

            return response()->json([
                'success' => true,
                'message' => 'Mata kuliah berhasil dihapus.',
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'success' => false,
                    'message' => 'Mata kuliah tidak dapat dihapus karena masih digunakan oleh KRS atau jadwal kuliah.',
                ], 409);
            }

            throw $e;
        }
    }
}
