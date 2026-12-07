<x-app-layout>
    <x-slot name="title">Hasil studi</x-slot>
    <x-slot name="subtitle">KHS yang Anda unggah diperiksa dosen wali. IPS pada KHS semester lalu menentukan batas SKS semester ini.</x-slot>
    <x-slot name="actions">
        @if ($canUpload)
            <a href="{{ route('mahasiswa.khs.create') }}" class="btn-primary">
                {{ $currentKhs ? 'Unggah ulang KHS' : 'Unggah KHS' }} semester {{ $semester }}
            </a>
        @endif
    </x-slot>

    @if ($semester === null)
        <div class="notice-info mb-6">Anda di semester 1, jadi belum ada KHS yang perlu diunggah.</div>
    @elseif ($currentKhs && $currentKhs->status_verifikasi === 'invalid')
        <div class="notice-no mb-6">
            <p class="font-semibold">KHS semester {{ $semester }} ditolak dosen wali.</p>
            @if ($currentKhs->alasan_penolakan)
                <p>Catatan: {{ $currentKhs->alasan_penolakan }}</p>
            @endif
        </div>
    @endif

    <section class="sheet">
        @if ($khs->isEmpty())
            <x-empty title="Belum ada KHS" icon="report">KHS yang Anda unggah akan tercatat di sini beserta status verifikasinya.</x-empty>
        @else
            <div class="relative overflow-x-auto">
                <table class="ruled">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th class="text-right">IPS Anda</th>
                            <th class="text-right">Terbaca OCR</th>
                            <th>Status</th>
                            <th><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($khs as $row)
                            <tr>
                                <td>
                                    <p class="font-medium">Semester {{ $row->semester }}</p>
                                    <p class="text-xs text-ink-faint">{{ $row->tahun_akademik }}/{{ $row->tahun_akademik + 1 }}</p>
                                </td>
                                <td class="text-right"><span class="figure text-lg">{{ number_format($row->ips, 2) }}</span></td>
                                <td class="text-right text-ink-soft">{{ $row->ips_ocr !== null ? number_format($row->ips_ocr, 2) : 'tidak terbaca' }}</td>
                                <td>
                                    <x-status :value="$row->status_verifikasi" />
                                    @if ($row->status_verifikasi === 'invalid' && $row->alasan_penolakan)
                                        <p class="mt-1 max-w-xs text-xs text-no">{{ $row->alasan_penolakan }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($row->khs_file)
                                        <a href="{{ route('mahasiswa.khs.file', $row) }}" target="_blank" rel="noopener" class="link mr-4">Lihat file</a>
                                    @endif
                                    @can('delete', $row)
                                        <x-confirm :action="route('mahasiswa.khs.destroy', $row)" method="DELETE"
                                            title="Hapus KHS semester {{ $row->semester }}?"
                                            message="File dan data KHS ini dihapus. Anda bisa mengunggah ulang setelahnya."
                                            confirm="Hapus" variant="danger" trigger-class="btn-quiet-danger" aria-label="Hapus KHS semester {{ $row->semester }}">
                                            <x-slot name="trigger">Hapus</x-slot>
                                        </x-confirm>
                                    @endcan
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
