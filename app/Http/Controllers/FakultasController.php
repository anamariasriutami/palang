<?php

namespace App\Http\Controllers;

use App\Models\Fakulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FakultasController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $fakultas = Fakulta::withCount('prodis')->when($search, function ($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        })
            ->orderBy('name', 'asc')
            ->paginate(10);

        return view('admin.fakultas.index', compact('fakultas', 'search'));
    }

    public function create()
    {
        return view('admin.fakultas.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:fakultas,name',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Tambah data gagal. Periksa kembali data yang diinput.');
        }

        Fakulta::create($request->only('name'));

        return redirect()->route('admin.fakultas.index')->with('success', 'Fakultas berhasil ditambahkan.');
    }

    public function edit(Fakulta $fakulta)
    {
        return view('admin.fakultas.edit', compact('fakulta'));
    }

    public function update(Request $request, Fakulta $fakulta)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:fakultas,name,'.$fakulta->id,
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Update data gagal. Periksa kembali data yang diinput.');
        }

        $fakulta->update($request->only('name'));

        return redirect()->route('admin.fakultas.index')->with('success', 'Fakultas berhasil diupdate.');
    }

    public function destroy(Fakulta $fakulta)
    {
        if ($fakulta->prodis()->count() > 0) {
            return redirect()->route('admin.fakultas.index')
                ->with('error', 'Tidak dapat menghapus fakultas karena masih memiliki program studi.');
        }

        $fakulta->delete();

        return redirect()->route('admin.fakultas.index')->with('success', 'Fakultas berhasil dihapus.');
    }
}
