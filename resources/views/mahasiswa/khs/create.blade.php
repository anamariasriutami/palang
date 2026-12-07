<x-app-layout>
    <x-slot name="title">Unggah KHS semester {{ $semester }}</x-slot>
    <x-slot name="subtitle">Tahun akademik {{ $tahunAkademik }}/{{ $tahunAkademik + 1 }}. IPS di KHS ini menentukan batas SKS semester {{ $semester + 1 }}.</x-slot>
    <x-slot name="back">
        <a href="{{ route('mahasiswa.khs.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Hasil studi</a>
    </x-slot>

    <form action="{{ route('mahasiswa.khs.store') }}" method="POST" enctype="multipart/form-data"
        class="sheet grid gap-0 md:grid-cols-[minmax(0,1fr)_minmax(0,18rem)]"
        x-data="{ preview: null }">
        @csrf
        <div class="sheet-body space-y-6 md:border-r md:border-rule">
            <x-field label="IP semester" for="ips" name="ips" hint="Tulis persis seperti di KHS, contoh 3.45.">
                <input id="ips" type="number" name="ips" step="0.01" min="0" max="4" value="{{ old('ips') }}" class="input code max-w-[10rem] text-2xl" required>
            </x-field>

            <x-field label="Foto atau tangkapan layar KHS" for="khs_file" name="khs_file" hint="PNG atau JPG, maksimal 5 MB. Pastikan angka IP semester terbaca jelas.">
                <label for="khs_file" class="flex cursor-pointer flex-col items-center justify-center gap-2 border-2 border-dashed border-ink bg-paper px-4 py-8 text-center text-sm text-ink-soft hover:border-ink">
                    <x-icon name="upload" :size="22" />
                    <span x-text="preview ? 'Ganti gambar' : 'Pilih gambar KHS'">Pilih gambar KHS</span>
                </label>
                <input id="khs_file" type="file" name="khs_file" accept="image/png,image/jpeg" class="sr-only" required
                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                <img x-cloak x-show="preview" :src="preview" alt="Pratinjau KHS" class="mt-3 max-h-72 border border-rule object-contain">
            </x-field>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary">Unggah KHS</button>
                <a href="{{ route('mahasiswa.khs.index') }}" class="btn-secondary">Batal</a>
            </div>
        </div>

        <aside class="sheet-body bg-paper/60 text-sm text-ink-soft">
            <p class="mb-3 flex items-center gap-2 font-semibold text-ink"><x-icon name="scan" :size="18" /> Yang terjadi setelah ini</p>
            <ol class="list-decimal space-y-2 pl-5">
                <li>Sistem membaca IP semester dari gambar (OCR) sebagai bahan pembanding.</li>
                <li>Dosen wali mencocokkan IP yang Anda tulis dengan file KHS.</li>
                <li>Setelah terverifikasi, Anda bisa mengisi KRS sesuai batas SKS.</li>
            </ol>
        </aside>
    </form>
</x-app-layout>
