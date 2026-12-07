<x-app-layout>
    <x-slot name="title">Validasi KRS</x-slot>
    <x-slot name="subtitle">Rencana studi mahasiswa bimbingan Anda. Validasi otomatis menempatkan mahasiswa ke kelas yang belum penuh dan tidak bentrok.</x-slot>

    <section class="sheet">
        <div class="sheet-head">
            <nav class="-mb-3 flex gap-5" aria-label="Filter">
                @foreach (['menunggu' => 'Menunggu validasi', 'semua' => 'Semua mahasiswa'] as $key => $label)
                    <a href="{{ route('dosen.krs.index', array_filter(['filter' => $key, 'search' => $search])) }}"
                        @class(['nav-tab py-2', 'is-active' => $filter === $key])
                        @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @include('partials.search', ['action' => route('dosen.krs.index'), 'placeholder' => 'Cari nama atau NIM'])
        </div>

        @if ($mahasiswas->isEmpty())
            <x-empty :title="$filter === 'menunggu' ? 'Tidak ada KRS yang menunggu' : 'Tidak ada mahasiswa ditemukan'" icon="plan">
                @if ($filter === 'menunggu')
                    <a href="{{ route('dosen.krs.index', ['filter' => 'semua']) }}" class="font-semibold text-ink hover:underline">Lihat semua mahasiswa</a>
                @endif
            </x-empty>
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead>
                        <tr><th>Mahasiswa</th><th>Menunggu</th><th>Aktif</th><th>Ditolak</th><th><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($mahasiswas as $m)
                            <tr>
                                <td>
                                    <p class="font-semibold">{{ $m->user->name ?? '-' }}</p>
                                    <p class="text-xs text-ink-faint">{{ $m->nim }}</p>
                                </td>
                                <td>@if ($m->pending_count)<span class="stamp-wait">{{ $m->pending_count }} mata kuliah</span>@else<span class="text-ink-faint">0</span>@endif</td>
                                <td class="">{{ $m->aktif_count }}</td>
                                <td class="">{{ $m->ditolak_count }}</td>
                                <td class="text-right">
                                    <a href="{{ route('dosen.krs.show', $m->id) }}" class="{{ $m->pending_count ? 'btn-primary' : 'btn-secondary' }}">
                                        {{ $m->pending_count ? 'Periksa' : 'Lihat' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($mahasiswas->hasPages())
                <div class="border-t border-rule px-5 py-3">{{ $mahasiswas->links() }}</div>
            @endif
        @endif
    </section>
</x-app-layout>
