@php
    use App\Support\CourseColor;

    $allDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $usesSaturday = $jadwals->contains(fn ($j) => $j->jadwal_matkul->hari === 'Sabtu');
    $days = $usesSaturday ? $allDays : array_slice($allDays, 0, 5);
    $byDay = $jadwals->groupBy(fn ($j) => $j->jadwal_matkul->hari);

    $toMin = fn ($t) => (int) $t->format('H') * 60 + (int) $t->format('i');
    $startHour = $jadwals->isEmpty() ? 7 : intdiv($jadwals->min(fn ($j) => $toMin($j->jadwal_matkul->jam_mulai)), 60);
    $endHour = $jadwals->isEmpty() ? 17 : (int) ceil($jadwals->max(fn ($j) => $toMin($j->jadwal_matkul->jam_selesai)) / 60);
    $endHour = max($endHour, $startHour + 4);
    $pxPerMin = 1.15;
    $gridHeight = ($endHour - $startHour) * 60 * $pxPerMin;
@endphp

<x-app-layout>
    <x-slot name="caption">Semester {{ $semester }} · {{ $tahunAkademik }}/{{ $tahunAkademik + 1 }}</x-slot>
    <x-slot name="title">Jadwal kuliah</x-slot>
    <x-slot name="subtitle">{{ $jadwals->count() }} kelas, {{ $totalSKS }} SKS. Kelas ditetapkan sistem saat dosen wali menyetujui KRS.</x-slot>

    @if ($jadwals->isEmpty())
        <section class="sheet">
            <x-empty title="Jadwal belum terbit" icon="calendar">
                Kelas ditetapkan otomatis setelah dosen wali memvalidasi KRS Anda.
                <a href="{{ route('mahasiswa.krs.index') }}" class="mt-3 inline-flex font-semibold text-ink hover:underline">Buka rencana studi</a>
            </x-empty>
        </section>
    @else
        {{-- Week sheet (md and up) --}}
        <section class="sheet hidden overflow-hidden md:block" aria-label="Jadwal mingguan">
            <div class="grid border-b border-rule bg-paper text-sm" style="grid-template-columns: 4rem repeat({{ count($days) }}, minmax(0, 1fr))">
                <span></span>
                @foreach ($days as $d)
                    <span class="border-l border-rule px-3 py-2.5 font-semibold">{{ $d }}</span>
                @endforeach
            </div>
            <div class="grid" style="grid-template-columns: 4rem repeat({{ count($days) }}, minmax(0, 1fr))">
                {{-- Hour ruler --}}
                <div class="relative" style="height: {{ $gridHeight }}px">
                    @for ($h = $startHour; $h < $endHour; $h++)
                        <span class="absolute right-2 text-xs text-ink-faint {{ $h === $startHour ? 'translate-y-1' : '-translate-y-1/2' }}" style="top: {{ ($h - $startHour) * 60 * $pxPerMin }}px">{{ sprintf('%02d.00', $h) }}</span>
                    @endfor
                </div>
                @foreach ($days as $d)
                    <div class="relative border-l border-rule" style="height: {{ $gridHeight }}px;
                        background-image: repeating-linear-gradient(to bottom, #CFD3D5 0 1px, transparent 1px {{ 60 * $pxPerMin }}px)">
                        @foreach ($byDay->get($d, []) as $j)
                            @php
                                $jm = $j->jadwal_matkul;
                                $top = ($toMin($jm->jam_mulai) - $startHour * 60) * $pxPerMin;
                                $height = ($toMin($jm->jam_selesai) - $toMin($jm->jam_mulai)) * $pxPerMin;
                            @endphp
                            <article class="{{ CourseColor::class($jm->matkul_id) }} course-block absolute inset-x-1 overflow-hidden px-2.5 py-1.5"
                                style="top: {{ $top + 2 }}px; height: {{ $height - 4 }}px">
                                <p class="text-sm font-semibold leading-snug">{{ $jm->matkul->name }}</p>
                                <p class="code mt-0.5 text-xs text-ink-soft">{{ $jm->jam_mulai->format('H.i') }}–{{ $jm->jam_selesai->format('H.i') }}</p>
                                <p class="text-xs text-ink-soft">{{ $jm->kela->name }}, {{ $jm->kela->ruang }}</p>
                            </article>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Day list (small screens) --}}
        <div class="space-y-5 md:hidden">
            @foreach ($days as $d)
                @continue(!$byDay->has($d))
                <section class="sheet">
                    <h2 class="sheet-head sheet-title">{{ $d }}</h2>
                    <ul class="space-y-2 p-3">
                        @foreach ($byDay[$d] as $j)
                            @php $jm = $j->jadwal_matkul; @endphp
                            <li class="{{ CourseColor::class($jm->matkul_id) }} course-block px-3 py-2.5">
                                <p class="font-semibold">{{ $jm->matkul->name }}</p>
                                <p class="text-sm text-ink-soft">{{ $jm->jam_mulai->format('H.i') }}–{{ $jm->jam_selesai->format('H.i') }}, {{ $jm->kela->name }}, {{ $jm->kela->ruang }}</p>
                                <p class="text-sm text-ink-soft">{{ $jm->matkul->dosen->name ?? '' }}, {{ $jm->matkul->sks }} SKS</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        {{-- Detail table: lecturer, credits --}}
        <section class="sheet mt-6 hidden md:block" aria-labelledby="rincian">
            <div class="sheet-head"><h2 id="rincian" class="sheet-title">Rincian kelas</h2></div>
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Mata kuliah</th><th>Dosen</th><th>Hari dan jam</th><th>Kelas</th><th class="text-right">SKS</th></tr></thead>
                    <tbody>
                        @foreach ($jadwals as $j)
                            @php $jm = $j->jadwal_matkul; @endphp
                            <tr class="{{ CourseColor::class($jm->matkul_id) }}">
                                <td><span class="flex items-center gap-2 font-medium"><span class="course-dot"></span>{{ $jm->matkul->name }}</span><span class="code pl-5 text-sm text-ink-faint">{{ $jm->matkul->kode_mk }}</span></td>
                                <td>{{ $jm->matkul->dosen->name ?? '-' }}</td>
                                <td class="">{{ $jm->hari }}, {{ $jm->jam_mulai->format('H.i') }}–{{ $jm->jam_selesai->format('H.i') }}</td>
                                <td>{{ $jm->kela->name }}, {{ $jm->kela->ruang }}</td>
                                <td class="text-right">{{ $jm->matkul->sks }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-app-layout>
