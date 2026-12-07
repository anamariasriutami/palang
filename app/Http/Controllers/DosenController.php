<?php

namespace App\Http\Controllers;

use App\Actions\DeleteAcademicAccount;
use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DosenController extends Controller
{
    public function index()
    {
        $dosen = Dosen::with(['user', 'prodi'])
            ->when(request('search'), function ($q) {
                $q->where('name', 'like', '%'.request('search').'%')
                    ->orWhere('nip', 'like', '%'.request('search').'%');
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.dosen.index', compact('dosen'));
    }

    public function create()
    {
        $prodi = Prodi::all();

        return view('admin.dosen.create', compact('prodi'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
            'nip' => 'required|unique:dosens',
            'prodi_id' => 'required|exists:prodis,id',
            'alamat' => 'required',
            'gender' => 'required|in:L,P',
            'religion' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Tambah data gagal. Periksa kembali data yang diinput.');
        }
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'dosen',
            'status' => 'aktif',
        ]);
        Dosen::create([
            'user_id' => $user->id,
            'prodi_id' => $request->prodi_id,
            'name' => $request->name,
            'nip' => $request->nip,
            'alamat' => $request->alamat,
            'gender' => $request->gender,
            'religion' => $request->religion,
        ]);

        return redirect()->route('admin.dosen.index')->with('success', 'Dosen berhasil ditambahkan.');
    }

    public function edit(Dosen $dosen)
    {
        $prodi = Prodi::all();

        return view('admin.dosen.edit', compact('dosen', 'prodi'));
    }

    public function update(Request $request, Dosen $dosen)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users,email,'.$dosen->user_id,
            'nip' => 'required|unique:dosens,nip,'.$dosen->id,
            'prodi_id' => 'required|exists:prodis,id',
            'alamat' => 'required',
            'gender' => 'required|in:L,P',
            'religion' => 'required',
            'status' => 'nullable|in:aktif,nonaktif',
        ]);

        if ($validator->fails()) {
            return $this->failedValidation($validator, 'Update data gagal. Periksa kembali data yang diinput.');
        }
        $dosen->user->update([
            'name' => $request->name,
            'email' => $request->email,
            // Akun dengan riwayat akademik dinonaktifkan, bukan dihapus.
            'status' => in_array($request->status, ['aktif', 'nonaktif'], true) ? $request->status : $dosen->user->status,
        ]);
        $dosen->update($request->only([
            'prodi_id',
            'nip',
            'alamat',
            'gender',
            'religion',
        ]));

        return redirect()->route('admin.dosen.index')->with('success', 'Dosen berhasil diupdate.');
    }

    public function destroy(Dosen $dosen, DeleteAcademicAccount $action)
    {
        try {
            $action->dosen($dosen);
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.dosen.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.dosen.index')->with('success', 'Dosen berhasil dihapus.');
    }
}
