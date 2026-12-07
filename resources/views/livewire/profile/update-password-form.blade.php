<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<div>
    <div class="sheet-head">
        <h2 class="sheet-title">Ganti kata sandi</h2>
    </div>
    <form wire:submit="updatePassword" class="sheet-body max-w-md space-y-5">
        <div>
            <x-input-label for="update_password_current_password" value="Kata sandi saat ini" />
            <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" />
        </div>
        <div>
            <x-input-label for="update_password_password" value="Kata sandi baru" />
            <x-text-input wire:model="password" id="update_password_password" name="password" type="password" autocomplete="new-password" />
            <p class="field-hint">Minimal 8 karakter. Lebih panjang lebih aman.</p>
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div>
            <x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" />
            <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>
        <div class="flex items-center gap-4">
            <button type="submit" class="btn-primary">Simpan kata sandi</button>
            <x-action-message on="password-updated">Kata sandi diperbarui.</x-action-message>
        </div>
    </form>
</div>
