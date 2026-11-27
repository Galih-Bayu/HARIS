<?php

use Livewire\Volt\Component;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use Carbon\Carbon;

new class extends Component {
    public function with(): array
    {
        $today = Carbon::today();

        $totalKaryawan = User::role('Karyawan')->count();
        $hadirHariIni = Attendance::whereDate('date', $today)->count();
        $telatHariIni = Attendance::whereDate('date', $today)->where('status', 'Telat')->count();
        $cutiHariIni = Leave::where('status', 'Approved')
                            ->whereDate('start_date', '<=', $today)
                            ->whereDate('end_date', '>=', $today)
                            ->count();

        return [
            'stats' => [
                'totalKaryawan' => $totalKaryawan,
                'hadirHariIni' => $hadirHariIni,
                'telatHariIni' => $telatHariIni,
                'cutiHariIni' => $cutiHariIni,
                'belumAbsen' => max(0, $totalKaryawan - $hadirHariIni - $cutiHariIni),
                'tepatWaktu' => max(0, $hadirHariIni - $telatHariIni),
            ],
        ];
    }
}; ?>

@php
    $cards = [
        [
            'label' => 'Total karyawan',
            'value' => $stats['totalKaryawan'],
            'hint' => 'Akun aktif',
            'card' => 'border-ink bg-ink text-white',
            'labelClass' => 'text-white/60',
            'hintClass' => 'text-white/60',
        ],
        [
            'label' => 'Hadir hari ini',
            'value' => $stats['hadirHariIni'],
            'hint' => 'Sudah clock in',
            'card' => '',
            'labelClass' => '',
            'hintClass' => '',
        ],
        [
            'label' => 'Terlambat',
            'value' => $stats['telatHariIni'],
            'hint' => 'Lewat 08:00 WIB',
            'card' => '',
            'labelClass' => '',
            'hintClass' => '',
        ],
        [
            'label' => 'Cuti hari ini',
            'value' => $stats['cutiHariIni'],
            'hint' => 'Sedang berlangsung',
            'card' => '',
            'labelClass' => '',
            'hintClass' => '',
        ],
        [
            'label' => 'Belum absen',
            'value' => $stats['belumAbsen'],
            'hint' => 'Belum ada catatan',
            'card' => '',
            'labelClass' => '',
            'hintClass' => '',
        ],
    ];

    $chartRows = [
        ['label' => 'Tepat waktu', 'value' => $stats['tepatWaktu'], 'color' => '#15803D'],
        ['label' => 'Terlambat', 'value' => $stats['telatHariIni'], 'color' => '#B45309'],
        ['label' => 'Cuti', 'value' => $stats['cutiHariIni'], 'color' => '#1D4ED8'],
        ['label' => 'Belum absen', 'value' => $stats['belumAbsen'], 'color' => '#CBD5E1'],
    ];

    $calendarEvents = Leave::with('user')
        ->where('status', 'Approved')
        ->get()
        ->map(fn ($leave) => [
            'title' => $leave->user->name . ' (' . $leave->type . ')',
            'start' => $leave->start_date,
            'end' => Carbon::parse($leave->end_date)->addDay()->toDateString(),
            'color' => $leave->type === 'Tahunan' ? '#1D4ED8' : '#C2410C',
            'allDay' => true,
        ])
        ->values();
@endphp

