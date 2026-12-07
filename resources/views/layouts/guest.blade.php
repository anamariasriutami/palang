<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B0C0C">
    <title>Masuk · Palang</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:block focus:bg-palang focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lewati ke konten</a>

    <header class="bg-ink text-white">
        <div class="mx-auto flex h-14 max-w-[1100px] items-center gap-3 px-4 sm:px-6 lg:px-8">
            <x-logo tone="light" :size="30" />
            <span class="hidden border-l border-white/30 pl-3 text-white/80 md:inline">Rencana studi dan jadwal kuliah</span>
        </div>
    </header>
    <div class="palang-band" aria-hidden="true"></div>

    <main id="konten" class="mx-auto w-full max-w-[1100px] flex-1 px-4 pb-20 pt-10 sm:px-6 lg:px-8 lg:pt-14">
        <x-flash />
        {{ $slot }}
    </main>

    <footer class="border-t-2 border-ink bg-paper">
        <div class="mx-auto max-w-[1100px] px-4 py-6 text-sm text-ink-soft sm:px-6 lg:px-8">
            Palang, sistem rencana studi dan penjadwalan kuliah.
        </div>
    </footer>

</body>

</html>
