@php $k = $kela ?? null; @endphp
<x-app-layout>
    <x-slot name="title">{{ $k ? 'Ubah kelas' : 'Tambah kelas' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.kelas.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Kelas & ruang</a></x-slot>

    <form method="POST" action="{{ $k ? route('admin.kelas.update', $k) : route('admin.kelas.store') }}" class="sheet max-w-xl">
        @csrf
        @if ($k) @method('PUT') @endif
        <div class="sheet-body grid gap-5 sm:grid-cols-2">
            <x-field label="Nama kelas" for="name" name="name">
                <input id="name" name="name" value="{{ old('name', $k?->name) }}" class="input" required maxlength="255" placeholder="Kelas A">
            </x-field>
            <x-field label="Ruang" for="ruang" name="ruang">
                <input id="ruang" name="ruang" value="{{ old('ruang', $k?->ruang) }}" class="input" required maxlength="255" placeholder="Lab Pemrograman 1">
            </x-field>
            <x-field label="Kapasitas" for="kapasitas" name="kapasitas" hint="Jumlah kursi. Mahasiswa tidak ditempatkan melebihi angka ini.">
                <input id="kapasitas" type="number" name="kapasitas" min="1" value="{{ old('kapasitas', $k?->kapasitas ?? 40) }}" class="input max-w-[8rem]" required>
            </x-field>
        </div>
        @include('partials.form-footer', ['submit' => $k ? 'Simpan perubahan' : 'Tambah kelas', 'cancel' => route('admin.kelas.index')])
    </form>
</x-app-layout>
