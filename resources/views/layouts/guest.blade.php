<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#151A21">

        <title>{{ config('app.name', 'HRIS Lite') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fira-code:400,500,600|fira-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper text-ink antialiased">
        <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
            <aside class="relative hidden overflow-hidden bg-ink px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
                     style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"></div>

                <a href="/" wire:navigate class="relative flex items-center gap-3 self-start rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <span class="grid h-10 w-10 place-items-center rounded-lg bg-white font-mono text-xs font-semibold tracking-wider text-ink">HR</span>
                    <span>
                        <span class="block font-mono text-[9px] uppercase tracking-[0.22em] text-white/50">People ops</span>
                        <span class="block text-sm font-semibold leading-tight">HRIS Lite</span>
                    </span>
                </a>

                <div class="relative max-w-md">
                    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-white/50">Smart attendance</p>
                    <h2 class="mt-3 text-4xl font-semibold leading-[1.15] tracking-tight">
                        Kehadiran dan cuti,<br>dalam satu catatan.
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-white/65">
                        Absensi GPS dengan selfie, kuota cuti otomatis, dan persetujuan HRD yang transparan.
                    </p>

                    <ul class="mt-8 space-y-3">
                        <li class="flex items-center gap-3 text-sm text-white/80">
                            <span class="font-mono text-[10px] text-white/40">01</span>
                            <span class="h-px w-6 bg-white/20"></span>
                            Validasi lokasi &amp; selfie
                        </li>
                        <li class="flex items-center gap-3 text-sm text-white/80">
                            <span class="font-mono text-[10px] text-white/40">02</span>
                            <span class="h-px w-6 bg-white/20"></span>
                            Kuota cuti terpotong otomatis
                        </li>
                        <li class="flex items-center gap-3 text-sm text-white/80">
                            <span class="font-mono text-[10px] text-white/40">03</span>
                            <span class="h-px w-6 bg-white/20"></span>
                            Rekap absensi siap payroll
                        </li>
                    </ul>
                </div>

                <p class="relative font-mono text-[10px] uppercase tracking-[0.18em] text-white/40">
                    HRIS Lite &middot; Smart Attendance &amp; Leave Management
                </p>
            </aside>

            <main class="flex items-center justify-center px-5 py-10 sm:px-8">
                <div class="w-full max-w-sm">
                    <a href="/" wire:navigate class="mb-8 inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand lg:hidden">
                        <span class="grid h-9 w-9 place-items-center rounded-lg bg-ink font-mono text-[11px] font-semibold tracking-wider text-white">HR</span>
                        <span class="text-sm font-semibold">HRIS Lite</span>
                    </a>

                    {{ $slot }}

                    <p class="mt-10 text-center font-mono text-[10px] uppercase tracking-[0.16em] text-muted lg:hidden">
                        Smart Attendance &amp; Leave
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>
