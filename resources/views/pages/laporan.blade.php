<?php

use function Laravel\Folio\middleware;
use function Laravel\Folio\name;
use function Laravel\Folio\render;
use App\Models\Attendance;
use Illuminate\View\View;

middleware(['auth', 'role:HRD']);
name('laporan');

render(function (View $view) {
    $attendances = Attendance::with('user')->latest()->get();
    return $view->with('attendances', $attendances);
});
?>

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">HRD / Laporan</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">Laporan kehadiran</h1>
        </div>
    </x-slot>

    <div class="space-y-6"
         x-data="{ photo: null, photoMeta: '' }"
         x-on:keydown.escape.window="photo = null"
         x-effect="document.body.classList.toggle('overflow-hidden', !!photo)">
        <section class="card flex flex-wrap items-center justify-between gap-4 p-4 sm:px-5">
            <div>
                <p class="text-sm font-semibold text-ink">Rekap absensi karyawan</p>
                <p class="mt-0.5 text-sm text-muted">
                    {{ $attendances->count() }} baris data &middot; siap diunduh untuk payroll.
                </p>
            </div>

            <a href="{{ route('export.attendance') }}" class="btn btn-dark">
                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Download Excel
            </a>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <p class="eyebrow">Data absensi</p>
                    <h2 class="mt-1 text-lg font-semibold tracking-tight">Semua catatan</h2>
                </div>
                <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Terbaru di atas</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line">
                    <thead class="bg-paper/60">
                        <tr>
                            <th scope="col" class="table-th">Tanggal</th>
                            <th scope="col" class="table-th">Karyawan</th>
                            <th scope="col" class="table-th">Masuk</th>
                            <th scope="col" class="table-th">Keluar</th>
                            <th scope="col" class="table-th">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($attendances as $att)
                            @php
                                $initials = collect(explode(' ', trim($att->user->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <tr class="table-row">
                                <td class="table-td whitespace-nowrap font-mono text-xs">
                                    {{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}
                                </td>
                                <td class="table-td whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-paper font-mono text-[10px] font-semibold text-ink ring-1 ring-line">{{ $initials }}</span>
                                        <span class="font-medium text-ink">{{ $att->user->name }}</span>
                                    </div>
                                </td>
                                <td class="table-td whitespace-nowrap">
                                    <span class="font-mono text-sm">{{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('H:i') : '—' }}</span>
                                    @if($att->photo_path)
                                        <button type="button"
                                                x-on:click="photo = '{{ \Illuminate\Support\Facades\Storage::disk('public')->url($att->photo_path) }}'; photoMeta = '{{ $att->user->name }} · {{ \Carbon\Carbon::parse($att->date)->format('d M Y') }} · {{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('H:i') : '—' }}'"
                                                class="mt-0.5 flex items-center gap-1 text-[11px] font-medium text-brand hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 8.25h.008v.008H18V8.25Z" />
                                            </svg>
                                            Lihat foto
                                        </button>
                                    @endif
                                </td>
                                <td class="table-td whitespace-nowrap font-mono text-sm">
                                    {{ $att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('H:i') : '—' }}
                                </td>
                                <td class="table-td whitespace-nowrap">
                                    <span class="badge {{ $att->status === 'Telat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $att->status }}
                                    </span>
                                    @if($att->late_minutes > 0)
                                        <span class="ml-2 font-mono text-[10px] text-muted">{{ $att->late_minutes }} mnt</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-ink">Belum ada data absensi</p>
                                    <p class="mt-1 text-sm text-muted">Catatan akan muncul setelah karyawan melakukan clock in.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Pop-up foto absensi --}}
        <div x-show="photo"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
             role="dialog"
             aria-modal="true"
             aria-label="Foto absensi">
            <div class="absolute inset-0 bg-ink/80 backdrop-blur-sm" x-on:click="photo = null"></div>

            <div class="relative flex w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-line bg-white shadow-xl">
                <div class="flex items-center justify-between gap-4 border-b border-line px-4 py-3">
                    <div class="min-w-0">
                        <p class="eyebrow">Foto absensi</p>
                        <p class="mt-0.5 truncate font-mono text-[11px] text-muted" x-text="photoMeta"></p>
                    </div>
                    <button type="button"
                            x-on:click="photo = null"
                            x-ref="closePhoto"
                            x-effect="if (photo) $nextTick(() => $refs.closePhoto?.focus())"
                            class="btn btn-outline shrink-0">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Kembali
                    </button>
                </div>

                <div class="grid max-h-[75vh] place-items-center bg-paper p-3 sm:p-4">
                    <img x-bind:src="photo" alt="Foto absensi karyawan" class="max-h-[68vh] w-auto max-w-full rounded-lg object-contain">
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
