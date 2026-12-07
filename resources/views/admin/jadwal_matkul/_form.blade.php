@php
    $j = $jadwal_matkul ?? null;
    $ta = app(\App\Services\AcademicTermResolver::class)->currentAcademicYear();
@endphp
<x-app-layout>
    <x-slot name="title">{{ $j ? 'Ubah jadwal' : 'Tambah jadwal' }}</x-slot>
    <x-slot name="back"><a href="{{ route('admin.jadwal_matkul.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Jadwal kuliah</a></x-slot>

    <form method="POST" action="{{ $j ? route('admin.jadwal_matkul.update', $j) : route('admin.jadwal_matkul.store') }}" class="sheet max-w-3xl">
        @csrf
        @if ($j) @method('PUT') @endif
        <div class="sheet-body grid gap-5 sm:grid-cols-2">
            <x-field label="Mata kuliah" for="matkul_id" name="matkul_id" class="sm:col-span-2">
                <select id="matkul_id" name="matkul_id" class="input" required>
                    <option value="">Pilih mata kuliah</option>
                    @foreach ($matkuls as $mk)
                        <option value="{{ $mk->id }}" @selected(old('matkul_id', $j?->matkul_id) == $mk->id)>{{ $mk->kode_mk }} {{ $mk->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Kelas dan ruang" for="kelas_id" name="kelas_id" class="sm:col-span-2">
                <select id="kelas_id" name="kelas_id" class="input" required>
                    <option value="">Pilih kelas</option>
                    @foreach ($kelas as $k)
                        <option value="{{ $k->id }}" @selected(old('kelas_id', $j?->kelas_id) == $k->id)>{{ $k->name }}, {{ $k->ruang }} ({{ $k->kapasitas }} kursi)</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <div class="sheet-body grid gap-5 border-t border-rule sm:grid-cols-3">
            <x-field label="Hari" for="hari" name="hari">
                <select id="hari" name="hari" class="input" required>
                    @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h)
                        <option value="{{ $h }}" @selected(old('hari', $j?->hari) === $h)>{{ $h }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Mulai" for="jam_mulai" name="jam_mulai">
                <input id="jam_mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai', $j?->jam_mulai?->format('H:i')) }}" class="input" required>
            </x-field>
            <x-field label="Selesai" for="jam_selesai" name="jam_selesai">
                <input id="jam_selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai', $j?->jam_selesai?->format('H:i')) }}" class="input" required>
            </x-field>
            <x-field label="Tahun akademik" for="tahun_akademik" name="tahun_akademik" hint="Tahun awal, contoh {{ $ta }} untuk {{ $ta }}/{{ $ta + 1 }}.">
                <input id="tahun_akademik" type="number" name="tahun_akademik" min="2000" max="2100" value="{{ old('tahun_akademik', $j?->tahun_akademik ?? $ta) }}" class="input" required>
            </x-field>
            <x-field label="Untuk mahasiswa semester" for="semester" name="semester" class="sm:col-span-2" hint="Jadwal hanya ditawarkan ke mahasiswa yang sedang di semester ini.">
                <input id="semester" type="number" name="semester" min="1" max="8" value="{{ old('semester', $j?->semester) }}" class="input max-w-[8rem]" required>
            </x-field>
        </div>
        @include('partials.form-footer', ['submit' => $j ? 'Simpan perubahan' : 'Tambah jadwal', 'cancel' => route('admin.jadwal_matkul.index')])
    </form>
</x-app-layout>
