<x-app-layout>
    <x-slot name="title">Ubah kontak</x-slot>
    <x-slot name="subtitle">Nama, NIM, program studi, dan dosen wali hanya dapat diubah admin akademik.</x-slot>
    <x-slot name="back">
        <a href="{{ route('mahasiswa.biodata.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Biodata</a>
    </x-slot>

    <form action="{{ route('mahasiswa.biodata.update') }}" method="POST" class="sheet max-w-2xl">
        @csrf
        @method('PUT')
        <div class="sheet-body space-y-5">
            <x-field label="No. telepon" for="no_telp" name="no_telp" hint="Angka, spasi, + atau -, 8–20 karakter.">
                <input id="no_telp" type="tel" name="no_telp" value="{{ old('no_telp', $mahasiswa->no_telp) }}" class="input max-w-xs" required autocomplete="tel">
            </x-field>
            <x-field label="Alamat" for="alamat" name="alamat">
                <textarea id="alamat" name="alamat" rows="3" class="input" required autocomplete="street-address">{{ old('alamat', $mahasiswa->alamat) }}</textarea>
            </x-field>
        </div>
        <div class="flex gap-2 border-t border-rule px-5 py-4">
            <button type="submit" class="btn-primary">Simpan kontak</button>
            <a href="{{ route('mahasiswa.biodata.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</x-app-layout>
