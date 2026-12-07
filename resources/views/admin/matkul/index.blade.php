<x-app-layout>
    <x-slot name="title">Mata kuliah</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.matkul.create') }}" class="btn-primary">Tambah mata kuliah</a></x-slot>

    <section class="sheet">
        @include('partials.admin-index-head', ['action' => route('admin.matkul.index'), 'placeholder' => 'Cari kode, nama, prodi, atau dosen', 'total' => $matkul->total()])
        @if ($matkul->isEmpty())
            <x-empty title="Belum ada mata kuliah" icon="book" />
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Mata kuliah</th><th class="text-right">SKS</th><th class="text-right">Semester</th><th>Program studi</th><th>Pengampu</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($matkul as $mk)
                            <tr class="{{ \App\Support\CourseColor::class($mk->id) }}">
                                <td><p class="flex items-center gap-2 font-medium"><span class="course-dot"></span>{{ $mk->name }}</p><p class="code pl-5 text-sm text-ink-faint">{{ $mk->kode_mk }}</p></td>
                                <td class="text-right"><span class="figure text-lg">{{ $mk->sks }}</span></td>
                                <td class="text-right">{{ $mk->semester }}</td>
                                <td class="text-ink-soft">{{ $mk->prodi->name ?? '-' }}</td>
                                <td class="text-ink-soft">{{ $mk->dosen->name ?? '-' }}</td>
                                <td>@include('partials.row-actions', ['edit' => route('admin.matkul.edit', $mk), 'destroy' => route('admin.matkul.destroy', $mk), 'label' => $mk->name])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($matkul->hasPages())<div class="border-t border-rule px-5 py-3">{{ $matkul->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
