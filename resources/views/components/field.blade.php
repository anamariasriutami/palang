@props(['label', 'for' => null, 'name' => null, 'hint' => null])
{{-- Label + control (slot) + hint + validation error for $name --}}
<div {{ $attributes }}>
    <label @if ($for) for="{{ $for }}" @endif class="field-label">{{ $label }}</label>
    @if ($hint)
        <p class="field-hint -mt-0.5 mb-2">{{ $hint }}</p>
    @endif
    {{ $slot }}
    @if ($name)
        @error($name)
            <p class="field-error">{{ $message }}</p>
        @enderror
    @endif
</div>
