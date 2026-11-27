<?php

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;

use function Livewire\Volt\layout;
use function Livewire\Volt\rules;
use function Livewire\Volt\state;

layout('layouts.guest');

state(['email' => '']);

rules(['email' => ['required', 'string', 'email']]);

$sendPasswordResetLink = function () {
    $this->validate();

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

    Session::flash('status', __($status));
};

?>

<div>
    <p class="eyebrow">Akun</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">Lupa password?</h1>
    <p class="mt-1 text-sm leading-relaxed text-muted">
        Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.
    </p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="mt-6 space-y-4">
        <div>
            <label for="email" class="label">Email</label>
            <input wire:model="email" id="email" class="input" type="email" name="email" required autofocus autocomplete="username" placeholder="nama@perusahaan.com">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center justify-between gap-3 pt-1">
            <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-muted hover:text-ink hover:underline">
                &larr; Kembali
            </a>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="sendPasswordResetLink">
                <span wire:loading.remove wire:target="sendPasswordResetLink">Kirim tautan</span>
                <span wire:loading wire:target="sendPasswordResetLink">Mengirim...</span>
            </button>
        </div>
    </form>
</div>
