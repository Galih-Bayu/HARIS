<?php

use Livewire\Volt\Component;
use App\Models\Leave;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

new class extends Component {
    public string $type = 'Tahunan';
    public string $start_date = '';
    public string $end_date = '';
    public string $reason = '';

    public function with(): array
    {
        $minDate = $this->type === 'Tahunan'
            ? Carbon::now()->addDays(7)->toDateString()
            : ''; // Bebas jika sakit

        return [
            'minDate' => $minDate,
            'myLeaves' => Leave::where('user_id', auth()->id())->latest()->get(),
            'sisaCuti' => auth()->user()->sisa_cuti,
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

    public function submit(): void
    {
        // Simulasi Form Request strict validation rules
        $rules = [
            'type' => ['required', 'string', Rule::in(['Tahunan', 'Sakit'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5'],
        ];

        // Validasi ekstra: Cuti tahunan minimal H-7
        if ($this->type === 'Tahunan') {
            $rules['start_date'][] = 'after_or_equal:' . Carbon::now()->addDays(7)->toDateString();
        }

        $this->validate($rules);

        // Hitung durasi hari kerja (tidak termasuk minggu & libur nasional)
        $days = $this->getWorkingDays($this->start_date, $this->end_date);

        if ($this->type === 'Tahunan' && $days > auth()->user()->sisa_cuti) {
            $this->addError('start_date', 'Durasi cuti melebihi sisa kuota cuti Anda!');
            return;
        }

        Leave::create([
            'user_id' => auth()->id(),
            'type' => $this->type,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'reason' => $this->reason,
            'status' => 'Pending',
        ]);

        $this->reset(['start_date', 'end_date', 'reason']);
        $this->dispatch('notify', message: 'Pengajuan cuti berhasil dikirim.', type: 'success');
    }
}; ?>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">02 / Cuti</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Ajukan cuti</h3>
            </div>
            <span class="badge bg-white text-ink-soft ring-1 ring-line">Maks. 12 hari / tahun</span>
        </div>

        <div class="card-body">
            <div class="rounded-lg bg-ink p-4 text-white">
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-white/60">Sisa cuti tahunan</p>
                <div class="mt-2 flex items-end justify-between gap-4">
                    <p class="font-mono text-4xl font-semibold leading-none">{{ $sisaCuti }}<span class="ml-1.5 text-sm font-normal text-white/60">hari</span></p>
                    <p class="pb-1 text-xs text-white/60">dari 12 hari</p>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/15">
                    <div class="h-full rounded-full bg-white" style="width: {{ max(0, min(100, ($sisaCuti / 12) * 100)) }}%"></div>
                </div>
            </div>

            <form wire:submit="submit" class="mt-6 space-y-5">
                <fieldset>
                    <legend class="label">Jenis cuti</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" wire:model.live="type" value="Tahunan" class="peer sr-only">
                            <span class="flex h-full flex-col rounded-lg border border-line bg-white px-3 py-3 transition-colors peer-checked:border-brand peer-checked:bg-brand-soft peer-focus-visible:ring-2 peer-focus-visible:ring-brand peer-focus-visible:ring-offset-2">
                                <span class="text-sm font-semibold text-ink">Tahunan</span>
                                <span class="mt-0.5 text-xs text-muted">Minimal H-7</span>
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" wire:model.live="type" value="Sakit" class="peer sr-only">
                            <span class="flex h-full flex-col rounded-lg border border-line bg-white px-3 py-3 transition-colors peer-checked:border-brand peer-checked:bg-brand-soft peer-focus-visible:ring-2 peer-focus-visible:ring-brand peer-focus-visible:ring-offset-2">
                                <span class="text-sm font-semibold text-ink">Sakit / darurat</span>
                                <span class="mt-0.5 text-xs text-muted">Bebas H-7</span>
                            </span>
                        </label>
                    </div>
                    @error('type') <p class="error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="label">Tanggal mulai</label>
                        <input id="start_date" type="date" wire:model="start_date" min="{{ $minDate }}" class="input">
                        @error('start_date') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="end_date" class="label">Tanggal selesai</label>
                        <input id="end_date" type="date" wire:model="end_date" min="{{ $start_date ?: $minDate }}" class="input">
                        @error('end_date') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="reason" class="label">Alasan</label>
                    <textarea id="reason" wire:model="reason" rows="3" class="input" placeholder="Jelaskan alasan pengajuan cuti..."></textarea>
                    <p class="help">Minimal 5 karakter. Alasan akan terlihat oleh HRD.</p>
                    @error('reason') <p class="error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Kirim pengajuan</span>
                    <span wire:loading wire:target="submit">Memproses...</span>
                </button>
            </form>
        </div>
    </section>

    <section class="card self-start">
        <div class="card-head">
            <div>
                <p class="eyebrow">Riwayat</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Pengajuan Anda</h3>
            </div>
            <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">{{ $myLeaves->count() }} entri</span>
        </div>

        <div class="max-h-[32rem] divide-y divide-line overflow-y-auto">
            @forelse($myLeaves as $leave)
                @php
                    $tone = match ($leave->status) {
                        'Pending' => 'bg-amber-100 text-amber-800',
                        'Approved' => 'bg-emerald-100 text-emerald-800',
                        default => 'bg-red-100 text-red-800',
                    };
                @endphp
                <div class="px-5 py-4 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ $leave->type }}</p>
                            <p class="mt-0.5 font-mono text-xs text-muted">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('d M') }}
                                &ndash;
                                {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                            </p>
                        </div>
                        <span class="badge {{ $tone }}">{{ $leave->status }}</span>
                    </div>
                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-soft">"{{ $leave->reason }}"</p>
                </div>
            @empty
                <div class="px-5 py-12 text-center sm:px-6">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-paper text-muted ring-1 ring-line">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-medium text-ink">Belum ada pengajuan</p>
                    <p class="mt-1 text-sm text-muted">Riwayat cuti Anda akan muncul di sini.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
