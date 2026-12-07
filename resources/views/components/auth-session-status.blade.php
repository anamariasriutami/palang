@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'notice-ok']) }}>{{ $status }}</div>
@endif
