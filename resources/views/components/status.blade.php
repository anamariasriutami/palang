@props(['value'])
{{-- Label status dengan ikon (StateLabel). Warna hanya untuk status. --}}
@php
    [$class, $label, $icon] = match ($value) {
        'aktif' => ['stamp-ok', 'Aktif', 'check'],
        'valid' => ['stamp-ok', 'Terverifikasi', 'check'],
        'pending' => ['stamp-wait', 'Menunggu', 'clock'],
        'ditolak' => ['stamp-no', 'Ditolak', 'x'],
        'invalid' => ['stamp-no', 'Ditolak', 'x'],
        'draft' => ['stamp-neutral', 'Draf', 'edit'],
        'nonaktif' => ['stamp-neutral', 'Nonaktif', 'x'],
        default => ['stamp-neutral', ucfirst((string) $value), 'info'],
    };
@endphp
<span {{ $attributes->merge(['class' => $class]) }}><x-icon :name="$icon" :size="14" stroke="2.6" />{{ $label }}</span>
