<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;

use function Livewire\Volt\form;
use function Livewire\Volt\layout;

layout('layouts.guest');

form(LoginForm::class);

$login = function () {
    $this->validate();

    $this->form->authenticate();

    Session::regenerate();

    $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
};

?>

<div>
    <p class="eyebrow">Workspace</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">Masuk ke HRIS Lite</h1>
    <p class="mt-1 text-sm text-muted">Gunakan akun yang diberikan oleh HRD.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form wire:submit="login" class="mt-6 space-y-4">
        <div>
            <label for="email" class="label">Email</label>
            <input wire:model="form.email" id="email" class="input" type="email" name="email" required autofocus autocomplete="username" placeholder="nama@perusahaan.com">
            @error('form.email') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="label mb-0">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-brand hover:text-brand-ink hover:underline" href="{{ route('password.request') }}" wire:navigate>
                        Lupa password?
                    </a>
                @endif
            </div>
            <input wire:model="form.password"
                   id="password"
                   class="input mt-1.5"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="Password">
            @error('form.password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <label for="remember" class="flex cursor-pointer items-center gap-2.5 pt-1">
            <input wire:model="form.remember" id="remember" type="checkbox" name="remember"
                   class="h-4 w-4 rounded border-line text-brand focus:ring-brand">
            <span class="text-sm text-ink-soft">Ingat saya</span>
        </label>

        <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memeriksa...</span>
        </button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-xs leading-relaxed text-muted">
        Akun dibuat oleh HRD. Hubungi HRD jika Anda belum memiliki akses.
    </p>
</div>
