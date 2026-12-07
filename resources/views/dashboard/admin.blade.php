<x-app-layout>
    <x-slot name="caption">Tahun akademik {{ $tahun }}/{{ $tahun + 1 }} · semester {{ $ganjil ? 'ganjil' : 'genap' }}</x-slot>
    <x-slot name="title">Ringkasan akademik</x-slot>

    {{-- Satu baris angka, bukan kartu-kartu identik --}}
    <section class="sheet grid grid-cols-2 divide-rule sm:grid-cols-5 sm:divide-x" aria-label="Angka utama">
        @foreach ([
            ['Mahasiswa', $counts['mahasiswa'], route('admin.mahasiswa.index')],
            ['Dosen', $counts['dosen'], route('admin.dosen.index')],
            ['Mata kuliah', $counts['matkul'], route('admin.matkul.index')],
            ['KRS menunggu dosen', $counts['krs_pending'], null],
            ['KHS menunggu dosen', $counts['khs_pending'], null],
        ] as [$label, $value, $href])
            <div class="border-b border-rule px-5 py-4 sm:border-b-0">
                <p class="font-bold">{{ $label }}</p>
                @if ($href)
                    <a href="{{ $href }}" class="figure link mt-1 block text-3xl !no-underline hover:!underline">{{ $value }}</a>
                @else
                    <p class="figure mt-1 text-3xl">{{ $value }}</p>
                @endif
            </div>
        @endforeach
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)]">
        <section class="sheet" aria-labelledby="isi-kelas">
            <div class="sheet-head">
                <h2 id="isi-kelas" class="sheet-title">Keterisian kelas</h2>
                <a href="{{ route('admin.jadwal_matkul.index') }}" class="btn-quiet">Semua jadwal</a>
            </div>
            @if ($jadwal->isEmpty())
                <x-empty title="Belum ada jadwal semester ini" icon="calendar">Tambahkan jadwal kuliah agar KRS mahasiswa bisa divalidasi.</x-empty>
            @else
                <ul>
                    @foreach ($jadwal as $j)
                        @php
                            $cap = max((int) ($j->kela->kapasitas ?? 0), 1);
                            $pct = min(100, round($j->jadwal_kuliahs_count / $cap * 100));
                        @endphp
                        <li class="{{ \App\Support\CourseColor::class($j->matkul_id) }} grid grid-cols-[minmax(0,1fr)_8rem] items-center gap-4 border-b border-rule px-5 py-3 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_12rem]">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 truncate font-semibold"><span class="course-dot"></span>{{ $j->matkul->name ?? '-' }}</p>
                                <p class="text-sm text-ink-soft">{{ $j->kela->name ?? '-' }}, {{ $j->hari }} <span class="code">{{ $j->jam_mulai->format('H.i') }}</span></p>
                            </div>
                            <div>
                                <div class="h-3 overflow-hidden border border-ink bg-sheet" role="img" aria-label="{{ $j->jadwal_kuliahs_count }} dari {{ $cap }} kursi terisi">
                                    <div class="h-full {{ $pct >= 100 ? 'bg-no' : 'bg-ink' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <p class="mt-1 text-right text-sm text-ink-soft"><span class="code">{{ $j->jadwal_kuliahs_count }}/{{ $cap }}</span> kursi</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="sheet self-start" aria-labelledby="tanpa-jadwal">
            <div class="sheet-head">
                <h2 id="tanpa-jadwal" class="sheet-title">Belum punya jadwal</h2>
                <span class="figure text-xl">{{ $tanpaJadwal->count() }}</span>
            </div>
            @if ($tanpaJadwal->isEmpty())
                <p class="sheet-body text-sm text-ink-soft">Semua mata kuliah sudah dijadwalkan tahun ini.</p>
            @else
                <ul class="text-sm">
                    @foreach ($tanpaJadwal->take(8) as $mk)
                        <li class="flex gap-3 border-b border-rule px-5 py-2.5 last:border-b-0">
                            <span class="code w-16 shrink-0 text-ink-soft">{{ $mk->kode_mk }}</span>
                            <span class="min-w-0 truncate">{{ $mk->name }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-rule px-5 py-3">
                    <a href="{{ route('admin.jadwal_matkul.create') }}" class="btn-secondary">Tambah jadwal</a>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
