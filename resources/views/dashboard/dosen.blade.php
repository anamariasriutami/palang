<x-app-layout>
    <x-slot name="caption">Dosen wali · {{ $advisees->count() }} mahasiswa bimbingan</x-slot>
    <x-slot name="title">Antrean perwalian</x-slot>

    {{-- Dua antrean kerja, angka besar dulu (apa yang harus saya kerjakan?) --}}
    <div class="grid grid-cols-1 gap-x-12 gap-y-10 md:grid-cols-2">
        <section aria-labelledby="krs-pending" class="border-t-4 border-ink pt-4">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="krs-pending" class="text-xl font-bold">KRS menunggu keputusan</h2>
                <span class="figure text-3xl">{{ $krsPending->count() }}</span>
            </div>
            @if ($krsPending->isEmpty())
                <p class="mt-2 text-ink-soft">Tidak ada. Semua KRS mahasiswa bimbingan sudah diproses.</p>
            @else
                <ul class="mt-3 border-t border-rule">
                    @foreach ($krsPending as $row)
                        <li class="flex items-center justify-between gap-3 border-b border-rule py-3">
                            <span class="min-w-0">
                                <a href="{{ route('dosen.krs.show', $row->mahasiswa_id) }}" class="link font-bold">{{ $row->mahasiswa->user->name ?? '-' }}</a>
                                <span class="block text-sm text-ink-soft"><span class="code">{{ $row->mahasiswa->nim }}</span> · {{ $row->jumlah }} mata kuliah · diajukan {{ \Illuminate\Support\Carbon::parse($row->sejak)->locale('id')->diffForHumans() }}</span>
                            </span>
                            <span class="stamp-wait"><x-icon name="clock" :size="14" stroke="2.6" />Menunggu</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="khs-pending" class="border-t-4 border-ink pt-4">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="khs-pending" class="text-xl font-bold">KHS menunggu verifikasi</h2>
                <span class="figure text-3xl">{{ $khsPending->count() }}</span>
            </div>
            @if ($khsPending->isEmpty())
                <p class="mt-2 text-ink-soft">Tidak ada KHS baru yang perlu diperiksa.</p>
            @else
                <ul class="mt-3 border-t border-rule">
                    @foreach ($khsPending as $kh)
                        <li class="flex items-center justify-between gap-3 border-b border-rule py-3">
                            <span class="min-w-0">
                                <a href="{{ route('dosen.khs.show', $kh) }}" class="link font-bold">{{ $kh->mahasiswa->user->name ?? '-' }}</a>
                                <span class="block text-sm text-ink-soft">KHS semester {{ $kh->semester }} · IPS <span class="code">{{ number_format($kh->ips, 2) }}</span></span>
                            </span>
                            <span class="stamp-wait"><x-icon name="clock" :size="14" stroke="2.6" />Menunggu</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="mt-14" aria-labelledby="bimbingan">
        <h2 id="bimbingan" class="text-xl font-bold">Mahasiswa bimbingan</h2>
        @if ($advisees->isEmpty())
            <p class="mt-2 text-ink-soft">Belum ada mahasiswa bimbingan.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>NIM</th><th>Nama</th><th>Angkatan</th><th class="text-right"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($advisees as $m)
                            <tr>
                                <td class="code">{{ $m->nim }}</td>
                                <td class="font-bold">{{ $m->user->name ?? '-' }}</td>
                                <td>{{ $m->angkatan }}</td>
                                <td class="text-right"><a href="{{ route('dosen.krs.show', $m->id) }}" class="link">Buka KRS<span class="sr-only"> {{ $m->user->name ?? '' }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-app-layout>
