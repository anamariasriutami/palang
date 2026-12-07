@php $d = $dosen ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $d ? 'Ubah dosen' : 'Tambah dosen' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.dosen.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Dosen</a></x-slot>

    <form method="POST" action="{{ $d ? route('admin.dosen.update', $d) : route('admin.dosen.store') }}" class="sheet max-w-3xl">
        @csrf
        @if ($d) @method('PUT') @endif

        <fieldset class="sheet-body grid gap-5 border-b border-rule sm:grid-cols-2">
            <legend class="sheet-title mb-4 sm:col-span-2">Akun login</legend>
            <x-field label="Nama lengkap dan gelar" for="name" name="name" class="sm:col-span-2">
                <input id="name" name="name" value="{{ old('name', $d?->name) }}" class="input" required autocomplete="off">
            </x-field>
            <x-field label="Email" for="email" name="email">
                <input id="email" type="email" name="email" value="{{ old('email', $d?->user?->email) }}" class="input" required autocomplete="off">
            </x-field>
            @if ($d)
                <x-field label="Status akun" for="status" name="status" hint="Akun nonaktif tidak bisa membuka halaman dosen.">
                    <select id="status" name="status" class="input">
                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('status', $d->user?->status) === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </x-field>
            @else
                <x-field label="Kata sandi awal" for="password" name="password" hint="Minimal 8 karakter. Dosen dapat menggantinya di menu Akun.">
                    <input id="password" type="password" name="password" class="input" required minlength="8" autocomplete="new-password">
                </x-field>
            @endif
        </fieldset>

        <fieldset class="sheet-body grid gap-5 sm:grid-cols-2">
            <legend class="sheet-title mb-4 sm:col-span-2">Data dosen</legend>
            <x-field label="NIP" for="nip" name="nip">
                <input id="nip" name="nip" value="{{ old('nip', $d?->nip) }}" class="input" required inputmode="numeric">
            </x-field>
            <x-field label="Program studi" for="prodi_id" name="prodi_id">
                <select id="prodi_id" name="prodi_id" class="input" required>
                    <option value="">Pilih program studi</option>
                    @foreach ($prodi as $p)
                        <option value="{{ $p->id }}" @selected(old('prodi_id', $d?->prodi_id) == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Jenis kelamin" for="gender" name="gender">
                <select id="gender" name="gender" class="input" required>
                    <option value="">Pilih</option>
                    <option value="L" @selected(old('gender', $d?->gender) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender', $d?->gender) === 'P')>Perempuan</option>
                </select>
            </x-field>
            <x-field label="Agama" for="religion" name="religion">
                <input id="religion" name="religion" value="{{ old('religion', $d?->religion) }}" class="input" required>
            </x-field>
            <x-field label="Alamat" for="alamat" name="alamat" class="sm:col-span-2">
                <textarea id="alamat" name="alamat" rows="2" class="input" required>{{ old('alamat', $d?->alamat) }}</textarea>
            </x-field>
        </fieldset>
        @include('partials.form-footer', ['submit' => $d ? 'Simpan perubahan' : 'Tambah dosen', 'cancel' => route('admin.dosen.index')])
    </form>
</x-app-layout>
