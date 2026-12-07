@php $f = $fakulta ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $f ? 'Ubah fakultas' : 'Tambah fakultas' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.fakultas.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Fakultas</a></x-slot>

    <form method="POST" action="{{ $f ? route('admin.fakultas.update', $f) : route('admin.fakultas.store') }}" class="sheet max-w-xl">
        @csrf
        @if ($f) @method('PUT') @endif
        <div class="sheet-body">
            <x-field label="Nama fakultas" for="name" name="name">
                <input id="name" name="name" value="{{ old('name', $f?->name) }}" class="input" required maxlength="255" placeholder="Fakultas Teknologi Industri">
            </x-field>
        </div>
        @include('partials.form-footer', ['submit' => $f ? 'Simpan perubahan' : 'Tambah fakultas', 'cancel' => route('admin.fakultas.index')])
    </form>
</x-app-layout>
