<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">Akun / Profil</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">Profil</h1>
        </div>
    </x-slot>

    @php
        $user = auth()->user();
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div class="space-y-6">
        <section class="card flex flex-wrap items-center gap-5 p-5 sm:p-6">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-ink font-mono text-base font-semibold text-white">{{ $initials }}</span>
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-lg font-semibold tracking-tight text-ink">{{ $user->name }}</h2>
                <p class="truncate text-sm text-muted">{{ $user->email }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="badge bg-white text-ink-soft ring-1 ring-line">{{ $user->getRoleNames()->first() ?? 'User' }}</span>
                <span class="badge bg-emerald-100 text-emerald-800">{{ $user->sisa_cuti }} hari cuti</span>
                <span class="badge bg-white text-ink-soft ring-1 ring-line">Sejak {{ $user->created_at->format('M Y') }}</span>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="card card-body">
                <livewire:profile.update-profile-information-form />
            </section>

            <section class="card card-body">
                <livewire:profile.update-password-form />
            </section>
        </div>

        <section class="card card-body border-red-200">
            <livewire:profile.delete-user-form />
        </section>
    </div>
</x-app-layout>
