<x-app-layout>
    <x-slot name="title">Dosen</x-slot>
    <x-slot name="subtitle">Setiap dosen punya akun login. Dosen bisa menjadi dosen wali dan pengampu mata kuliah.</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.dosen.create') }}" class="btn-primary">Tambah dosen</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.dosen.index'), 'placeholder' => 'Cari nama atau NIP', 'total' => $dosen->total()])
        @if ($dosen->isEmpty())
            <x-empty title="Belum ada dosen" icon="teacher" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Dosen</th><th>NIP</th><th>Program studi</th><th>Akun</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($dosen as $d)
                            <tr>
                                <td><p class="font-medium">{{ $d->name }}</p><p class="text-xs text-ink-faint">{{ $d->user->email ?? '-' }}</p></td>
                                <td>{{ $d->nip }}</td>
                                <td class="text-ink-soft">{{ $d->prodi->name ?? '-' }}</td>
                                <td><x-status :value="$d->user->status ?? 'nonaktif'" /></td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.dosen.edit', $d), 'destroy' => route('admin.dosen.destroy', $d), 'label' => $d->name, 'warning' => 'Dosen yang masih menjadi dosen wali atau pengampu tidak dapat dihapus. Nonaktifkan akunnya lewat Ubah.'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($dosen->hasPages())<div class="border-t border-rule px-5 py-3">{{ $dosen->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
