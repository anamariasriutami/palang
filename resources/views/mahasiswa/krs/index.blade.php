@php
    use App\Models\Riwayat;
    use App\Support\CourseColor;

    $saved = $krs->whereIn('status', ['aktif', 'pending']);
    $rejected = $krs->where('status', 'ditolak');
    $remaining = max($maxSKS - $totalSKS, 0);
    $canEdit = $khsValid && !$hasFinalized;

    // Status rencana secara keseluruhan (seperti status pull request).
    [$planClass, $planLabel, $planIcon] = match (true) {
        $krs->where('status', 'pending')->isNotEmpty() => ['stamp-wait', 'Menunggu dosen wali', 'clock'],
        $krs->where('status', 'aktif')->isNotEmpty() => ['stamp-ok', 'Disetujui', 'check'],
        $rejected->isNotEmpty() && $tempKRS->isEmpty() => ['stamp-no', 'Ditolak, perlu diajukan ulang', 'x'],
        default => ['stamp-neutral', 'Draf', 'edit'],
    };

    $lastRejection = $riwayat->firstWhere('kejadian', Riwayat::KRS_DITOLAK);
    $showRejection = $lastRejection && $lastRejection->keterangan && $krs->where('status', 'pending')->isEmpty();

    // Meter SKS: disetujui = penuh, menunggu/draf = bergaris
    $meter = $saved->map(fn ($k) => ['id' => $k->matkul_id, 'name' => $k->matkul->name, 'sks' => $k->matkul->sks, 'draft' => $k->status !== 'aktif'])
        ->concat($tempKRS->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'sks' => $m->sks, 'draft' => true]))
        ->values()->all();
@endphp

