<?php

use App\Livewire\Actions\Logout;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: RouteServiceProvider::HOME, navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <h1 class="page-title">Verifikasi email</h1>
    <p class="mt-1.5 text-ink-soft">Buka tautan verifikasi yang kami kirim ke email Anda. Belum menerima? Kirim ulang di bawah.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="notice-ok mt-6">Tautan verifikasi baru sudah dikirim.</div>
    @endif

    <div class="mt-8 flex items-center justify-between gap-3">
        <button type="button" wire:click="sendVerification" class="btn-primary">Kirim ulang tautan</button>
        <button type="button" wire:click="logout" class="btn-quiet">Keluar</button>
    </div>
</div>
