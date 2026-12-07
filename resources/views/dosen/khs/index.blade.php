@php
    $tabs = ['pending' => 'Menunggu', 'valid' => 'Terverifikasi', 'invalid' => 'Ditolak', 'semua' => 'Semua'];
    $current = $status ?? 'semua';
@endphp
<x-app-layout>
    <x-slot name="title">Verifikasi KHS</x-slot>
    <x-slot name="subtitle">Cocokkan IP semester yang ditulis mahasiswa dengan file KHS-nya. Hasilnya menentukan batas SKS mereka.</x-slot>

    <section class="sheet">
        <div class="sheet-head">
            <nav class="-mb-3 flex flex-wrap gap-5" aria-label="Filter status">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('dosen.khs.index', array_filter(['status' => $key, 'search' => $search])) }}"
                        @class(['nav-tab py-2', 'is-active' => $current === $key])
                        @if ($current === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @include('partials.search', ['action' => route('dosen.khs.index'), 'placeholder' => 'Cari nama atau NIM'])
        </div>

        @if ($khs->isEmpty())
            <x-empty title="Tidak ada KHS di sini" icon="report">
                {{ $current === 'pending' ? 'Semua KHS mahasiswa bimbingan sudah diperiksa.' : 'Coba filter lain atau kata kunci berbeda.' }}
            </x-empty>
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead><tr><th>Mahasiswa</th><th>KHS</th><th class="text-right">IPS ditulis</th><th class="text-right">Terbaca OCR</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($khs as $row)
                            @php $match = $row->ips_ocr !== null ? abs($row->ips - $row->ips_ocr) <= config('akademik.ocr_tolerance') + 1e-9 : null; @endphp
                            <tr>
                                <td>
                                    <p class="font-semibold">{{ $row->mahasiswa->user->name ?? '-' }}</p>
                                    <p class="text-xs text-ink-faint">{{ $row->mahasiswa->nim ?? '' }}</p>
                                </td>
                                <td class="text-sm">Semester {{ $row->semester }}<span class="block text-xs text-ink-faint">{{ $row->tahun_akademik }}/{{ $row->tahun_akademik + 1 }}</span></td>
                                <td class="text-right"><span class="figure text-lg">{{ number_format($row->ips, 2) }}</span></td>
                                <td class="text-right">
                                    @if ($match === null)
                                        <span class="text-ink-faint">tidak terbaca</span>
                                    @else
                                        <span class="{{ $match ? 'text-ok' : 'text-no' }}">{{ number_format($row->ips_ocr, 2) }}</span>
                                    @endif
                                </td>
                                <td><x-status :value="$row->status_verifikasi" /></td>
                                <td class="text-right">
                                    <a href="{{ route('dosen.khs.show', $row) }}" class="{{ $row->status_verifikasi === 'pending' ? 'btn-primary' : 'btn-secondary' }}">
                                        {{ $row->status_verifikasi === 'pending' ? 'Periksa' : 'Lihat' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($khs->hasPages())
                <div class="border-t border-rule px-5 py-3">{{ $khs->links() }}</div>
            @endif
        @endif
    </section>
</x-app-layout>
