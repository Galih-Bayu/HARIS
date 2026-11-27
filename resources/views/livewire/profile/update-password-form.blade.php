<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

use function Livewire\Volt\rules;
use function Livewire\Volt\state;

state([
    'current_password' => '',
    'password' => '',
    'password_confirmation' => ''
]);

rules([
    'current_password' => ['required', 'string', 'current_password'],
    'password' => ['required', 'string', Password::defaults(), 'confirmed'],
]);

$updatePassword = function () {
    try {
        $validated = $this->validate();
    } catch (ValidationException $e) {
        $this->reset('current_password', 'password', 'password_confirmation');

        throw $e;
    }

    Auth::user()->update([
        'password' => Hash::make($validated['password']),
    ]);

    $this->reset('current_password', 'password', 'password_confirmation');

    $this->dispatch('password-updated');
};

?>

<section>
    <header>
        <p class="eyebrow">Keamanan</p>
        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink">Ubah password</h2>
        <p class="mt-1 text-sm leading-relaxed text-muted">Gunakan password panjang dan acak agar akun tetap aman.</p>
    </header>

    <form wire:submit="updatePassword" class="mt-6 space-y-5">
        <div>
            <label for="update_password_current_password" class="label">Password saat ini</label>
            <input id="update_password_current_password" name="current_password" type="password" wire:model="current_password" class="input" autocomplete="current-password">
            @error('current_password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="update_password_password" class="label">Password baru</label>
            <input id="update_password_password" name="password" type="password" wire:model="password" class="input" autocomplete="new-password">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="update_password_password_confirmation" class="label">Konfirmasi password baru</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
            @error('password_confirmation') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <x-action-message on="password-updated">Tersimpan.</x-action-message>
        </div>
    </form>
</section>
