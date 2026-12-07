{{-- Shared head for admin list pages: search + count --}}
<div class="sheet-head">
    @include('partials.search', ['action' => $action, 'placeholder' => $placeholder])
    <span class="text-ink-soft"><span class="font-bold text-ink">{{ $total }}</span> data</span>
</div>
