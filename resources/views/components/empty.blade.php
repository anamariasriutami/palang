@props(['title', 'icon' => 'plan'])
<div {{ $attributes->merge(['class' => 'px-5 py-8']) }}>
    <p class="text-lg font-bold text-ink">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-xl text-ink-soft">{{ $slot }}</div>
    @endif
</div>
