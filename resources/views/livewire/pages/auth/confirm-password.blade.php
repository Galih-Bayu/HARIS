<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

use function Livewire\Volt\layout;
use function Livewire\Volt\rules;
use function Livewire\Volt\state;

layout('layouts.guest');

state(['password' => '']);

rules(['password' => ['required', 'string']]);

$confirmPassword = function () {
    $this->validate();

    if (! Auth::guard('web')->validate([
        'email' => Auth::user()->email,
        'password' => $this->password,
    ])) {
        throw ValidationException::withMessages([
            'password' => __('auth.password'),
        ]);
    }

    session(['auth.password_confirmed_at' => time()]);

    $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
};

?>

<div>
    <p class="eyebrow">Keamanan</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">Konfirmasi password</h1>
    <p class="mt-1 text-sm leading-relaxed text-muted">
        Area ini dilindungi. Masukkan password Anda sebelum melanjutkan.
    </p>

    <form wire:submit="confirmPassword" class="mt-6 space-y-4">
        <div>
            <label for="password" class="label">Password</label>
            <input wire:model="password" id="password" class="input" type="password" name="password" required autocomplete="current-password">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary mt-1 w-full">
            Konfirmasi
        </button>
    </form>
</div>
