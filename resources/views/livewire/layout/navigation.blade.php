<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/login', navigate: true);
    }
};
?>

@php
    $user = auth()->user();

    // [label, route name, icon, active pattern]
    $groups = match (true) {
        $user->isAdmin() => [
            null => [
                ['Beranda', 'admin.dashboard', 'home', 'admin.dashboard'],
            ],
            'Struktur kampus' => [
                ['Fakultas', 'admin.fakultas.index', 'building', 'admin.fakultas.*'],
                ['Program studi', 'admin.prodi.index', 'layers', 'admin.prodi.*'],
            ],
            'Orang' => [
                ['Dosen', 'admin.dosen.index', 'teacher', 'admin.dosen.*'],
                ['Mahasiswa', 'admin.mahasiswa.index', 'users', 'admin.mahasiswa.*'],
            ],
            'Perkuliahan' => [
                ['Mata kuliah', 'admin.matkul.index', 'book', 'admin.matkul.*'],
                ['Kelas & ruang', 'admin.kelas.index', 'door', 'admin.kelas.*'],
                ['Jadwal kuliah', 'admin.jadwal_matkul.index', 'calendar', 'admin.jadwal_matkul.*'],
            ],
        ],
        $user->isDosen() => [
            null => [
                ['Beranda', 'dosen.dashboard', 'home', 'dosen.dashboard'],
            ],
            'Perwalian' => [
                ['Validasi KRS', 'dosen.krs.index', 'plan', 'dosen.krs.*'],
                ['Verifikasi KHS', 'dosen.khs.index', 'report', 'dosen.khs.*'],
            ],
        ],
        default => [
            null => [
                ['Beranda', 'mahasiswa.dashboard', 'home', 'mahasiswa.dashboard'],
            ],
            'Semester ini' => [
                ['Rencana studi (KRS)', 'mahasiswa.krs.index', 'plan', 'mahasiswa.krs.*'],
                ['Jadwal kuliah', 'mahasiswa.jadwal_kuliah.index', 'calendar', 'mahasiswa.jadwal_kuliah.*'],
            ],
            'Riwayat' => [
                ['Hasil studi (KHS)', 'mahasiswa.khs.index', 'report', 'mahasiswa.khs.*'],
                ['Biodata', 'mahasiswa.biodata.index', 'user', 'mahasiswa.biodata.*'],
            ],
        ],
    };

    $roleLabel = match ($user->role) {
        'admin' => 'Admin akademik',
        'dosen' => 'Dosen wali',
        default => 'Mahasiswa',
    };
@endphp

@php
    $flat = collect($groups)->flatMap(fn ($links, $g) => collect($links)->map(fn ($l) => [
        'label' => $l[0], 'group' => $g ?: 'Umum', 'url' => route($l[1]),
    ]))->push(['label' => 'Akun dan kata sandi', 'group' => 'Umum', 'url' => route('profile')])->values();
@endphp

<div x-data="palette(@js($flat))" @keydown.window="onKey($event)">
    <header class="bg-ink text-white">
        <div class="mx-auto flex h-14 max-w-[1100px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 text-white no-underline" aria-label="Palang, ke beranda">
                <x-logo tone="light" :size="30" />
                <span class="hidden border-l border-white/30 pl-3 text-base text-white/80 md:inline">Rencana studi dan jadwal kuliah</span>
            </a>
            <div class="flex items-center gap-4 text-base">
                <span class="hidden text-right leading-tight sm:block">
                    <span class="block font-bold" x-data="{{ json_encode(['name' => $user->name]) }}" x-text="name"
                        x-on:profile-updated.window="name = $event.detail.name">{{ $user->name }}</span>
                    <span class="block text-sm text-white/75">{{ $roleLabel }}</span>
                </span>
                <a href="{{ route('profile') }}" class="text-white underline decoration-1 underline-offset-[3px] hover:decoration-[3px]" @if (request()->routeIs('profile')) aria-current="page" @endif>Akun</a>
                <button type="button" wire:click="logout" class="font-bold text-white underline decoration-1 underline-offset-[3px] hover:decoration-[3px]">Keluar</button>
            </div>
        </div>
    </header>
    <div class="palang-band" aria-hidden="true"></div>

    <nav class="border-b border-rule bg-sheet" aria-label="Navigasi utama">
        <div class="mx-auto flex max-w-[1100px] items-center gap-6 px-4 sm:px-6 lg:px-8">
            <ul class="-mb-px flex flex-1 gap-5 overflow-x-auto overflow-y-hidden" role="list">
                @foreach ($groups as $links)
                    @foreach ($links as [$label, $routeName, $icon, $pattern])
                        @php $active = request()->routeIs($pattern); @endphp
                        <li><a href="{{ route($routeName) }}" @class(['nav-tab', 'is-active' => $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
                    @endforeach
                @endforeach
            </ul>
            <button type="button" @click="show()" class="hidden shrink-0 items-center gap-1.5 py-2 text-sm text-ink-soft hover:text-ink lg:inline-flex" aria-label="Buka menu cepat (Ctrl K)" title="Menu cepat">
                <x-icon name="search" :size="16" /><span class="kbd">Ctrl</span><span class="kbd">K</span>
            </button>
        </div>
    </nav>

    {{-- Menu cepat (pola command menu Linear/GitHub) --}}
    <div x-cloak x-show="open" class="fixed inset-0 z-[80] flex items-start justify-center bg-ink/50 px-4 pt-[12vh]" @click.self="hide()" role="dialog" aria-modal="true" aria-label="Menu cepat">
        <div class="w-full max-w-lg border-2 border-ink bg-sheet" @keydown.escape.stop="hide()">
            <div class="flex items-center gap-2 border-b border-rule px-4">
                <x-icon name="search" class="text-ink-soft" />
                <input x-ref="q" x-model="q" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()"
                    type="text" class="w-full border-0 px-1 py-3.5 text-lg focus:ring-0" placeholder="Ketik nama halaman" aria-label="Cari halaman" style="outline: none; box-shadow: none">
                <span class="kbd">Esc</span>
            </div>
            <ul class="max-h-[50vh] overflow-y-auto py-1" role="listbox">
                <template x-for="(item, i) in results" :key="item.url">
                    <li role="option" :aria-selected="i === cursor">
                        <a :href="item.url" @mouseenter="cursor = i" class="flex items-center justify-between px-4 py-2.5 text-ink no-underline"
                            :class="i === cursor ? 'bg-palang' : ''">
                            <span class="font-bold" x-text="item.label"></span>
                            <span class="text-sm text-ink-soft" x-text="item.group"></span>
                        </a>
                    </li>
                </template>
                <li x-show="results.length === 0" class="px-4 py-3 text-ink-soft">Tidak ada halaman yang cocok.</li>
            </ul>
            <p class="border-t border-rule bg-paper px-4 py-2 text-xs text-ink-soft"><span class="kbd">↑</span> <span class="kbd">↓</span> pilih · <span class="kbd">Enter</span> buka</p>
        </div>
    </div>
</div>
