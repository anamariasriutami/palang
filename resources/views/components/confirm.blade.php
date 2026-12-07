@props([
    'action',
    'method' => 'POST',
    'title',
    'message' => null,
    'confirm' => 'Ya, lanjutkan',
    'variant' => 'primary',
    'triggerClass' => 'btn-secondary',
    'triggerLabel' => null,
    'disabled' => false,
])
{{-- A trigger button that opens a native <dialog>; the form submits only after confirmation. --}}
<div x-data class="contents">
    <button type="button" class="{{ $triggerClass }}" @click="$refs.dlg.showModal()" @disabled($disabled) {{ $attributes->only(['aria-label', 'title']) }}>
        {{ $trigger ?? $triggerLabel }}
    </button>
    <dialog x-ref="dlg" class="w-[min(32rem,calc(100vw-2rem))] border-[3px] border-ink bg-sheet p-0 text-ink backdrop:bg-ink/50">
        <form method="POST" action="{{ $action }}" class="px-6 pb-5 pt-6">
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
            <h2 class="text-xl font-bold">{{ $title }}</h2>
            @if ($message)
                <p class="mt-2 text-ink-soft">{{ $message }}</p>
            @endif
            {{ $slot }}
            <div class="mt-7 flex flex-wrap items-center gap-4">
                <button type="submit" class="{{ $variant === 'danger' ? 'btn-danger' : 'btn-primary' }}">{{ $confirm }}</button>
                <button type="button" class="btn-quiet" @click="$refs.dlg.close()">Batal</button>
            </div>
        </form>
    </dialog>
</div>
