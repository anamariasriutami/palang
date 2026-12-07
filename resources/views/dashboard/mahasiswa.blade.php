@php
    // Task list (pola GOV.UK): nama tugas di kiri, status di kanan.
    // Langkah 1-2 dikerjakan mahasiswa; langkah 3-4 menunggu dosen wali/sistem.
    $tag = fn ($state, $i) => match ($state) {
        'done' => ['stamp-ok', 'Selesai', 'check'],
        'current' => $i < 2 ? ['stamp-wait', 'Perlu tindakan', 'edit'] : ['stamp-wait', 'Menunggu', 'clock'],
        'blocked' => ['stamp-no', 'Ditolak', 'x'],
        default => ['stamp-neutral', 'Belum bisa dimulai', 'minus'],
    };
@endphp

<x-app-layout>
    <x-slot name="caption">Semester {{ $period['semester'] }} · {{ $period['tahun_akademik'] }}/{{ $period['tahun_akademik'] + 1 }} · {{ $mahasiswa->prodi->name ?? '' }}</x-slot>
    <x-slot name="title">Rencana studi Anda</x-slot>

    <div class="grid grid-cols-1 gap-x-12 gap-y-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-12">
            <section aria-labelledby="langkah">
                <h2 id="langkah" class="text-xl font-bold">Langkah semester ini</h2>
                <p class="mt-1 text-ink-soft">Setiap langkah membuka langkah berikutnya.</p>
                <ol class="mt-4 border-t border-rule" role="list">
                    @foreach ($steps as $i => $step)
                        @php [$cls, $label, $icon] = $tag($step['state'], $i); @endphp
                        <li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2 border-b border-rule py-4">
                            <div class="flex min-w-0 gap-3">
                                <span class="code w-5 shrink-0 pt-0.5 text-ink-faint">{{ $i + 1 }}.</span>
                                <div class="min-w-0">
                                    @if ($step['route'] && $step['state'] !== 'todo')
                                        <a href="{{ route($step['route']) }}" class="link text-lg font-bold">{{ $step['title'] }}</a>
                                    @else
                                        <p @class(['text-lg font-bold', 'text-ink-soft' => $step['state'] === 'todo'])>{{ $step['title'] }}</p>
                                    @endif
                                    <p class="text-ink-soft">{{ $step['text'] }}</p>
                                </div>
                            </div>
                            <span class="{{ $cls }} ml-8 sm:ml-0"><x-icon :name="$icon" :size="14" stroke="2.6" />{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="kelas">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 id="kelas" class="text-xl font-bold">Kelas semester ini</h2>
                    @if ($jadwal->isNotEmpty())
                        <a href="{{ route('mahasiswa.jadwal_kuliah.index') }}" class="link">Lihat jadwal mingguan</a>
                    @endif
                </div>
                @if ($jadwal->isEmpty())
                    <p class="mt-3 text-ink-soft">Belum ada. Kelas ditetapkan otomatis setelah dosen wali menyetujui KRS.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="ruled">
                            <thead><tr><th>Hari</th><th>Jam</th><th>Mata kuliah</th><th>Kelas</th></tr></thead>
                            <tbody>
                                @foreach ($jadwal as $j)
                                    @php $jm = $j->jadwal_matkul; @endphp
                                    <tr class="{{ \App\Support\CourseColor::class($jm->matkul_id) }}">
                                        <td class="font-bold">{{ $jm->hari }}</td>
                                        <td class="code whitespace-nowrap">{{ $jm->jam_mulai->format('H.i') }}–{{ $jm->jam_selesai->format('H.i') }}</td>
                                        <td><span class="flex items-center gap-2"><span class="course-dot"></span>{{ $jm->matkul->name }}</span></td>
                                        <td class="text-ink-soft">{{ $jm->kela->name }}, {{ $jm->kela->ruang }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-10">
            <section class="border-t-4 border-ink pt-4">
                <x-sks-meter :items="$meter" :max="$check['max_sks']" label="SKS semester ini" />
                <p class="field-hint">
                    {{ $check['allowed'] ? 'Petak penuh = disetujui. Petak bergaris = menunggu dosen wali.' : 'Batas SKS ditentukan setelah KHS semester lalu terverifikasi.' }}
                </p>
            </section>

            <section class="border-t-4 border-ink pt-4" aria-labelledby="data">
                <h2 id="data" class="text-lg font-bold">Data akademik</h2>
                <dl class="form-rows mt-1">
                    <div><dt>NIM</dt><dd class="code">{{ $mahasiswa->nim }}</dd></div>
                    <div><dt>Dosen wali</dt><dd>{{ $mahasiswa->dosen->name ?? '-' }}</dd></div>
                    <div><dt>Angkatan</dt><dd>{{ $mahasiswa->angkatan }}</dd></div>
                </dl>
            </section>

            <section class="border-t-4 border-ink pt-4" aria-labelledby="riwayat">
                <h2 id="riwayat" class="mb-4 text-lg font-bold">Riwayat terbaru</h2>
                <x-timeline :items="$riwayat" empty="Belum ada kejadian. Riwayat mencatat setiap unggah KHS, pengajuan KRS, dan keputusan dosen wali." />
            </section>
        </aside>
    </div>
</x-app-layout>
