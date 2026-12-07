<x-app-layout>
    <x-slot name="title">Jadwal kuliah</x-slot>
    <x-slot name="subtitle">Kelas yang bisa dipilih sistem saat menempatkan mahasiswa. Ruang yang sama tidak bisa dipakai dua jadwal di jam yang tumpang tindih.</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.jadwal_matkul.create') }}" class="btn-primary">Tambah jadwal</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.jadwal_matkul.index'), 'placeholder' => 'Cari mata kuliah, kelas, atau hari', 'total' => $jadwals->total()])
        @if ($jadwals->isEmpty())
            <x-empty title="Belum ada jadwal" icon="calendar">Tanpa jadwal, KRS mahasiswa tidak bisa ditempatkan ke kelas.</x-empty>
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Hari dan jam</th><th>Mata kuliah</th><th>Kelas</th><th>Periode</th><th class="text-right">Peserta</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($jadwals as $j)
                            @php $cap = $j->kela->kapasitas ?? 0; @endphp
                            <tr class="{{ \App\Support\CourseColor::class($j->matkul_id) }}">
                                <td class="whitespace-nowrap"><p class="font-medium">{{ $j->hari }}</p><p class="text-xs text-ink-faint">{{ $j->jam_mulai->format('H.i') }}–{{ $j->jam_selesai->format('H.i') }}</p></td>
                                <td><span class="flex items-center gap-2"><span class="course-dot"></span>{{ $j->matkul->name ?? '-' }}</span></td>
                                <td class="text-ink-soft">{{ $j->kela->name ?? '-' }}<span class="block text-xs text-ink-faint">{{ $j->kela->ruang ?? '' }}</span></td>
                                <td class="whitespace-nowrap text-ink-soft">{{ $j->tahun_akademik }}/{{ $j->tahun_akademik + 1 }}<span class="block text-xs text-ink-faint">semester {{ $j->semester }}</span></td>
                                <td class="text-right {{ $cap && $j->jadwal_kuliahs_count >= $cap ? 'font-semibold text-no' : '' }}">{{ $j->jadwal_kuliahs_count }}/{{ $cap }}</td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.jadwal_matkul.edit', $j), 'destroy' => route('admin.jadwal_matkul.destroy', $j), 'label' => 'jadwal '.($j->matkul->name ?? ''), 'warning' => 'Jadwal yang sudah berisi mahasiswa tidak dapat dihapus.'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($jadwals->hasPages())<div class="border-t border-rule px-5 py-3">{{ $jadwals->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
