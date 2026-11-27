<?php

use Livewire\Volt\Component;
use App\Models\Leave;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

new class extends Component {

    public function with(): array
    {
        $pending = Leave::with('user')->where('status', 'Pending')->oldest()->get();

        $pending->each(function ($leave) {
            $leave->setAttribute('working_days', $this->getWorkingDays($leave->start_date, $leave->end_date));
        });

        return [
            'pendingLeaves' => $pending,
            'historyLeaves' => Leave::with('user')->where('status', '!=', 'Pending')->latest()->take(10)->get(),
        ];
    }

    private function getWorkingDays($startDate, $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $days = 0;

        // Contoh daftar libur nasional. (Idealnya disimpan di database)
        $nationalHolidays = [
            '2026-01-01', '2026-08-17', '2026-12-25'
        ];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (!$date->isSunday() && !in_array($date->format('Y-m-d'), $nationalHolidays)) {
                $days++;
            }
        }
        return $days;
    }

    public function approve(int $leaveId): void
    {
        $leave = Leave::with('user')->findOrFail($leaveId);
        $days = $this->getWorkingDays($leave->start_date, $leave->end_date);

        if ($leave->type === 'Tahunan' && $leave->user->sisa_cuti < $days) {
            $this->dispatch('notify', message: 'Gagal! Kuota cuti karyawan tidak mencukupi.', type: 'error');
            return;
        }

        // Database Transaction untuk keamanan potong saldo
        DB::transaction(function () use ($leave, $days) {
            $leave->update(['status' => 'Approved']);

            if ($leave->type === 'Tahunan') {
                $leave->user->decrement('sisa_cuti', $days);
            }
        });

        $this->dispatch('notify', message: 'Cuti disetujui. Kuota karyawan otomatis terpotong.', type: 'success');
    }

    public function reject(int $leaveId): void
    {
        $leave = Leave::findOrFail($leaveId);
        $leave->update(['status' => 'Rejected']);

        $this->dispatch('notify', message: 'Pengajuan cuti ditolak.', type: 'success');
    }
}; ?>

<div class="space-y-6">
    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">03 / Persetujuan</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Menunggu persetujuan</h3>
            </div>
            <span class="badge {{ $pendingLeaves->count() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-white text-ink-soft ring-1 ring-line' }}">
                {{ $pendingLeaves->count() }} pengajuan
            </span>
        </div>

        <div class="divide-y divide-line">
            @forelse($pendingLeaves as $leave)
                @php
                    $initials = collect(explode(' ', trim($leave->user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <div class="grid gap-4 px-5 py-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                    <div class="flex gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-paper font-mono text-[11px] font-semibold text-ink ring-1 ring-line">{{ $initials }}</span>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p class="text-sm font-semibold text-ink">{{ $leave->user->name }}</p>
                                <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Sisa {{ $leave->user->sisa_cuti }} hari</span>
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <span class="badge {{ $leave->type === 'Tahunan' ? 'bg-brand-soft text-brand-ink' : 'bg-orange-100 text-orange-800' }}">{{ $leave->type }}</span>
                                <span class="font-mono text-xs text-muted">
                                    {{ \Carbon\Carbon::parse($leave->start_date)->format('d M') }}
                                    &ndash;
                                    {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                                </span>
                                <span class="text-xs text-muted">&middot; {{ $leave->working_days }} hari kerja</span>
                            </div>

                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-soft">"{{ $leave->reason }}"</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pl-[3.25rem] lg:pl-0">
                        <button wire:click="approve({{ $leave->id }})"
                                wire:loading.attr="disabled"
                                wire:target="approve"
                                class="btn bg-emerald-600 text-white hover:bg-emerald-700">
                            <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            Setujui
                        </button>
                        <button wire:click="reject({{ $leave->id }})"
                                wire:loading.attr="disabled"
                                wire:target="reject"
                                class="btn btn-outline text-red-600 hover:bg-red-50">
                            <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                            Tolak
                        </button>
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center sm:px-6">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-medium text-ink">Tidak ada pengajuan pending</p>
                    <p class="mt-1 text-sm text-muted">Semua pengajuan cuti sudah ditinjau.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">Arsip</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Riwayat persetujuan</h3>
            </div>
            <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">10 terakhir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-paper/60">
                    <tr>
                        <th scope="col" class="table-th">Karyawan</th>
                        <th scope="col" class="table-th">Durasi</th>
                        <th scope="col" class="table-th">Jenis</th>
                        <th scope="col" class="table-th">Status</th>
                        <th scope="col" class="table-th">Ditinjau</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($historyLeaves as $history)
                        <tr class="table-row">
                            <td class="table-td whitespace-nowrap font-medium text-ink">{{ $history->user->name }}</td>
                            <td class="table-td whitespace-nowrap font-mono text-xs">
                                {{ \Carbon\Carbon::parse($history->start_date)->format('d M') }}
                                &ndash;
                                {{ \Carbon\Carbon::parse($history->end_date)->format('d M Y') }}
                            </td>
                            <td class="table-td whitespace-nowrap">{{ $history->type }}</td>
                            <td class="table-td whitespace-nowrap">
                                <span class="badge {{ $history->status === 'Approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $history->status }}
                                </span>
                            </td>
                            <td class="table-td whitespace-nowrap text-xs text-muted">{{ $history->updated_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-muted">Belum ada riwayat persetujuan cuti.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
