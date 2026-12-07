<?php

use App\Livewire\Forms\LoginForm;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: RouteServiceProvider::HOME, navigate: true);
    }
};
?>

<div class="grid gap-x-16 gap-y-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="max-w-xl">
        <h1 class="page-title">Masuk</h1>
        <p class="mt-3 text-lg text-ink-soft">Pakai email kampus yang didaftarkan admin akademik.</p>

        <x-auth-session-status class="mt-6" :status="session('status')" />

        @if ($errors->any())
            <div class="mt-8 border-[3px] border-no p-5" role="alert" tabindex="-1">
                <h2 class="text-lg font-bold">Ada masalah</h2>
                <ul class="mt-2 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li class="font-bold text-no">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form wire:submit="login" class="mt-8 space-y-6">
            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input wire:model="form.email" id="email" type="email" name="email" required autofocus autocomplete="username" class="max-w-md" />
                <x-input-error :messages="$errors->get('form.email')" />
            </div>

            <div x-data="{ show: false }">
                <x-input-label for="password" value="Kata sandi" />
                <div class="flex max-w-md">
                    <x-text-input wire:model="form.password" id="password" ::type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" />
                    <button type="button" @click="show = !show" class="btn-secondary ml-2 shrink-0 px-3"
                        x-text="show ? 'Sembunyikan' : 'Tampilkan'" :aria-pressed="show.toString()">Tampilkan</button>
                </div>
                <x-input-error :messages="$errors->get('form.password')" />
            </div>

            <label for="remember" class="flex items-center gap-3">
                <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="h-6 w-6 rounded-none border-2 border-ink text-ink focus:ring-0">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Masuk</span>
                <span wire:loading wire:target="login">Memeriksa</span>
            </button>
        </form>

        <h2 class="mt-12 text-xl font-bold">Belum punya akun atau lupa kata sandi?</h2>
        <p class="mt-2 text-ink-soft">Akun dibuat oleh admin akademik. Hubungi admin program studi Anda dengan menyebut NIM atau NIP.</p>
    </div>

    <aside class="border-t-4 border-ink pt-4 lg:mt-2">
        <h2 class="text-lg font-bold">Yang bisa dilakukan di Palang</h2>
        <dl class="mt-3 space-y-4">
            <div>
                <dt class="font-bold">Mahasiswa</dt>
                <dd class="text-ink-soft">Unggah KHS, susun KRS, lalu terima jadwal yang tidak bentrok.</dd>
            </div>
            <div>
                <dt class="font-bold">Dosen wali</dt>
                <dd class="text-ink-soft">Verifikasi KHS dan setujui KRS mahasiswa bimbingan.</dd>
            </div>
            <div>
                <dt class="font-bold">Admin akademik</dt>
                <dd class="text-ink-soft">Kelola data kampus, mata kuliah, kelas, dan jadwal.</dd>
            </div>
        </dl>
    </aside>
</div>
