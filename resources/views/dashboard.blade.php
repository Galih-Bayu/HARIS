<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">Workspace / Ringkasan</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">Dashboard</h1>
        </div>
    </x-slot>

    @php
        $user = auth()->user();
        $firstName = explode(' ', trim($user->name))[0];
        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
        $isHrd = $user->hasRole('HRD');
    @endphp

    <div class="space-y-6">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Ringkasan hari ini</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-ink">{{ $greeting }}, {{ $firstName }}.</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                    @if ($isHrd)
                        Pantau kehadiran, keterlambatan, dan pengajuan cuti tim dalam satu tampilan.
                    @else
                        Catat kehadiran harian dan kelola sisa cuti Anda dari halaman ini.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($isHrd)
                    <span class="badge bg-white text-ink-soft ring-1 ring-line">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                        Mode HRD
                    </span>
                @else
                    <span class="badge bg-white text-ink-soft ring-1 ring-line">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Sisa cuti {{ $user->sisa_cuti }} hari
                    </span>
                    <span class="badge bg-white text-ink-soft ring-1 ring-line">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                        Masuk 08:00 WIB
                    </span>
                @endif
            </div>
        </section>

        @role('Karyawan')
            <livewire:attendance />
            <livewire:leave-request />
        @endrole

        @role('HRD')
            <livewire:hrd-dashboard />
            <livewire:leave-approvals />
        @endrole
    </div>
</x-app-layout>
