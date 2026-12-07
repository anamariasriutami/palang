@php $m = $mahasiswa ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $m ? 'Ubah mahasiswa' : 'Tambah mahasiswa' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.mahasiswa.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Mahasiswa</a></x-slot>

    <form method="POST" action="{{ $m ? route('admin.mahasiswa.update', $m) : route('admin.mahasiswa.store') }}" class="sheet max-w-3xl">
        @csrf
        @if ($m) @method('PUT') @endif

        <fieldset class="sheet-body grid gap-5 border-b border-rule sm:grid-cols-2">
            <legend class="sheet-title mb-4 sm:col-span-2">Akun login</legend>
            <x-field label="Nama lengkap" for="name" name="name" class="sm:col-span-2">
                <input id="name" name="name" value="{{ old('name', $m?->user?->name) }}" class="input" required autocomplete="off">
            </x-field>
            <x-field label="Email" for="email" name="email">
                <input id="email" type="email" name="email" value="{{ old('email', $m?->user?->email) }}" class="input" required autocomplete="off">
            </x-field>
            @if ($m)
                <x-field label="Status akun" for="status" name="status" hint="Akun nonaktif tidak bisa mengisi KRS.">
                    <select id="status" name="status" class="input">
                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('status', $m->user?->status) === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </x-field>
            @else
                <x-field label="Kata sandi awal" for="password" name="password" hint="Minimal 8 karakter. Mahasiswa dapat menggantinya di menu Akun.">
                    <input id="password" type="password" name="password" class="input" required minlength="8" autocomplete="new-password">
                </x-field>
            @endif
        </fieldset>

        <fieldset class="sheet-body grid gap-5 border-b border-rule sm:grid-cols-2">
            <legend class="sheet-title mb-4 sm:col-span-2">Data akademik</legend>
            <x-field label="NIM" for="nim" name="nim">
                <input id="nim" name="nim" value="{{ old('nim', $m?->nim) }}" class="input" required inputmode="numeric">
            </x-field>
            <x-field label="Program studi" for="prodi_id" name="prodi_id">
                <select id="prodi_id" name="prodi_id" class="input" required>
                    <option value="">Pilih program studi</option>
                    @foreach ($prodi as $p)
                        <option value="{{ $p->id }}" @selected(old('prodi_id', $m?->prodi_id) == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Dosen wali" for="doswal_id" name="doswal_id" class="sm:col-span-2">
                <select id="doswal_id" name="doswal_id" class="input" required>
                    <option value="">Pilih dosen wali</option>
                    @foreach ($dosen as $d)
                        <option value="{{ $d->id }}" @selected(old('doswal_id', $m?->doswal_id) == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Angkatan" for="angkatan" name="angkatan">
                <input id="angkatan" type="number" name="angkatan" min="2000" max="2100" value="{{ old('angkatan', $m?->angkatan) }}" class="input max-w-[9rem]" required>
            </x-field>
            <x-field label="Tahun masuk" for="tahun_akademik" name="tahun_akademik" hint="Dipakai untuk menghitung semester berjalan.">
                <input id="tahun_akademik" type="number" name="tahun_akademik" min="2000" max="2100" value="{{ old('tahun_akademik', $m?->tahun_akademik) }}" class="input max-w-[9rem]" required>
            </x-field>
        </fieldset>

        <fieldset class="sheet-body grid gap-5 sm:grid-cols-2">
            <legend class="sheet-title mb-4 sm:col-span-2">Data pribadi</legend>
            <x-field label="Jenis kelamin" for="gender" name="gender">
                <select id="gender" name="gender" class="input" required>
                    <option value="">Pilih</option>
                    <option value="L" @selected(old('gender', $m?->gender) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender', $m?->gender) === 'P')>Perempuan</option>
                </select>
            </x-field>
            <x-field label="Agama" for="religion" name="religion">
                <input id="religion" name="religion" value="{{ old('religion', $m?->religion) }}" class="input" required>
            </x-field>
            <x-field label="No. telepon" for="no_telp" name="no_telp">
                <input id="no_telp" type="tel" name="no_telp" value="{{ old('no_telp', $m?->no_telp) }}" class="input" required>
            </x-field>
            <x-field label="Alamat" for="alamat" name="alamat" class="sm:col-span-2">
                <textarea id="alamat" name="alamat" rows="2" class="input" required>{{ old('alamat', $m?->alamat) }}</textarea>
            </x-field>
        </fieldset>
        @include('partials.form-footer', ['submit' => $m ? 'Simpan perubahan' : 'Tambah mahasiswa', 'cancel' => route('admin.mahasiswa.index')])
    </form>
</x-app-layout>
