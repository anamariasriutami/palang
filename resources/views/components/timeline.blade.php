@props(['items', 'empty' => 'Belum ada kejadian.'])
{{-- Riwayat kejadian, seperti timeline issue/pull request (Primer Timeline). --}}
@php
    use App\Models\Riwayat;
@endphp
@if ($items->isEmpty())
    <p {{ $attributes->merge(['class' => 'text-ink-soft']) }}>{{ $empty }}</p>
@else
    <ol {{ $attributes->merge(['class' => 'relative']) }} role="list">
        @foreach ($items as $e)
            @php
                $d = $e->data ?? [];
                $actor = $e->user?->name ?? 'Sistem';
                $khsSem = $d['semester_khs'] ?? null;
                [$icon, $badge, $verb] = match ($e->kejadian) {
                    Riwayat::KRS_DIAJUKAN => ['send', 'bg-ink text-white', 'mengajukan KRS'],
                    Riwayat::KRS_DITARIK => ['minus', 'bg-paper text-ink', 'menarik mata kuliah dari KRS'],
                    Riwayat::KRS_DISETUJUI => ['check', 'bg-ok text-white', 'menyetujui KRS'],
                    Riwayat::KRS_DITOLAK => ['x', 'bg-no text-white', 'menolak KRS'],
                    Riwayat::KHS_DIUNGGAH => ['upload', 'bg-paper text-ink', 'mengunggah KHS'],
                    Riwayat::KHS_DIVERIFIKASI => ['check', 'bg-ok text-white', 'memverifikasi KHS'.($khsSem ? ' semester '.$khsSem : '')],
                    Riwayat::KHS_DITOLAK => ['x', 'bg-no text-white', 'menolak KHS'.($khsSem ? ' semester '.$khsSem : '')],
                    default => ['circle', 'bg-paper text-ink', $e->kejadian],
                };
            @endphp
            <li class="relative flex gap-4 pb-5 last:pb-0">
                @unless ($loop->last)
                    <span class="absolute left-[13px] top-7 h-[calc(100%-1.75rem)] w-0.5 bg-rule" aria-hidden="true"></span>
                @endunless
                <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center border-2 border-sheet {{ $badge }}"><x-icon :name="$icon" :size="14" stroke="3" /></span>
                <div class="min-w-0 pt-0.5">
                    <p><span class="font-bold">{{ $actor }}</span> {{ $verb }}
                        <time class="text-sm text-ink-faint" datetime="{{ $e->created_at->toIso8601String() }}">· {{ $e->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</time>
                    </p>
                    @if (!empty($d['matkul']))
                        <p class="text-sm text-ink-soft">{{ implode(', ', $d['matkul']) }}@isset($d['sks']) · {{ $d['sks'] }} SKS @endisset</p>
                    @endif
                    @if (isset($d['ips']) && $e->kejadian === Riwayat::KHS_DIUNGGAH)
                        <p class="text-sm text-ink-soft">IPS yang diisi {{ number_format($d['ips'], 2) }}@if (!empty($d['ips_ocr'])), terbaca OCR {{ number_format($d['ips_ocr'], 2) }}@endif</p>
                    @endif
                    @if (!empty($d['ditempatkan']))
                        <p class="text-sm text-ink-soft">Dapat kelas: {{ implode('; ', $d['ditempatkan']) }}</p>
                    @endif
                    @if (!empty($d['belum_dapat_kelas']))
                        <p class="text-sm font-bold text-no">Belum dapat kelas: {{ implode(', ', $d['belum_dapat_kelas']) }}</p>
                    @endif
                    @if ($e->keterangan)
                        <blockquote class="mt-2 border-l-4 border-rule-strong bg-paper px-3 py-2 text-ink">{{ $e->keterangan }}</blockquote>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
