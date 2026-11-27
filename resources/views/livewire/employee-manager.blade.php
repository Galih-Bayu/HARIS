<?php

use Livewire\Volt\Component;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

new class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';

    // Modal edit
    public ?int $editingId = null;
    public string $editName = '';
    public string $editEmail = '';
    public string $editSisaCuti = '12';

    // Modal hapus
    public ?int $deletingId = null;
    public ?string $deletingName = null;

    public function with(): array
    {
        // Ambil data user yang memiliki role 'Karyawan'
        return [
            'employees' => User::role('Karyawan')->latest()->get(),
        ];
    }

    // Nama field di pesan validasi: "email sudah digunakan" bukan "edit email sudah digunakan".
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'password' => 'password',
            'editName' => 'nama',
            'editEmail' => 'email',
            'editSisaCuti' => 'sisa cuti',
        ];
    }

    public function createEmployee(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Password::defaults()],
        ]);

        $user = User::create([
            'name' => trim($this->name),
            'email' => trim($this->email),
            'password' => Hash::make($this->password),
            'sisa_cuti' => 12,
        ]);

        $user->assignRole('Karyawan');

        $this->reset(['name', 'email', 'password']);
        $this->dispatch('notify', message: 'Akun karyawan berhasil dibuat.', type: 'success');
    }

    public function openEdit(int $userId): void
    {
        $user = User::role('Karyawan')->findOrFail($userId);

        $this->resetValidation();
        $this->editingId = $user->id;
        $this->editName = $user->name;
        $this->editEmail = $user->email;
        $this->editSisaCuti = (string) $user->sisa_cuti;
    }

    public function saveEdit(): void
    {
        if (! $this->editingId) {
            return;
        }

        $user = User::role('Karyawan')->findOrFail($this->editingId);

        $validated = $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editEmail' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'editSisaCuti' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $user->update([
            'name' => trim($validated['editName']),
            'email' => trim($validated['editEmail']),
            'sisa_cuti' => (int) $validated['editSisaCuti'],
        ]);

        $this->editingId = null;
        $this->dispatch('notify', message: 'Data karyawan diperbarui.', type: 'success');
    }

    public function confirmDelete(int $userId): void
    {
        $user = User::role('Karyawan')->findOrFail($userId);

        $this->deletingId = $user->id;
        $this->deletingName = $user->name;
    }

    public function deleteEmployee(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $user = User::role('Karyawan')->findOrFail($this->deletingId);

        // Foto absensi tidak ikut terhapus lewat cascade database, jadi dibersihkan manual.
        $photos = $user->attendances()->whereNotNull('photo_path')->pluck('photo_path')->all();
        if ($photos) {
            Storage::disk('public')->delete($photos);
        }

        $user->delete();

        $this->deletingId = null;
        $this->deletingName = null;
        $this->dispatch('notify', message: 'Akun karyawan dihapus.', type: 'success');
    }

    public function closeOverlays(): void
    {
        $this->editingId = null;
        $this->deletingId = null;
        $this->deletingName = null;
        $this->resetValidation();
    }
}; ?>

