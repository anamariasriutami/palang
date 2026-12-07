@props(['review', 'title' => 'Pemeriksaan otomatis', 'note' => null])
{{--
    Panel pemeriksaan, seperti "checks" pada pull request GitHub.
    ok = true (lolos), false (gagal), null (belum berlaku).
--}}
@php
    $checks = $review['checks'];
    $failed = $review['failed'];
    $applicable = collect($checks)->filter(fn ($c) => $c['ok'] !== null)->count();
    [$headIcon, $headClass, $headline] = match (true) {
        $failed > 0 => ['x', 'bg-no text-white', $failed.' dari '.$applicable.' pemeriksaan belum lolos'],
        $applicable === 0 => ['circle', 'bg-paper text-ink-soft', 'Belum ada yang bisa diperiksa'],
        default => ['check', 'bg-ok text-white', 'Semua pemeriksaan lolos'],
    };
@endphp
<section {{ $attributes->merge(['class' => 'sheet']) }} aria-label="{{ $title }}">
    <div class="flex items-center gap-3 border-b border-rule px-5 py-3.5">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center {{ $headClass }}"><x-icon :name="$headIcon" :size="16" stroke="3" /></span>
        <div class="min-w-0">
            <p class="font-bold">{{ $headline }}</p>
            <p class="text-sm text-ink-soft">{{ $title }}{{ $note ? ' · '.$note : '' }}</p>
        </div>
    </div>
    <ul>
        @foreach ($checks as $c)
            <li class="flex gap-3 border-b border-rule px-5 py-3 last:border-b-0">
                @if ($c['ok'] === true)
                    <x-icon name="check" class="mt-0.5 text-ok" stroke="3" />
                    <span class="sr-only">Lolos:</span>
                @elseif ($c['ok'] === false)
                    <x-icon name="x" class="mt-0.5 text-no" stroke="3" />
                    <span class="sr-only">Belum lolos:</span>
                @else
                    <x-icon name="minus" class="mt-0.5 text-ink-faint" stroke="3" />
                    <span class="sr-only">Belum berlaku:</span>
                @endif
                <div class="min-w-0">
                    <p class="font-bold {{ $c['ok'] === null ? 'text-ink-soft' : '' }}">{{ $c['title'] }}</p>
                    <p class="text-sm text-ink-soft">{{ $c['detail'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</section>
