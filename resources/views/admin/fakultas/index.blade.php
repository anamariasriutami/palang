<x-app-layout>
    <x-slot name="title">Fakultas</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.fakultas.create') }}" class="btn-primary">Tambah fakultas</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.fakultas.index'), 'placeholder' => 'Cari nama fakultas', 'total' => $fakultas->total()])
        @if ($fakultas->isEmpty())
            <x-empty title="Belum ada fakultas" icon="building" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Nama fakultas</th><th>Program studi</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($fakultas as $f)
                            <tr>
                                <td class="font-medium">{{ $f->name }}</td>
                                <td>{{ $f->prodis_count }}</td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.fakultas.edit', $f), 'destroy' => route('admin.fakultas.destroy', $f), 'label' => $f->name])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($fakultas->hasPages())<div class="border-t border-rule px-5 py-3">{{ $fakultas->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
