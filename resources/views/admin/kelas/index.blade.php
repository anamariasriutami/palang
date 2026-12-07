<x-app-layout>
    <x-slot name="title">Kelas & ruang</x-slot>
    <x-slot name="subtitle">Kapasitas kelas membatasi jumlah mahasiswa yang ditempatkan saat KRS divalidasi.</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.kelas.create') }}" class="btn-primary">Tambah kelas</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.kelas.index'), 'placeholder' => 'Cari kelas atau ruang', 'total' => $kelas->total()])
        @if ($kelas->isEmpty())
            <x-empty title="Belum ada kelas" icon="door" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Kelas</th><th>Ruang</th><th class="text-right">Kapasitas</th><th class="text-right">Dipakai jadwal</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($kelas as $k)
                            <tr>
                                <td class="font-medium">{{ $k->name }}</td>
                                <td class="text-ink-soft">{{ $k->ruang }}</td>
                                <td class="text-right"><span class="figure text-lg">{{ $k->kapasitas }}</span> <span class="text-xs text-ink-faint">kursi</span></td>
                                <td class="text-right">{{ $k->jadwal_matkuls_count }}</td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.kelas.edit', $k), 'destroy' => route('admin.kelas.destroy', $k), 'label' => $k->name])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($kelas->hasPages())<div class="border-t border-rule px-5 py-3">{{ $kelas->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
