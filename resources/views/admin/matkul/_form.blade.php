@php $mk = $matkul ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $mk ? 'Ubah mata kuliah' : 'Tambah mata kuliah' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.matkul.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Mata kuliah</a></x-slot>

    <form method="POST" action="{{ $mk ? route('admin.matkul.update', $mk) : route('admin.matkul.store') }}" class="sheet max-w-3xl">
        @csrf
        @if ($mk) @method('PUT') @endif
        <div class="sheet-body grid gap-5 sm:grid-cols-[10rem_minmax(0,1fr)]">
            <x-field label="Kode" for="kode_mk" name="kode_mk">
                <input id="kode_mk" name="kode_mk" value="{{ old('kode_mk', $mk?->kode_mk) }}" class="input" required placeholder="IF7101">
            </x-field>
            <x-field label="Nama mata kuliah" for="name" name="name">
                <input id="name" name="name" value="{{ old('name', $mk?->name) }}" class="input" required>
            </x-field>
            <x-field label="SKS" for="sks" name="sks">
                <input id="sks" type="number" name="sks" min="1" max="8" value="{{ old('sks', $mk?->sks) }}" class="input" required>
            </x-field>
            <x-field label="Semester kurikulum" for="semester" name="semester" hint="Semester ke berapa mata kuliah ini dianjurkan.">
                <input id="semester" type="number" name="semester" min="1" max="8" value="{{ old('semester', $mk?->semester) }}" class="input max-w-[8rem]" required>
            </x-field>
        </div>
        <div class="sheet-body grid gap-5 border-t border-rule sm:grid-cols-2">
            <x-field label="Program studi" for="prodi_id" name="prodi_id">
                <select id="prodi_id" name="prodi_id" class="input" required>
                    <option value="">Pilih program studi</option>
                    @foreach ($prodi as $p)
                        <option value="{{ $p->id }}" @selected(old('prodi_id', $mk?->prodi_id) == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Dosen pengampu" for="dosen_id" name="dosen_id">
                <select id="dosen_id" name="dosen_id" class="input" required>
                    <option value="">Pilih dosen</option>
                    @foreach ($dosen as $d)
                        <option value="{{ $d->id }}" @selected(old('dosen_id', $mk?->dosen_id) == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        @include('partials.form-footer', ['submit' => $mk ? 'Simpan perubahan' : 'Tambah mata kuliah', 'cancel' => route('admin.matkul.index')])
    </form>
</x-app-layout>
