<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B0C0C">
    <title>{{ isset($title) ? strip_tags($title).' · Palang' : 'Palang' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:block focus:bg-palang focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lewati ke konten</a>

    <livewire:layout.navigation />

    <main id="konten" class="mx-auto w-full max-w-[1100px] flex-1 px-4 pb-20 pt-6 sm:px-6 lg:px-8 lg:pt-8">
        <x-flash />

        @if (isset($title))
            <header class="mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                <div class="min-w-0 max-w-3xl">
                    @isset($back)
                        <div class="mb-5">{{ $back }}</div>
                    @endisset
                    @isset($caption)
                        <span class="page-caption">{{ $caption }}</span>
                    @endisset
                    <h1 class="page-title">{{ $title }}</h1>
                    @isset($subtitle)
                        <p class="mt-3 text-lg text-ink-soft">{{ $subtitle }}</p>
                    @endisset
                </div>
                @isset($actions)
                    <div class="flex flex-wrap items-center gap-3 pb-1">{{ $actions }}</div>
                @endisset
            </header>
        @elseif (isset($header))
            <header class="mb-8">{{ $header }}</header>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t-2 border-ink bg-paper">
        <div class="mx-auto flex max-w-[1100px] flex-wrap items-center justify-between gap-3 px-4 py-6 text-sm text-ink-soft sm:px-6 lg:px-8">
            <span class="flex items-center gap-2"><x-logo :size="20" :wordmark="false" /> Palang, sistem rencana studi dan penjadwalan kuliah</span>
            <span>Ada data yang salah? Hubungi admin akademik program studi.</span>
        </div>
    </footer>

    @stack('scripts')
</body>

</html>
