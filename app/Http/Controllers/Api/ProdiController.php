<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProdiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $prodi = Prodi::with('fakulta')
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Data prodi ditemukan',
            'data' => $prodi,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'fakultas_id' => 'required|exists:fakultas,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $prodi = Prodi::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Data prodi berhasil ditambahkan',
            'data' => $prodi->load('fakulta'),
        ]);
    }

    public function show($id)
    {
        $prodi = Prodi::with('fakulta')->find($id);

        if (! $prodi) {
            return response()->json([
                'success' => false,
                'message' => 'Data prodi tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail prodi ditemukan',
            'data' => $prodi,
        ]);
    }

    public function update(Request $request, $id)
    {
        $prodi = Prodi::find($id);

        if (! $prodi) {
            return response()->json([
                'success' => false,
                'message' => 'Data prodi tidak ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'fakultas_id' => 'required|exists:fakultas,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $prodi->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data prodi berhasil diupdate',
            'data' => $prodi->load('fakulta'),
        ]);
    }

    public function destroy($id)
    {
        $prodi = Prodi::find($id);

        if (! $prodi) {
            return response()->json([
                'success' => false,
                'message' => 'Data prodi tidak ditemukan',
            ], 404);
        }

        try {
            $prodi->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data prodi berhasil dihapus',
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'success' => false,
                    'message' => 'Data prodi tidak dapat dihapus karena masih digunakan oleh data akademik.',
                ], 409);
            }

            throw $e;
        }
    }
}
