@php $p = $prodi ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $p ? 'Ubah program studi' : 'Tambah program studi' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.prodi.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Program studi</a></x-slot>

    <form method="POST" action="{{ $p ? route('admin.prodi.update', $p) : route('admin.prodi.store') }}" class="sheet max-w-xl">
        @csrf
        @if ($p) @method('PUT') @endif
        <div class="sheet-body space-y-5">
            <x-field label="Nama program studi" for="name" name="name">
                <input id="name" name="name" value="{{ old('name', $p?->name) }}" class="input" required maxlength="255" placeholder="Teknik Informatika">
            </x-field>
            <x-field label="Fakultas" for="fakultas_id" name="fakultas_id">
                <select id="fakultas_id" name="fakultas_id" class="input" required>
                    <option value="">Pilih fakultas</option>
                    @foreach ($fakultas as $f)
                        <option value="{{ $f->id }}" @selected(old('fakultas_id', $p?->fakultas_id) == $f->id)>{{ $f->name }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        @include('partials.form-footer', ['submit' => $p ? 'Simpan perubahan' : 'Tambah program studi', 'cancel' => route('admin.prodi.index')])
    </form>
</x-app-layout>
