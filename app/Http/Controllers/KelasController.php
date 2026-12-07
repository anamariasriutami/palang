<?php

namespace App\Http\Controllers;

use App\Models\Kela;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $kelas = Kela::withCount('jadwal_matkuls')->when($search, function ($q, $search) {
            return $q->where('name', 'like', "%$search%")
                ->orWhere('ruang', 'like', "%$search%")
                ->orWhere('kapasitas', 'like', "%$search%");
        })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kelas.index', compact('kelas', 'search'));
    }

    public function create()
    {
        return view('admin.kelas.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'ruang' => 'required|string|max:255',
            'kapasitas' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Tambah data gagal. Periksa kembali data yang diinput.');
        }

        Kela::create($validator->validated());

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(Kela $kela)
    {
        return view('admin.kelas.edit', compact('kela'));
    }

    public function update(Request $request, Kela $kela)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'ruang' => 'required|string|max:255',
            'kapasitas' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Update data gagal. Periksa kembali data yang diinput.');
        }

        $kela->update($validator->validated());

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Kelas berhasil diupdate.');
    }

    public function destroy(Kela $kela)
    {
        // Check if kelas has jadwal matkul
        if ($kela->jadwal_matkuls()->count() > 0) {
            return redirect()->route('admin.kelas.index')
                ->with('error', 'Tidak dapat menghapus kelas karena masih memiliki jadwal mata kuliah.');
        }

        $kela->delete();

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}
