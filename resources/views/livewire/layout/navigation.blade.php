<?php

use App\Livewire\Actions\Logout;

$logout = function (Logout $logout) {
    $logout();

    $this->redirect('/', navigate: true);
};

?>

@php
    $role = auth()->user()->getRoleNames()->first() ?? 'User';
    $initials = collect(explode(' ', trim(auth()->user()->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $navItem = 'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:ring-offset-shell';
    $navIdle = 'text-muted hover:bg-white/60 hover:text-ink';
    $navActive = 'bg-white text-ink shadow-card ring-1 ring-line';
@endphp


<div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-effect="document.body.classList.toggle('overflow-hidden', open)">

    <!-- Mobile top bar -->
    <div class="sticky top-0 z-40 flex h-14 items-center justify-between border-b border-line bg-paper/95 px-4 backdrop-blur lg:hidden">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-ink font-mono text-[10px] font-semibold tracking-wider text-white">HR</span>
            <span class="text-sm font-semibold">HRIS Lite</span>
        </a>

        <button type="button"
                x-on:click="open = true"
                class="grid h-10 w-10 place-items-center rounded-lg text-ink transition hover:bg-shell focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                aria-controls="mobile-navigation"
                aria-label="Buka menu navigasi"
                x-bind:aria-expanded="open">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
        </button>
    </div>

    <!-- Mobile navigation -->
    <div x-show="open" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigasi utama">
        <div x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute inset-0 bg-ink/40"
             x-on:click="open = false"></div>

        <div id="mobile-navigation"
             x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="absolute inset-y-0 left-0 flex w-[85%] max-w-xs flex-col border-r border-line bg-shell">
            <div class="flex h-14 items-center justify-between border-b border-line px-4">
                <a href="{{ route('dashboard') }}" wire:navigate x-on:click="open = false" class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-ink font-mono text-[10px] font-semibold tracking-wider text-white">HR</span>
                    <span class="text-sm font-semibold">HRIS Lite</span>
                </a>
                <button type="button" x-on:click="open = false" class="grid h-10 w-10 place-items-center rounded-lg text-muted transition hover:bg-white hover:text-ink" aria-label="Tutup menu navigasi">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
                <div class="space-y-1">
                    <p class="eyebrow px-3 pb-1">Workspace</p>

                    <a href="{{ route('dashboard') }}" wire:navigate x-on:click="open = false"
                       class="{{ $navItem }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}"
                       @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg class="icon-sm text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.75 6.75A1.5 1.5 0 0 1 5.25 5.25h4.5a1.5 1.5 0 0 1 1.5 1.5v4.5a1.5 1.5 0 0 1-1.5 1.5h-4.5a1.5 1.5 0 0 1-1.5-1.5v-4.5ZM3.75 17.25a1.5 1.5 0 0 1 1.5-1.5h4.5a1.5 1.5 0 0 1 1.5 1.5v.75a1.5 1.5 0 0 1-1.5 1.5h-4.5a1.5 1.5 0 0 1-1.5-1.5v-.75ZM13.5 6.75a1.5 1.5 0 0 1 1.5-1.5h3.75a1.5 1.5 0 0 1 1.5 1.5v.75a1.5 1.5 0 0 1-1.5 1.5H15a1.5 1.5 0 0 1-1.5-1.5v-.75ZM13.5 15.75a1.5 1.5 0 0 1 1.5-1.5h3.75a1.5 1.5 0 0 1 1.5 1.5v2.25a1.5 1.5 0 0 1-1.5 1.5H15a1.5 1.5 0 0 1-1.5-1.5v-2.25Z" />
                        </svg>
                        Dashboard
                    </a>

                    @role('HRD')
                        <a href="{{ url('karyawan') }}" wire:navigate x-on:click="open = false"
                           class="{{ $navItem }} {{ request()->is('karyawan') ? $navActive : $navIdle }}"
                           @if (request()->is('karyawan')) aria-current="page" @endif>
                            <svg class="icon-sm text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            Kelola Karyawan
                        </a>

                        <a href="{{ url('laporan') }}" wire:navigate x-on:click="open = false"
                           class="{{ $navItem }} {{ request()->is('laporan') ? $navActive : $navIdle }}"
                           @if (request()->is('laporan')) aria-current="page" @endif>
                            <svg class="icon-sm text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25v10.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25V6.75ZM7.5 8.25h9M7.5 12h9M7.5 15.75h5.25" />
                            </svg>
                            Laporan Excel
                        </a>
                    @endrole
                </div>

                <div class="space-y-1">
                    <p class="eyebrow px-3 pb-1">Akun</p>
                    <a href="{{ route('profile') }}" wire:navigate x-on:click="open = false"
                       class="{{ $navItem }} {{ request()->routeIs('profile') ? $navActive : $navIdle }}"
                       @if (request()->routeIs('profile')) aria-current="page" @endif>
                        <svg class="icon-sm text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        Profil
                    </a>
                </div>
            </nav>

            <div class="border-t border-line p-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-white font-mono text-[11px] font-semibold text-ink ring-1 ring-line">{{ $initials }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                        <p class="truncate font-mono text-[10px] uppercase tracking-[0.14em] text-muted">{{ $role }}</p>
                    </div>
                    <button wire:click="logout" type="button" class="grid h-10 w-10 place-items-center rounded-lg text-muted transition hover:bg-white hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand" title="Keluar" aria-label="Keluar dari akun">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Desktop sidebar -->
    <aside class="hidden border-r border-line bg-shell lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
        <div class="flex h-[4.25rem] items-center border-b border-line px-5">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-ink font-mono text-[11px] font-semibold tracking-wider text-white">HR</span>
                <span>
                    <span class="block font-mono text-[9px] uppercase tracking-[0.2em] text-muted">People ops</span>
                    <span class="block text-sm font-semibold leading-tight">HRIS Lite</span>
                </span>
            </a>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
            <div class="space-y-1">
                <p class="eyebrow px-3 pb-1">Workspace</p>

                <a href="{{ route('dashboard') }}" wire:navigate
                   class="{{ $navItem }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}"
                   @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg class="icon-sm {{ request()->routeIs('dashboard') ? 'text-brand' : 'text-slate-400 group-hover:text-ink' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.75 6.75A1.5 1.5 0 0 1 5.25 5.25h4.5a1.5 1.5 0 0 1 1.5 1.5v4.5a1.5 1.5 0 0 1-1.5 1.5h-4.5a1.5 1.5 0 0 1-1.5-1.5v-4.5ZM3.75 17.25a1.5 1.5 0 0 1 1.5-1.5h4.5a1.5 1.5 0 0 1 1.5 1.5v.75a1.5 1.5 0 0 1-1.5 1.5h-4.5a1.5 1.5 0 0 1-1.5-1.5v-.75ZM13.5 6.75a1.5 1.5 0 0 1 1.5-1.5h3.75a1.5 1.5 0 0 1 1.5 1.5v.75a1.5 1.5 0 0 1-1.5 1.5H15a1.5 1.5 0 0 1-1.5-1.5v-.75ZM13.5 15.75a1.5 1.5 0 0 1 1.5-1.5h3.75a1.5 1.5 0 0 1 1.5 1.5v2.25a1.5 1.5 0 0 1-1.5 1.5H15a1.5 1.5 0 0 1-1.5-1.5v-2.25Z" />
                    </svg>
                    Dashboard
                </a>

                @role('HRD')
                    <a href="{{ url('karyawan') }}" wire:navigate
                       class="{{ $navItem }} {{ request()->is('karyawan') ? $navActive : $navIdle }}"
                       @if (request()->is('karyawan')) aria-current="page" @endif>
                        <svg class="icon-sm {{ request()->is('karyawan') ? 'text-brand' : 'text-slate-400 group-hover:text-ink' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                        Kelola Karyawan
                    </a>

                    <a href="{{ url('laporan') }}" wire:navigate
                       class="{{ $navItem }} {{ request()->is('laporan') ? $navActive : $navIdle }}"
                       @if (request()->is('laporan')) aria-current="page" @endif>
                        <svg class="icon-sm {{ request()->is('laporan') ? 'text-brand' : 'text-slate-400 group-hover:text-ink' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25v10.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25V6.75ZM7.5 8.25h9M7.5 12h9M7.5 15.75h5.25" />
                        </svg>
                        Laporan Excel
                    </a>
                @endrole
            </div>

            <div class="space-y-1">
                <p class="eyebrow px-3 pb-1">Akun</p>
                <a href="{{ route('profile') }}" wire:navigate
                   class="{{ $navItem }} {{ request()->routeIs('profile') ? $navActive : $navIdle }}"
                   @if (request()->routeIs('profile')) aria-current="page" @endif>
                    <svg class="icon-sm {{ request()->routeIs('profile') ? 'text-brand' : 'text-slate-400 group-hover:text-ink' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                    Profil
                </a>
            </div>
        </nav>

        <div class="border-t border-line p-4">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-white font-mono text-[11px] font-semibold text-ink ring-1 ring-line">{{ $initials }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                    <p class="truncate font-mono text-[10px] uppercase tracking-[0.14em] text-muted">{{ $role }}</p>
                </div>
                <button wire:click="logout" type="button" class="grid h-9 w-9 place-items-center rounded-lg text-muted transition hover:bg-white hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand" title="Keluar" aria-label="Keluar dari akun">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                </button>
            </div>
        </div>
    </aside>
</div>
