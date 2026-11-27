<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

use function Livewire\Volt\layout;

layout('layouts.guest');

$sendVerification = function () {
    if (Auth::user()->hasVerifiedEmail()) {
        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

        return;
    }

    Auth::user()->sendEmailVerificationNotification();

    Session::flash('status', 'verification-link-sent');
};

$logout = function (Logout $logout) {
    $logout();

    $this->redirect('/', navigate: true);
};

?>

<div>
    <p class="eyebrow">Akun</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">Verifikasi email</h1>
    <p class="mt-1 text-sm leading-relaxed text-muted">
        Klik tautan verifikasi yang kami kirim ke email Anda. Belum menerima email? Kirim ulang di bawah.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800">
            Tautan verifikasi baru sudah dikirim ke email Anda.
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <button wire:click="sendVerification" type="button" class="btn btn-primary">
            Kirim ulang email
        </button>

        <button wire:click="logout" type="button" class="text-sm font-medium text-muted hover:text-ink hover:underline">
            Keluar
        </button>
    </div>
</div>
