<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#F4F4F1">

        <title>{{ config('app.name', 'HRIS Lite') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fira-code:400,500,600|fira-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
            Lewati ke konten
        </a>

        <div class="min-h-screen lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]">
            <livewire:layout.navigation />

            <div class="flex min-h-screen flex-col">
                <header class="border-b border-line bg-paper/85 backdrop-blur lg:sticky lg:top-0 lg:z-30">
                    <div class="flex min-h-[4.25rem] flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-8">
                        <div class="min-w-0">
                            {{ $header ?? '' }}
                        </div>

                        <div class="hidden items-center gap-3 sm:flex">
                            <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-muted">
                                {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('D, d M Y') }}
                            </span>
                            <span class="badge bg-white text-ink-soft ring-1 ring-line">
                                {{ auth()->user()->getRoleNames()->first() ?? 'User' }}
                            </span>
                        </div>
                    </div>
                </header>

                <main id="main" class="flex-1 px-5 py-6 sm:px-8 lg:py-8">
                    <div class="mx-auto w-full max-w-[1180px]">
                        {{ $slot }}
                    </div>
                </main>

                <footer class="border-t border-line px-5 py-4 sm:px-8">
                    <div class="mx-auto flex w-full max-w-[1180px] flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span>HRIS Lite &middot; Smart Attendance &amp; Leave</span>
                        <span class="font-mono text-[10px] uppercase tracking-[0.16em]">v1.0</span>
                    </div>
                </footer>
            </div>
        </div>

        <div x-data="{ show: false, message: '', type: 'success', timer: null }"
             x-on:notify.window="
                show = true;
                message = $event.detail.message;
                type = $event.detail.type || 'success';
                clearTimeout(timer);
                timer = setTimeout(() => show = false, 4000);
             "
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-2 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="translate-y-2 opacity-0"
             class="fixed bottom-5 right-5 z-[60] flex w-[calc(100%-2.5rem)] max-w-sm items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-card"
             :class="type === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-line bg-white text-ink'"
             role="status"
             aria-live="polite">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="type === 'error' ? 'bg-red-500' : 'bg-emerald-500'"></span>
            <p class="flex-1 leading-relaxed" x-text="message"></p>
            <button type="button" x-on:click="show = false" class="rounded-md p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100" aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </body>
</html>
