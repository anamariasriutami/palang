<x-app-layout>
    <x-slot name="title">Mahasiswa</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.mahasiswa.create') }}" class="btn-primary">Tambah mahasiswa</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.mahasiswa.index'), 'placeholder' => 'Cari nama, email, NIM, atau prodi', 'total' => $mahasiswa->total()])
        @if ($mahasiswa->isEmpty())
            <x-empty title="Belum ada mahasiswa" icon="users" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Mahasiswa</th><th>NIM</th><th>Program studi</th><th>Dosen wali</th><th>Angkatan</th><th>Akun</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($mahasiswa as $m)
                            <tr>
                                <td><p class="font-medium">{{ $m->user->name ?? '-' }}</p><p class="text-xs text-ink-faint">{{ $m->user->email ?? '' }}</p></td>
                                <td>{{ $m->nim }}</td>
                                <td class="text-ink-soft">{{ $m->prodi->name ?? '-' }}</td>
                                <td class="text-ink-soft">{{ $m->dosen->name ?? '-' }}</td>
                                <td>{{ $m->angkatan }}</td>
                                <td><x-status :value="$m->user->status ?? 'nonaktif'" /></td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.mahasiswa.edit', $m), 'destroy' => route('admin.mahasiswa.destroy', $m), 'label' => $m->user->name ?? 'mahasiswa', 'warning' => 'Mahasiswa yang sudah punya KRS/KHS tidak dapat dihapus. Nonaktifkan akunnya lewat Ubah.'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($mahasiswa->hasPages())<div class="border-t border-rule px-5 py-3">{{ $mahasiswa->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
