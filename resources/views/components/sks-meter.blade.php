@props([
    'items' => [],   // [['id' => matkul_id, 'name' => ..., 'sks' => int, 'draft' => bool]]
    'max' => 24,
    'label' => null,
])
@php
    $cells = [];
    foreach ($items as $item) {
        for ($k = 0; $k < (int) $item['sks']; $k++) {
            $cells[] = $item;
        }
    }
    $used = count($cells);
    $unknown = (int) $max === 0;
    $total = max($max, $used);
@endphp
{{-- One cell per SKS. Filled cells take the colour of the course that uses them. --}}
<div {{ $attributes }}>
    <div class="mb-2 flex items-baseline justify-between gap-3">
        <span class="font-bold">{{ $label ?? 'Pemakaian SKS' }}</span>
        @if ($unknown)
            <span class="text-ink-soft">Belum ditentukan</span>
        @else
            <span><span class="figure text-2xl">{{ $used }}</span> <span class="text-ink-soft">dari {{ $max }} SKS</span></span>
        @endif
    </div>
    @unless ($unknown)
    <div class="meter" style="--meter-max: {{ $total }}" role="img" aria-label="{{ $used }} dari {{ $max }} SKS terpakai">
        @for ($i = 0; $i < $total; $i++)
            @php $cell = $cells[$i] ?? null; @endphp
            <span @class([
                    'meter-cell',
                    \App\Support\CourseColor::class($cell['id'] ?? null) => $cell,
                    'is-filled' => $cell && empty($cell['draft']),
                    'is-draft' => $cell && !empty($cell['draft']),
                    '!border-no' => $i >= $max,
                ])
                style="--i: {{ $i }}" @if ($cell) title="{{ $cell['name'] }}" @endif></span>
        @endfor
    </div>
    @endunless
    @if (count($items))
        <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-sm text-ink-soft">
            @foreach ($items as $item)
                <li class="{{ \App\Support\CourseColor::class($item['id']) }} inline-flex items-center gap-1.5">
                    <span class="course-dot"></span>{{ $item['name'] }} <span class="text-ink-faint">{{ $item['sks'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
