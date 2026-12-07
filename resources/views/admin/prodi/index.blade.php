<x-app-layout>
    <x-slot name="title">Program studi</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.prodi.create') }}" class="btn-primary">Tambah program studi</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.prodi.index'), 'placeholder' => 'Cari program studi', 'total' => $prodi->total()])
        @if ($prodi->isEmpty())
            <x-empty title="Belum ada program studi" icon="layers" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Program studi</th><th>Fakultas</th><th>Mahasiswa</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($prodi as $p)
                            <tr>
                                <td class="font-medium">{{ $p->name }}</td>
                                <td class="text-ink-soft">{{ $p->fakulta->name ?? '-' }}</td>
                                <td>{{ $p->mahasiswas_count }}</td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.prodi.edit', $p), 'destroy' => route('admin.prodi.destroy', $p), 'label' => $p->name])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($prodi->hasPages())<div class="border-t border-rule px-5 py-3">{{ $prodi->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
