<x-app-layout>
    <x-slot name="title">KHS {{ $kh->mahasiswa->user->name ?? '' }}</x-slot>
    <x-slot name="subtitle">NIM {{ $kh->mahasiswa->nim }}. Semester {{ $kh->semester }}, tahun akademik {{ $kh->tahun_akademik }}/{{ $kh->tahun_akademik + 1 }}.</x-slot>
    <x-slot name="back">
        <a href="{{ route('dosen.khs.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Verifikasi KHS</a>
    </x-slot>
    <x-slot name="actions"><x-status :value="$kh->status_verifikasi" /></x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
        {{-- The evidence --}}
        <section class="sheet overflow-hidden" aria-labelledby="dokumen">
            <div class="sheet-head">
                <h2 id="dokumen" class="sheet-title">Dokumen KHS</h2>
                @if ($kh->khs_file)
                    <a href="{{ route('dosen.khs.file', $kh) }}" target="_blank" rel="noopener" class="btn-quiet">Buka ukuran penuh</a>
                @endif
            </div>
            @if ($kh->khs_file)
                <div class="bg-paper p-4">
                    <img src="{{ route('dosen.khs.file', $kh) }}" alt="File KHS {{ $kh->mahasiswa->user->name ?? '' }}" class="mx-auto max-h-[70vh] w-auto border border-rule bg-sheet object-contain">
                </div>
            @else
                <x-empty title="File tidak tersedia" icon="report">Data ini tidak memiliki file KHS.</x-empty>
            @endif
        </section>

        {{-- The comparison + decision --}}
        <div class="space-y-6">
            <section class="sheet" aria-labelledby="banding">
                <div class="sheet-head"><h2 id="banding" class="sheet-title">Bandingkan IPS</h2></div>
                <div class="grid grid-cols-2 divide-x divide-rule">
                    <div class="px-5 py-4">
                        <p class="text-sm text-ink-soft">Ditulis mahasiswa</p>
                        <p class="figure mt-1 text-3xl">{{ number_format($kh->ips, 2) }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-sm text-ink-soft">Terbaca OCR</p>
                        <p class="figure mt-1 text-3xl {{ $ocrMatch === false ? '!text-no' : '' }}">{{ $kh->ips_ocr !== null ? number_format($kh->ips_ocr, 2) : '-' }}</p>
                    </div>
                </div>
                <div class="border-t border-rule px-5 py-3 text-sm">
                    @if ($ocrMatch === true)
                        <p class="flex items-start gap-2 text-ok"><x-icon name="check" :size="16" class="mt-0.5" /> Angka cocok. Tetap periksa bahwa dokumennya milik mahasiswa ini.</p>
                    @elseif ($ocrMatch === false)
                        <p class="flex items-start gap-2 text-no"><x-icon name="alert" :size="16" class="mt-0.5" /> Angka berbeda. Periksa dokumen dengan teliti sebelum memutuskan.</p>
                    @else
                        <p class="flex items-start gap-2 text-ink-soft"><x-icon name="info" :size="16" class="mt-0.5" /> OCR tidak bisa membaca IPS. Periksa dokumen secara manual.</p>
                    @endif
                </div>
            </section>

            @if ($kh->status_verifikasi === 'pending')
                <section class="sheet" aria-labelledby="keputusan">
                    <div class="sheet-head"><h2 id="keputusan" class="sheet-title">Keputusan</h2></div>
                    <div class="sheet-body space-y-5">
                        <form action="{{ route('dosen.khs.verify', $kh) }}" method="POST">
                            @csrf @method('PUT')
                            <button type="submit" class="btn-primary">Verifikasi, IPS sesuai</button>
                        </form>

                        <form action="{{ route('dosen.khs.reject', $kh) }}" method="POST" class="border-t border-rule pt-5">
                            @csrf @method('PUT')
                            <x-field label="Atau tolak dengan alasan" for="alasan_penolakan" name="alasan_penolakan" hint="Mahasiswa melihat alasan ini dan bisa mengunggah ulang.">
                                <textarea id="alasan_penolakan" name="alasan_penolakan" rows="3" maxlength="1000" required class="input"
                                    placeholder="Contoh: foto buram, IP semester tidak terbaca">{{ old('alasan_penolakan') }}</textarea>
                            </x-field>
                            <button type="submit" class="btn-danger mt-3">Tolak KHS</button>
                        </form>
                    </div>
                </section>
            @elseif ($kh->status_verifikasi === 'invalid' && $kh->alasan_penolakan)
                <div class="notice-no"><p class="font-semibold">Alasan penolakan</p><p>{{ $kh->alasan_penolakan }}</p></div>
            @endif
        </div>
    </div>
</x-app-layout>
