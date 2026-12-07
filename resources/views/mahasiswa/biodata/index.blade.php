<x-app-layout>
    <x-slot name="caption">NIM {{ $mahasiswa->nim }}</x-slot>
    <x-slot name="title">Biodata</x-slot>
    <x-slot name="subtitle">Identitas dikelola admin akademik. Kontak bisa Anda ubah sendiri.</x-slot>

    <div class="max-w-3xl space-y-8">
        <section class="sheet" aria-labelledby="identitas">
            <div class="sheet-head">
                <h2 id="identitas" class="sheet-title">Identitas akademik</h2>
                <x-status :value="$mahasiswa->user->status" />
            </div>
            <dl class="form-rows px-5 py-1">
                <div><dt>Nama lengkap</dt><dd>{{ $mahasiswa->user->name }}</dd></div>
                <div><dt>NIM</dt><dd class="code">{{ $mahasiswa->nim }}</dd></div>
                <div><dt>Program studi</dt><dd>{{ $mahasiswa->prodi->name ?? 'Belum diatur' }}</dd></div>
                <div><dt>Dosen wali</dt><dd>{{ $mahasiswa->dosen->name ?? 'Belum diatur' }}</dd></div>
                <div><dt>Angkatan</dt><dd>{{ $mahasiswa->angkatan }}</dd></div>
                <div><dt>Jenis kelamin</dt><dd>{{ $mahasiswa->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                <div><dt>Agama</dt><dd>{{ $mahasiswa->religion }}</dd></div>
            </dl>
        </section>

        <section class="sheet" aria-labelledby="kontak">
            <div class="sheet-head">
                <h2 id="kontak" class="sheet-title">Kontak</h2>
                <a href="{{ route('mahasiswa.biodata.edit') }}" class="link">Ubah<span class="sr-only"> kontak</span></a>
            </div>
            <dl class="form-rows px-5 py-1">
                <div><dt>Email</dt><dd class="break-all">{{ $mahasiswa->user->email }}</dd></div>
                <div><dt>No. telepon</dt><dd class="code">{{ $mahasiswa->no_telp }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $mahasiswa->alamat }}</dd></div>
            </dl>
            <p class="border-t border-rule px-5 py-3 text-sm text-ink-faint">Diperbarui {{ $mahasiswa->updated_at?->locale('id')->diffForHumans() }}</p>
        </section>
    </div>
</x-app-layout>
