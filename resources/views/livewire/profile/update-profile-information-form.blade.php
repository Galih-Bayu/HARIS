<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

use function Livewire\Volt\state;

state([
    'name' => fn () => auth()->user()->name,
    'email' => fn () => auth()->user()->email
]);

$updateProfileInformation = function () {
    $user = Auth::user();

    $validated = $this->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
    ]);

    $user->fill($validated);

    if ($user->isDirty('email')) {
        $user->email_verified_at = null;
    }

    $user->save();

    $this->dispatch('profile-updated', name: $user->name);
};

$sendVerification = function () {
    $user = Auth::user();

    if ($user->hasVerifiedEmail()) {
        $this->redirectIntended(default: route('dashboard', absolute: false));

        return;
    }

    $user->sendEmailVerificationNotification();

    Session::flash('status', 'verification-link-sent');
};

?>

<section>
    <header>
        <p class="eyebrow">Identitas</p>
        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink">Informasi profil</h2>
        <p class="mt-1 text-sm leading-relaxed text-muted">Perbarui nama dan alamat email yang dipakai untuk masuk.</p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-5">
        <div>
            <label for="name" class="label">Nama</label>
            <input id="name" name="name" type="text" wire:model="name" class="input" required autofocus autocomplete="name">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" wire:model="email" class="input" required autocomplete="username">
            @error('email') <p class="error">{{ $message }}</p> @enderror

            @if (auth()->user() instanceof MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5">
                    <p class="text-sm text-amber-900">
                        Email Anda belum terverifikasi.
                        <button wire:click.prevent="sendVerification" class="font-semibold underline underline-offset-2 hover:text-amber-950">
                            Kirim ulang email verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1.5 text-sm font-medium text-emerald-700">Tautan verifikasi baru sudah dikirim.</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <x-action-message on="profile-updated">Tersimpan.</x-action-message>
        </div>
    </form>
</section>
