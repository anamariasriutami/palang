{{-- Search box used on list pages. Keeps other query params (e.g. filter). --}}
<form method="GET" action="{{ $action }}" class="flex w-full max-w-sm items-center gap-2" role="search">
    @foreach (request()->except(['search', 'page']) as $key => $value)
        @if (is_string($value))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach
    <label for="search" class="sr-only">{{ $placeholder }}</label>
    <div class="relative flex-1">
                <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" class="input py-1.5">
    </div>
    <button type="submit" class="btn-secondary">Cari</button>
</form>
