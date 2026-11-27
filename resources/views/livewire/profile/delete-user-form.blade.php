<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;

use function Livewire\Volt\rules;
use function Livewire\Volt\state;

state(['password' => '']);

rules(['password' => ['required', 'string', 'current_password']]);

$deleteUser = function (Logout $logout) {
    $this->validate();

    tap(Auth::user(), $logout(...))->delete();

    $this->redirect('/', navigate: true);
};

?>

<section class="space-y-5">
    <header>
        <p class="font-mono text-[10px] font-medium uppercase tracking-[0.2em] text-red-600">Zona berbahaya</p>
        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink">Hapus akun</h2>
        <p class="mt-1 max-w-2xl text-sm leading-relaxed text-muted">
            Setelah akun dihapus, seluruh data absensi dan cuti Anda ikut terhapus permanen. Tindakan ini tidak bisa dibatalkan.
        </p>
    </header>

    <button type="button"
            class="btn btn-danger"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        Hapus akun
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="p-6">
            <p class="font-mono text-[10px] font-medium uppercase tracking-[0.2em] text-red-600">Konfirmasi</p>
            <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink">Yakin ingin menghapus akun?</h2>
            <p class="mt-1 text-sm leading-relaxed text-muted">
                Semua data akan hilang permanen. Masukkan password untuk mengonfirmasi.
            </p>

            <div class="mt-5">
                <label for="password" class="sr-only">Password</label>
                <input wire:model="password"
                       id="password"
                       name="password"
                       type="password"
                       class="input"
                       placeholder="Password Anda">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" x-on:click="$dispatch('close')">Batal</button>
                <button type="submit" class="btn btn-danger">Hapus akun</button>
            </div>
        </form>
    </x-modal>
</section>