<x-app-layout>
    <x-slot name="caption">Semester {{ $semester }} · {{ $tahunAkademik }}/{{ $tahunAkademik + 1 }}</x-slot>
    <x-slot name="title">Rencana studi (KRS)</x-slot>
    <x-slot name="subtitle">
        <span class="flex flex-wrap items-center gap-3 text-base">
            <span class="{{ $planClass }}"><x-icon :name="$planIcon" :size="14" stroke="2.6" />{{ $planLabel }}</span>
            <span class="code text-ink-soft" title="Nomor pengajuan">{{ $nomor }}</span>
        </span>
    </x-slot>

    {{-- Syarat KHS --}}
    @if (!$khsValid)
        <div class="{{ $hasCurrentKhs && $currentKhs->status_verifikasi === 'pending' ? 'notice-wait' : 'notice-no' }} mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-lg font-bold">Anda belum dapat mengisi KRS</p>
                <p>{{ $eligibilityReason }}</p>
                @if ($hasCurrentKhs && $currentKhs->alasan_penolakan)
                    <p class="mt-1">Catatan dosen wali: {{ $currentKhs->alasan_penolakan }}</p>
                @endif
            </div>
            @if (!$hasCurrentKhs || $currentKhs->status_verifikasi === 'invalid')
                <a href="{{ route('mahasiswa.khs.create') }}" class="btn-primary">Unggah KHS semester {{ $semester - 1 }}</a>
            @endif
        </div>
    @endif

    {{-- Catatan penolakan terakhir dari dosen wali --}}
    @if ($showRejection)
        <div class="notice-no mb-8">
            <p class="text-lg font-bold">{{ $lastRejection->user?->name ?? 'Dosen wali' }} menolak KRS</p>
            <p class="mt-1">“{{ $lastRejection->keterangan }}”</p>
            <p class="mt-2 text-ink-soft">Mata kuliah yang ditolak bisa dipilih lagi dari daftar di bawah, lalu kirim ulang.</p>
        </div>
    @endif

    <section class="mb-10 max-w-3xl">
        <x-sks-meter :items="$meter" :max="$maxSKS"
            :label="$khsValid ? ($isFirstSemester ? 'Batas semester pertama' : 'Batas dari IPS semester lalu ('.number_format($ips, 2).')') : 'Batas SKS'" />
        <p class="field-hint">Petak penuh = disetujui dosen wali. Petak bergaris = belum disetujui.{{ $khsValid ? ' Sisa '.$remaining.' SKS.' : '' }}</p>
    </section>

    <div class="grid grid-cols-1 gap-x-10 gap-y-10 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-start">
        {{-- Katalog --}}
        <section aria-labelledby="tersedia">
            <h2 id="tersedia" class="text-xl font-bold">Mata kuliah tersedia</h2>
            <p class="mt-1 text-ink-soft">Program studi {{ auth()->user()->mahasiswa->prodi->name ?? '' }}.</p>

            @if ($availableMatkul->isEmpty())
                <p class="mt-4 text-ink-soft">Semua mata kuliah program studi Anda sudah ada di rencana.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="ruled">
                        <thead><tr><th class="hidden sm:table-cell">Kode</th><th>Mata kuliah</th><th class="text-right">SKS</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($availableMatkul as $mk)
                                @php $fits = $mk->sks <= $remaining; @endphp
                                <tr class="{{ CourseColor::class($mk->id) }}">
                                    <td class="code hidden whitespace-nowrap text-ink-soft sm:table-cell">{{ $mk->kode_mk }}</td>
                                    <td>
                                        <span class="flex items-center gap-2 font-bold"><span class="course-dot"></span>{{ $mk->name }}</span>
                                        <span class="block pl-5 text-sm text-ink-soft">{{ $mk->dosen->name ?? 'Dosen belum ditentukan' }}</span>
                                    </td>
                                    <td class="text-right font-bold">{{ $mk->sks }}</td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('mahasiswa.krs.addTemp') }}">
                                            @csrf
                                            <input type="hidden" name="matkul_id" value="{{ $mk->id }}">
                                            <button type="submit" class="btn-secondary px-3 py-1 text-sm" @disabled(!$canEdit || !$fits)
                                                aria-label="Tambah {{ $mk->name }}"
                                                @if ($canEdit && !$fits) title="Melebihi sisa SKS" @endif>Tambah</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="space-y-10">
            {{-- Draf: pola "periksa sebelum kirim" --}}
            <section aria-labelledby="draf">
                <h2 id="draf" class="text-xl font-bold">Draf</h2>
                @if ($tempKRS->isEmpty())
                    <p class="mt-1 text-ink-soft">
                        {{ $hasFinalized ? 'KRS sudah dikirim. Draf baru bisa dibuat setelah dosen wali memprosesnya.' : 'Tambahkan mata kuliah dari daftar.' }}
                    </p>
                @else
                    <p class="mt-1 text-ink-soft">Periksa sebelum mengirim.</p>
                    <dl class="mt-3 border-t border-rule">
                        @foreach ($tempKRS as $mk)
                            <div class="{{ CourseColor::class($mk->id) }} flex items-center gap-3 border-b border-rule py-2.5">
                                <span class="course-dot"></span>
                                <dt class="min-w-0 flex-1 truncate">{{ $mk->name }}</dt>
                                <dd class="w-14 text-right">{{ $mk->sks }} SKS</dd>
                                <dd>
                                    <form method="POST" action="{{ route('mahasiswa.krs.removeTemp', $mk->id) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-quiet text-sm">Keluarkan<span class="sr-only"> {{ $mk->name }}</span></button>
                                    </form>
                                </dd>
                            </div>
                        @endforeach
                        <div class="flex justify-between py-2.5 font-bold">
                            <dt>Total draf</dt><dd>{{ $tempKRS->sum('sks') }} SKS</dd>
                        </div>
                    </dl>
                @endif
            </section>

            <div class="space-y-4">
            <x-checks :review="$review" note="dihitung ulang setiap halaman dibuka" />

            @if ($tempKRS->isNotEmpty())
                <div>
                <x-confirm :action="route('mahasiswa.krs.finalize')"
                    title="Kirim KRS ke dosen wali?"
                    message="Setelah dikirim, daftar ini tidak bisa diubah sampai dosen wali memprosesnya."
                    confirm="Kirim KRS" trigger-class="btn-primary w-full" :disabled="$review['failed'] > 0 && $review['checks'][0]['ok'] === false">
                    <x-slot name="trigger">Kirim KRS ke dosen wali</x-slot>
                </x-confirm>
                @if ($review['failed'] > 0 && $review['checks'][0]['ok'] !== false)
                    <p class="field-hint">Anda tetap bisa mengirim. Mata kuliah yang tidak mendapat kelas akan tetap menunggu setelah disetujui.</p>
                @endif
                </div>
            @endif
            </div>

            <section aria-labelledby="terkirim">
                <h2 id="terkirim" class="text-xl font-bold">Sudah dikirim</h2>
                @if ($krs->isEmpty())
                    <p class="mt-1 text-ink-soft">Belum ada KRS yang dikirim semester ini.</p>
                @else
                    <ul class="mt-3 border-t border-rule">
                        @foreach ($krs as $item)
                            <li class="{{ CourseColor::class($item->matkul_id) }} flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-rule py-2.5">
                                <span class="course-dot"></span>
                                <span @class(['min-w-0 flex-1', 'text-ink-faint line-through' => $item->status === 'ditolak'])>{{ $item->matkul->name }}
                                    <span class="text-sm text-ink-faint no-underline">· {{ $item->matkul->sks }} SKS</span></span>
                                <x-status :value="$item->status" />
                                @if ($item->status === 'pending')
                                    <x-confirm :action="route('mahasiswa.krs.destroy', $item)" method="DELETE"
                                        title="Tarik {{ $item->matkul->name }}?"
                                        message="Mata kuliah ini dikeluarkan dari KRS yang sedang menunggu dosen wali."
                                        confirm="Tarik" variant="danger" trigger-class="btn-quiet-danger text-sm" aria-label="Tarik {{ $item->matkul->name }}">
                                        <x-slot name="trigger">Tarik</x-slot>
                                    </x-confirm>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="riwayat">
                <h2 id="riwayat" class="mb-4 text-xl font-bold">Riwayat</h2>
                <x-timeline :items="$riwayat" empty="Belum ada kejadian di periode ini." />
            </section>
        </div>
    </div>
</x-app-layout>