<div class="grid gap-6 xl:grid-cols-[20rem_minmax(0,1fr)]">

    <section class="card self-start">
        <div class="card-head">
            <div>
                <p class="eyebrow">HRD / Karyawan</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Buat akun baru</h3>
            </div>
        </div>

        <div class="card-body">
            <form wire:submit="createEmployee" class="space-y-4">
                <div>
                    <label for="employee-name" class="label">Nama lengkap</label>
                    <input id="employee-name" type="text" wire:model="name" class="input" autocomplete="name" placeholder="Nama karyawan">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="employee-email" class="label">Email login</label>
                    <input id="employee-email" type="email" wire:model="email" class="input" autocomplete="email" placeholder="nama@perusahaan.com">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="employee-password" class="label">Password</label>
                    <input id="employee-password" type="password" wire:model="password" class="input" autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <p class="help">Karyawan dapat mengganti password lewat halaman profil.</p>
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="createEmployee">
                    <span wire:loading.remove wire:target="createEmployee">Buat akun</span>
                    <span wire:loading wire:target="createEmployee">Menyimpan...</span>
                </button>
            </form>

            <div class="mt-5 rounded-lg border border-line bg-paper px-3 py-2.5">
                <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Kuota awal</p>
                <p class="mt-1 text-xs leading-relaxed text-ink-soft">Setiap akun baru otomatis mendapat 12 hari cuti tahunan.</p>
            </div>
        </div>
    </section>

    <section class="card self-start">
        <div class="card-head">
            <div>
                <p class="eyebrow">Direktori</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Karyawan aktif</h3>
            </div>
            <span class="badge bg-white text-ink-soft ring-1 ring-line">{{ $employees->count() }} akun</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-paper/60">
                    <tr>
                        <th scope="col" class="table-th">Nama &amp; email</th>
                        <th scope="col" class="table-th">Bergabung</th>
                        <th scope="col" class="table-th">Sisa cuti</th>
                        <th scope="col" class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($employees as $employee)
                        @php
                            $initials = collect(explode(' ', trim($employee->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp
                        <tr class="table-row">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-paper font-mono text-[10px] font-semibold text-ink ring-1 ring-line">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink">{{ $employee->name }}</p>
                                        <p class="truncate text-xs text-muted">{{ $employee->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td whitespace-nowrap font-mono text-xs">{{ $employee->created_at->format('d M Y') }}</td>
                            <td class="table-td whitespace-nowrap">
                                <span class="badge {{ $employee->sisa_cuti > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $employee->sisa_cuti }} hari
                                </span>
                            </td>
                            <td class="table-td whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            wire:click="openEdit({{ $employee->id }})"
                                            class="grid h-8 w-8 place-items-center rounded-md text-muted transition hover:bg-shell hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                                            aria-label="Edit akun {{ $employee->name }}"
                                            title="Edit akun">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>

                                    <button type="button"
                                            wire:click="confirmDelete({{ $employee->id }})"
                                            class="grid h-8 w-8 place-items-center rounded-md text-muted transition hover:bg-red-50 hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                            aria-label="Hapus akun {{ $employee->name }}"
                                            title="Hapus akun">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center">
                                <p class="text-sm font-medium text-ink">Belum ada karyawan</p>
                                <p class="mt-1 text-sm text-muted">Akun yang Anda buat akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal edit --}}
    @if($editingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
             x-data
             x-on:keydown.escape.window="$wire.closeOverlays()"
             role="dialog"
             aria-modal="true"
             aria-labelledby="edit-employee-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" wire:click="closeOverlays"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-xl border border-line bg-white shadow-xl">
                <form wire:submit="saveEdit">
                    <div class="border-b border-line px-5 py-4">
                        <p class="eyebrow">Edit akun</p>
                        <h2 id="edit-employee-title" class="mt-1 text-lg font-semibold tracking-tight">Perbarui data karyawan</h2>
                    </div>

                    <div class="space-y-4 px-5 py-4">
                        <div>
                            <label for="edit-name" class="label">Nama lengkap</label>
                            <input id="edit-name" type="text" wire:model="editName" class="input" autocomplete="off"
                                   x-init="$nextTick(() => $el.focus())">
                            @error('editName') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="edit-email" class="label">Email login</label>
                            <input id="edit-email" type="email" wire:model="editEmail" class="input" autocomplete="off">
                            @error('editEmail') <p class="error">{{ $message }}</p> @enderror
                            <p class="help">Email dipakai untuk login. Perubahan langsung berlaku.</p>
                        </div>

                        <div>
                            <label for="edit-sisa-cuti" class="label">Sisa cuti tahunan</label>
                            <input id="edit-sisa-cuti" type="number" min="0" max="365" wire:model="editSisaCuti" class="input">
                            @error('editSisaCuti') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-line bg-paper/60 px-5 py-3">
                        <button type="button" wire:click="closeOverlays" class="btn btn-outline">Batal</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveEdit">
                            <span wire:loading.remove wire:target="saveEdit">Simpan perubahan</span>
                            <span wire:loading wire:target="saveEdit">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal hapus --}}
    @if($deletingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
             x-data
             x-on:keydown.escape.window="$wire.closeOverlays()"
             role="dialog"
             aria-modal="true"
             aria-labelledby="delete-employee-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" wire:click="closeOverlays"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-xl border border-line bg-white shadow-xl">
                <div class="px-5 py-4">
                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.2em] text-red-600">Konfirmasi hapus</p>
                    <h2 id="delete-employee-title" class="mt-1 text-lg font-semibold tracking-tight">
                        Hapus akun {{ $deletingName }}?
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        Seluruh data absensi, foto kehadiran, dan pengajuan cuti karyawan ini ikut terhapus permanen.
                        Tindakan ini tidak bisa dibatalkan.
                    </p>
                </div>

                <div class="flex justify-end gap-2 border-t border-line bg-paper/60 px-5 py-3">
                    <button type="button" wire:click="closeOverlays" class="btn btn-outline">Batal</button>
                    <button type="button" wire:click="deleteEmployee" class="btn btn-danger" wire:loading.attr="disabled" wire:target="deleteEmployee">
                        <span wire:loading.remove wire:target="deleteEmployee">Ya, hapus akun</span>
                        <span wire:loading wire:target="deleteEmployee">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
