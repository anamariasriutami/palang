@props(['size' => 32, 'wordmark' => true, 'tone' => 'ink'])
{{--
    Palang: palang pintu. Tiang + lengan bergaris kuning-hitam.
    Lengan sedikit terangkat: rencana studi yang lolos semua pemeriksaan.
--}}
@php
    $post = $tone === 'light' ? '#FFFFFF' : '#0B0C0C';
    $id = 'plg'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
        <defs>
            <pattern id="{{ $id }}" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                <rect width="6" height="6" fill="#FFD100"/>
                <rect width="3" height="6" fill="#0B0C0C"/>
            </pattern>
        </defs>
        <rect x="3" y="12" width="5" height="17" fill="{{ $post }}"/>
        <rect x="1" y="27" width="9" height="3" fill="{{ $post }}"/>
        <g transform="rotate(-14 5.5 14.5)">
            <rect x="5" y="11.5" width="26" height="6" fill="url(#{{ $id }})" stroke="{{ $post }}" stroke-width="1"/>
        </g>
        <circle cx="5.5" cy="14.5" r="2.2" fill="{{ $post }}"/>
    </svg>
    @if ($wordmark)
        <span class="text-xl font-bold tracking-tight {{ $tone === 'light' ? 'text-white' : 'text-ink' }}">Palang</span>
    @endif
</span>
