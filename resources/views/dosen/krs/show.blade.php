@php
    use App\Services\KrsReview;
    use App\Services\ScheduleAllocator;
    use App\Support\CourseColor;

    $meter = $krs->whereIn('status', ['aktif', 'pending'])->map(fn ($k) => [
        'id' => $k->matkul_id, 'name' => $k->matkul->name ?? '-', 'sks' => $k->matkul->sks ?? 0, 'draft' => $k->status === 'pending',
    ])->values()->all();
    $pendingCount = $krs->where('status', 'pending')->count();
    $willFail = collect($review['placement'])->reject(fn ($p) => $p['alasan'] === ScheduleAllocator::OK)->count();

    [$planClass, $planLabel, $planIcon] = match (true) {
        $hasPending => ['stamp-wait', 'Menunggu keputusan Anda', 'clock'],
        $krs->where('status', 'aktif')->isNotEmpty() => ['stamp-ok', 'Disetujui', 'check'],
        $krs->isNotEmpty() => ['stamp-no', 'Ditolak', 'x'],
        default => ['stamp-neutral', 'Belum diajukan', 'minus'],
    };
@endphp

<x-app-layout>
    <x-slot name="back">
        <a href="{{ route('dosen.krs.index') }}" class="link inline-flex items-center gap-1"><x-icon name="chevron-left" :size="16" />Kembali ke daftar KRS</a>
    </x-slot>
    <x-slot name="caption">Pengajuan KRS · Semester {{ $semester }} · {{ $tahunAkademik }}/{{ $tahunAkademik + 1 }}</x-slot>
    <x-slot name="title">{{ $mahasiswa->user->name ?? '-' }}</x-slot>
    <x-slot name="subtitle">
        <span class="flex flex-wrap items-center gap-3 text-base">
            <span class="{{ $planClass }}"><x-icon :name="$planIcon" :size="14" stroke="2.6" />{{ $planLabel }}</span>
            <span class="text-ink-soft">NIM <span class="code">{{ $mahasiswa->nim }}</span></span>
            <span class="code text-ink-soft">{{ $nomor }}</span>
        </span>
    </x-slot>

    @if ($krs->isEmpty())
        <p class="text-lg text-ink-soft">Mahasiswa ini belum mengirim rencana studi untuk periode berjalan.</p>
    @else
        <div class="grid grid-cols-1 gap-x-10 gap-y-10 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
            <div class="space-y-12">
                <section aria-labelledby="matkul">
                    <h2 id="matkul" class="text-xl font-bold">Mata kuliah diajukan</h2>
                    <p class="mt-1 text-ink-soft">Kolom "Jika disetujui" adalah simulasi penempatan kelas saat ini. Belum ada yang disimpan.</p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="ruled">
                            <thead><tr><th>Kode</th><th>Mata kuliah</th><th class="text-right">SKS</th><th>Status</th><th>Jika disetujui</th></tr></thead>
                            <tbody>
                                @foreach ($krs as $item)
                                    @php $p = $review['placement'][$item->matkul_id] ?? null; @endphp
                                    <tr class="{{ CourseColor::class($item->matkul_id) }}">
                                        <td class="code whitespace-nowrap text-ink-soft">{{ $item->matkul->kode_mk ?? '-' }}</td>
                                        <td><span class="flex items-center gap-2 font-bold"><span class="course-dot"></span>{{ $item->matkul->name ?? '-' }}</span></td>
                                        <td class="text-right font-bold">{{ $item->matkul->sks ?? '-' }}</td>
                                        <td><x-status :value="$item->status" /></td>
                                        <td class="text-sm">
                                            @if ($item->status !== 'pending' || !$p)
                                                <span class="text-ink-faint">Tidak berlaku</span>
                                            @elseif ($p['jadwal'])
                                                <span class="flex items-start gap-1.5 text-ok"><x-icon name="check" :size="14" stroke="3" class="mt-1" />
                                                    <span class="whitespace-nowrap">{{ $p['jadwal']->kela->name }}<br><span class="text-ink-soft">{{ $p['jadwal']->hari }} <span class="code">{{ $p['jadwal']->jam_mulai->format('H.i') }}</span></span></span></span>
                                            @else
                                                <span class="flex items-start gap-1.5 font-bold text-no"><x-icon name="x" :size="14" stroke="3" class="mt-1" />{{ ucfirst(KrsReview::reasonLabel($p['alasan'])) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section aria-labelledby="riwayat">
                    <h2 id="riwayat" class="mb-4 text-xl font-bold">Riwayat</h2>
                    <x-timeline :items="$riwayat" empty="Belum ada kejadian tercatat di periode ini." />
                </section>
            </div>

            <aside class="space-y-8">
                <section class="border-t-4 border-ink pt-4">
                    <x-sks-meter :items="$meter" :max="max($review['max_sks'], $totalSks, 1)" label="SKS diajukan" />
                </section>

                <x-checks :review="$review" />

                @if ($hasPending)
                    <section class="border-[3px] border-ink p-5" aria-labelledby="keputusan">
                        <h2 id="keputusan" class="text-lg font-bold">Keputusan Anda</h2>
                        <p class="mt-1 text-ink-soft">
                            {{ $pendingCount }} mata kuliah menunggu.
                            @if ($willFail)
                                {{ $willFail }} di antaranya diperkirakan belum dapat kelas dan akan tetap menunggu.
                            @endif
                        </p>
                        <div class="mt-5 flex flex-wrap items-center gap-4">
                            <x-confirm :action="route('dosen.krs.approve', $mahasiswa->id)" method="PUT"
                                title="Setujui KRS?"
                                message="Sistem menempatkan mahasiswa ke kelas yang belum penuh dan tidak bentrok. Mata kuliah tanpa kelas yang cocok tetap menunggu."
                                confirm="Setujui" trigger-class="btn-primary">
                                <x-slot name="trigger">Setujui KRS</x-slot>
                            </x-confirm>
                            <x-confirm :action="route('dosen.krs.reject', $mahasiswa->id)" method="PUT"
                                title="Tolak KRS?"
                                message="{{ $pendingCount }} mata kuliah yang menunggu akan ditolak. Mata kuliah yang sudah aktif tidak berubah."
                                confirm="Tolak KRS" variant="danger" trigger-class="btn-quiet-danger">
                                <x-slot name="trigger">Tolak</x-slot>
                                <div class="mt-5">
                                    <label for="catatan" class="field-label">Catatan untuk mahasiswa <span class="font-normal text-ink-soft">(boleh dikosongkan)</span></label>
                                    <p class="field-hint -mt-0.5 mb-2">Tulis apa yang perlu diubah. Mahasiswa melihat catatan ini di halaman KRS.</p>
                                    <textarea id="catatan" name="catatan" rows="3" maxlength="1000" class="input"></textarea>
                                </div>
                            </x-confirm>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    @endif
</x-app-layout>