<div class="space-y-6">
    <section>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow">Ringkasan tim</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Kehadiran hari ini</h3>
            </div>
            <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-muted">
                {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}
            </p>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
            @foreach($cards as $card)
                <div class="card p-4 {{ $card['card'] }}">
                    <p class="font-mono text-[10px] uppercase tracking-[0.16em] {{ $card['labelClass'] ?: 'text-muted' }}">{{ $card['label'] }}</p>
                    <p class="mt-2 font-mono text-3xl font-semibold leading-none">{{ $card['value'] }}</p>
                    <p class="mt-2 text-xs {{ $card['hintClass'] ?: 'text-muted' }}">{{ $card['hint'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">Analitik</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Distribusi kehadiran</h3>
            </div>
            <span class="badge bg-white text-ink-soft ring-1 ring-line">{{ $stats['hadirHariIni'] }} / {{ $stats['totalKaryawan'] }} clock in</span>
        </div>

        <div class="card-body">
            <div class="grid items-center gap-6 md:grid-cols-[15rem_minmax(0,1fr)]">
                <div class="relative mx-auto h-56 w-56"
                     x-data="{
                        init() {
                            window.loadAnalytics().then(({ Chart }) => {
                                new Chart(this.$refs.chart, {
                                    type: 'doughnut',
                                    data: {
                                        labels: @js(array_column($chartRows, 'label')),
                                        datasets: [{
                                            data: @js(array_column($chartRows, 'value')),
                                            backgroundColor: @js(array_column($chartRows, 'color')),
                                            borderWidth: 0,
                                            hoverOffset: 4
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        cutout: '72%',
                                        plugins: {
                                            legend: { display: false },
                                            tooltip: { displayColors: false }
                                        }
                                    }
                                });
                            }).catch((error) => console.error('Gagal memuat grafik', error));
                        }
                     }">
                    <canvas x-ref="chart"
                            role="img"
                            aria-label="Distribusi kehadiran hari ini: {{ $stats['tepatWaktu'] }} tepat waktu, {{ $stats['telatHariIni'] }} terlambat, {{ $stats['cutiHariIni'] }} cuti, {{ $stats['belumAbsen'] }} belum absen."></canvas>

                    <div class="pointer-events-none absolute inset-0 grid place-items-center">
                        <div class="text-center">
                            <p class="font-mono text-3xl font-semibold leading-none text-ink">{{ $stats['hadirHariIni'] }}</p>
                            <p class="mt-1 font-mono text-[9px] uppercase tracking-[0.18em] text-muted">Clock in</p>
                        </div>
                    </div>
                </div>

                <div>
                    <ul class="divide-y divide-line">
                        @foreach($chartRows as $row)
                            <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                <span class="flex items-center gap-2.5 text-sm text-ink-soft">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $row['color'] }}"></span>
                                    {{ $row['label'] }}
                                </span>
                                <span class="font-mono text-sm font-semibold text-ink">{{ $row['value'] }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-5 rounded-lg border border-line bg-paper px-4 py-3">
                        <p class="text-xs leading-relaxed text-muted">
                            <span class="font-semibold text-ink">{{ $stats['belumAbsen'] }} karyawan</span> belum memiliki catatan absensi hari ini. Angka dihitung dari total karyawan dikurangi yang hadir dan cuti.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">Kalender</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Cuti disetujui</h3>
            </div>
            <div class="flex flex-wrap items-center gap-3 font-mono text-[10px] uppercase tracking-[0.14em] text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-brand"></span>Tahunan</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-accent"></span>Sakit</span>
            </div>
        </div>

        <div class="card-body">
            <div x-data="{
                    init() {
                        window.loadAnalytics().then(({ Calendar }) => {
                            const calendar = new Calendar(this.$refs.calendar, {
                                initialView: 'dayGridMonth',
                                height: 560,
                                locale: 'id',
                                firstDay: 1,
                                headerToolbar: {
                                    left: 'prev,next today',
                                    center: 'title',
                                    right: 'dayGridMonth,listMonth'
                                },
                                buttonText: { today: 'Hari ini' },
                                dayMaxEvents: 3,
                                events: @js($calendarEvents)
                            });
                            calendar.render();
                        }).catch((error) => console.error('Gagal memuat kalender', error));
                    }
                }"
                x-ref="calendar"
                style="--fc-border-color: #DCDCD4; --fc-page-bg-color: #ffffff; --fc-neutral-bg-color: #F4F4F1; --fc-today-bg-color: #EEF2FF; --fc-button-bg-color: #151A21; --fc-button-border-color: #151A21; --fc-button-hover-bg-color: #39424E; --fc-button-hover-border-color: #39424E; --fc-button-active-bg-color: #1D4ED8; --fc-button-active-border-color: #1D4ED8; --fc-event-bg-color: #1D4ED8; --fc-event-border-color: #1D4ED8;"></div>
        </div>
    </section>
</div>
