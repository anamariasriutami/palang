<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Matkul;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MatkulController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = Matkul::with(['prodi', 'dosen']);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('kode_mk', 'like', '%'.$search.'%')
                    ->orWhereHas('prodi', function ($q2) use ($search) {
                        $q2->where('name', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('dosen', function ($q3) use ($search) {
                        $q3->where('name', 'like', '%'.$search.'%');
                    });
            });
        }
        $matkul = $query->orderBy('kode_mk')->paginate(10);

        return view('admin.matkul.index', compact('matkul', 'search'));
    }

    public function create()
    {
        $prodi = Prodi::all();
        $dosen = Dosen::all();

        return view('admin.matkul.create', compact('prodi', 'dosen'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_mk' => 'required|unique:matkuls',
            'name' => 'required',
            'sks' => 'required|integer',
            'semester' => 'required|integer',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Tambah data gagal. Periksa kembali data yang diinput.');
        }

        Matkul::create($validator->validated());

        return redirect()->route('admin.matkul.index')->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    public function edit(Matkul $matkul)
    {
        $prodi = Prodi::all();
        $dosen = Dosen::all();

        return view('admin.matkul.edit', compact('matkul', 'prodi', 'dosen'));
    }

    public function update(Request $request, Matkul $matkul)
    {
        $validator = Validator::make($request->all(), [
            'kode_mk' => 'required|unique:matkuls,kode_mk,'.$matkul->id,
            'name' => 'required',
            'sks' => 'required|integer',
            'semester' => 'required|integer',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
            'prodi_id' => 'required|exists:prodis,id',
            'dosen_id' => 'required|exists:dosens,id',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Update data gagal. Periksa kembali data yang diinput.');
        }

        $matkul->update($validator->validated());

        return redirect()->route('admin.matkul.index')->with('success', 'Mata kuliah berhasil diupdate.');
    }

    public function destroy(Matkul $matkul)
    {
        $matkul->delete();

        return redirect()->route('admin.matkul.index')->with('success', 'Mata kuliah berhasil dihapus.');
    }
}
