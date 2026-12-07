<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0C0C">
    <title>@yield('title') · Palang</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>

<body class="flex min-h-screen flex-col">
    <header class="bg-ink text-white">
        <div class="mx-auto flex h-14 max-w-[1100px] items-center px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="text-white" aria-label="Palang, ke beranda"><x-logo tone="light" :size="30" /></a>
        </div>
    </header>
    <div class="palang-band" aria-hidden="true"></div>

    <main id="konten" class="mx-auto w-full max-w-[1100px] flex-1 px-4 pb-20 pt-12 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="page-caption code">Kode @yield('code')</span>
            <h1 class="page-title">@yield('title')</h1>
            <div class="mt-5 space-y-3 text-lg">@yield('body')</div>
            <p class="mt-8"><a href="{{ url('/') }}" class="link text-lg">Kembali ke beranda</a></p>
        </div>
    </main>
</body>

</html>
