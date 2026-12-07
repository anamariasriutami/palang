<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <h1 class="page-title">Atur ulang kata sandi</h1>
    <p class="mt-1.5 text-ink-soft">Masukkan email akun Anda. Kami kirimkan tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="mt-8 space-y-5">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input wire:model="email" id="email" type="email" name="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <button type="submit" class="btn-primary w-full py-2.5">Kirim tautan</button>
    </form>

    <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-1 text-sm font-semibold text-ink hover:underline" wire:navigate>
        <x-icon name="chevron-left" :size="16" />Kembali ke halaman masuk
    </a>
</div>
