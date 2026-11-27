<?php

use Livewire\Volt\Component;
use App\Models\Attendance;
use Carbon\Carbon;

new class extends Component {
    public $todayAttendance;

    public function mount()
    {
        $this->loadAttendance();
    }

    public function loadAttendance()
    {
        // whereDate dipakai karena kolom `date` bertipe DATE: membandingkan langsung
        // dengan Carbon::today() mengirim 'Y-m-d H:i:s' sehingga tidak pernah cocok.
        $this->todayAttendance = Attendance::where('user_id', auth()->id())
            ->whereDate('date', Carbon::today())
            ->first();
    }

    private function office(): array
    {
        return config('hris.office');
    }

    public function with(): array
    {
        return ['office' => $this->office()];
    }

    // "18847 meter" -> "18,8 km"
    private function formatDistance(float $meters): string
    {
        return $meters >= 1000
            ? number_format($meters / 1000, 1, ',', '.') . ' km'
            : number_format($meters, 0, ',', '.') . ' m';
    }

    // Fungsi Matematika Haversine untuk hitung jarak dalam meter
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Radius bumi dalam meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    public function clockIn($lat = null, $lng = null, $photoData = null)
    {
        if ($this->todayAttendance) {
            $this->dispatch('notify', message: 'Anda sudah clock in hari ini.', type: 'error');
            return;
        }

        if ($lat === null || $lng === null) {
            $this->dispatch('notify', message: 'Gagal! Harap izinkan akses lokasi GPS Anda.', type: 'error');
            return;
        }

        // Selfie wajib: absensi tanpa foto tidak boleh tersimpan.
        if (!is_string($photoData) || !str_starts_with($photoData, 'data:image/') || !str_contains($photoData, ';base64,')) {
            $this->dispatch('notify', message: 'Gagal! Selfie wajib diambil sebelum clock in.', type: 'error');
            return;
        }

        $office = $this->office();
        $distance = $this->calculateDistance($lat, $lng, $office['latitude'], $office['longitude']);

        if ($distance > $office['radius']) {
            $this->dispatch('notify', message: 'Gagal! Anda di luar area ' . $office['name'] . ' (' . $this->formatDistance($distance) . ' dari titik kantor, batas ' . $this->formatDistance($office['radius']) . ').', type: 'error');
            return;
        }

        $now = Carbon::now();

        // Jaga-jaga bila absensi dibuat dari tab atau perangkat lain lebih dulu.
        if (Attendance::where('user_id', auth()->id())->whereDate('date', $now->toDateString())->exists()) {
            $this->loadAttendance();
            $this->dispatch('notify', message: 'Absensi hari ini sudah tercatat.', type: 'error');
            return;
        }

        // Simpan Foto Webcam
        $photoParts = explode(';base64,', $photoData);
        $imageTypeAux = explode('image/', $photoParts[0]);
        $imageType = $imageTypeAux[1] ?? 'jpg';
        $imageBase64 = base64_decode($photoParts[1]);
        $fileName = 'foto_absen_' . auth()->id() . '_' . time() . '.' . $imageType;

        \Illuminate\Support\Facades\Storage::disk('public')->put('attendances/' . $fileName, $imageBase64);
        $photoPath = 'attendances/' . $fileName;

        $standardTime = Carbon::today()->setHour(8)->setMinute(0)->setSecond(0);

        $lateMinutes = 0;
        $status = 'Hadir';

        if ($now->greaterThan($standardTime)) {
            $lateMinutes = $standardTime->diffInMinutes($now);
            $status = 'Telat';
        }

        Attendance::create([
            'user_id' => auth()->id(),
            'date' => $now->toDateString(),
            'clock_in' => $now->toTimeString(),
            'latitude' => $lat,
            'longitude' => $lng,
            'photo_path' => $photoPath,
            'late_minutes' => $lateMinutes,
            'status' => $status,
        ]);

        $this->loadAttendance();
        $this->dispatch('notify', message: 'Clock in berhasil. Jarak ' . $this->formatDistance($distance) . ' dari ' . $office['name'] . '.', type: 'success');
    }

    public function clockOut()
    {
        if (!$this->todayAttendance || $this->todayAttendance->clock_out) return;

        $this->todayAttendance->update([
            'clock_out' => Carbon::now()->toTimeString(),
        ]);

        $this->loadAttendance();
        $this->dispatch('notify', message: 'Clock out berhasil. Sampai besok!', type: 'success');
    }
}; ?>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_19rem]">
    <section class="card">
        <div class="card-head">
            <div>
                <p class="eyebrow">01 / Kehadiran</p>
                <h3 class="mt-1 text-lg font-semibold tracking-tight">Smart attendance</h3>
            </div>
            <span class="badge bg-brand-soft text-brand-ink ring-1 ring-brand/15">GPS + Selfie</span>
        </div>

        <div class="card-body">
            <div class="flex flex-wrap items-end justify-between gap-6 border-b border-line pb-6">
                <div>
                    <p class="font-mono text-[2.75rem] font-semibold leading-none tracking-tight text-ink"
                       x-data="{
                            time: '',
                            timer: null,
                            init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000); },
                            destroy() { clearInterval(this.timer); },
                            tick() { this.time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }); }
                       }"
                       x-text="time">--:--:--</p>
                    <p class="mt-2 text-sm text-muted">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="eyebrow">Jam masuk standar</p>
                    <p class="mt-1 font-mono text-xl font-semibold text-ink">08:00</p>
                    <p class="text-xs text-muted">WIB &middot; dihitung server</p>
                </div>
            </div>

            <div class="pt-6">
                @if(!$todayAttendance)
                    <div x-data="{
                            cameraOpen: false,
                            isLocating: false,
                            error: '',
                            stream: null,
                            openCamera() {
                                this.error = '';
                                this.cameraOpen = true;

                                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                                    this.handleCameraFail();
                                    return;
                                }

                                navigator.mediaDevices.getUserMedia({
                                    video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                                    audio: false
                                })
                                    .then(stream => {
                                        this.stream = stream;
                                        this.$refs.video.srcObject = stream;
                                    })
                                    .catch(() => this.handleCameraFail());
                            },
                            handleCameraFail() {
                                this.error = 'Kamera tidak terdeteksi atau izin ditolak. Selfie wajib diambil untuk melakukan absensi.';
                                this.closeCamera();
                            },
                            closeCamera() {
                                if (this.stream) {
                                    this.stream.getTracks().forEach(track => track.stop());
                                    this.stream = null;
                                }
                                this.cameraOpen = false;
                            },
                            async takeSnapshotAndLocate() {
                                const video = this.$refs.video;

                                if (!video || !video.videoWidth) {
                                    this.error = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
                                    return;
                                }

                                const maxWidth = 800;
                                const scale = Math.min(1, maxWidth / video.videoWidth);
                                const canvas = document.createElement('canvas');
                                canvas.width = Math.round(video.videoWidth * scale);
                                canvas.height = Math.round(video.videoHeight * scale);
                                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                                const photoDataUrl = canvas.toDataURL('image/jpeg', 0.8);

                                this.closeCamera();
                                this.error = '';
                                this.isLocating = true;

                                if (!navigator.geolocation) {
                                    this.error = 'Browser Anda tidak mendukung Geolocation.';
                                    this.isLocating = false;
                                    return;
                                }

                                navigator.geolocation.getCurrentPosition(
                                    async (position) => {
                                        try {
                                            await $wire.clockIn(position.coords.latitude, position.coords.longitude, photoDataUrl);
                                        } catch (e) {
                                            this.error = 'Gagal mengirim data absensi. Periksa koneksi lalu coba lagi.';
                                        } finally {
                                            this.isLocating = false;
                                        }
                                    },
                                    () => {
                                        this.error = 'Lokasi GPS tidak terdeteksi. Aktifkan izin lokasi lalu coba lagi.';
                                        this.isLocating = false;
                                    },
                                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                                );
                            },
                            destroy() {
                                if (this.stream) {
                                    this.stream.getTracks().forEach(track => track.stop());
                                }
                            }
                        }"
                        class="space-y-4">

                        <div x-show="!cameraOpen && !isLocating" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-medium text-ink">Belum ada catatan masuk</p>
                                <p class="mt-1 text-sm text-muted">Ambil selfie dan izinkan lokasi untuk mencatat kehadiran hari ini.</p>
                            </div>
                            <button type="button" x-on:click="openCamera" class="btn btn-primary shrink-0">
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M6.827 6.175A2.31 2.31 0 0 1 8.893 5.25h6.214a2.31 2.31 0 0 1 2.066 1.225l.194.39a2.31 2.31 0 0 0 2.066 1.225h.317A2.25 2.25 0 0 1 22 10.59v6.66A2.25 2.25 0 0 1 19.75 19.5H4.25A2.25 2.25 0 0 1 2 17.25v-6.66a2.25 2.25 0 0 1 2.25-2.25h.317a2.31 2.31 0 0 0 2.066-1.225l.194-.39ZM12 15.75a3.375 3.375 0 1 0 0-6.75 3.375 3.375 0 0 0 0 6.75Z" />
                                </svg>
                                Mulai absen
                            </button>
                        </div>

                        <div x-show="cameraOpen" x-cloak class="overflow-hidden rounded-lg border border-line bg-ink">
                            <div class="relative aspect-video bg-black">
                                <video x-ref="video" autoplay playsinline muted class="h-full w-full object-cover"></video>
                                <span class="absolute left-3 top-3 inline-flex items-center gap-2 rounded-full bg-ink/70 px-2.5 py-1 font-mono text-[10px] uppercase tracking-[0.14em] text-white backdrop-blur">
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                    Kamera aktif
                                </span>
                            </div>
                            <div class="flex flex-col gap-2 border-t border-line bg-white p-3 sm:flex-row">
                                <button type="button" x-on:click="takeSnapshotAndLocate" class="btn btn-primary flex-1">
                                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M6.827 6.175A2.31 2.31 0 0 1 8.893 5.25h6.214a2.31 2.31 0 0 1 2.066 1.225l.194.39a2.31 2.31 0 0 0 2.066 1.225h.317A2.25 2.25 0 0 1 22 10.59v6.66A2.25 2.25 0 0 1 19.75 19.5H4.25A2.25 2.25 0 0 1 2 17.25v-6.66a2.25 2.25 0 0 1 2.25-2.25h.317a2.31 2.31 0 0 0 2.066-1.225l.194-.39ZM12 15.75a3.375 3.375 0 1 0 0-6.75 3.375 3.375 0 0 0 0 6.75Z" />
                                    </svg>
                                    Ambil selfie &amp; clock in
                                </button>
                                <button type="button" x-on:click="closeCamera" class="btn btn-outline sm:w-auto">Batal</button>
                            </div>
                        </div>

                        <div x-show="isLocating" x-cloak class="flex items-center gap-3 rounded-lg border border-line bg-paper px-4 py-3 text-sm text-ink-soft">
                            <svg class="h-4 w-4 animate-spin text-brand" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                            </svg>
                            Memvalidasi lokasi dan menyimpan absensi...
                        </div>

                        <div x-show="error" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="error"></div>
                    </div>
                @elseif(!$todayAttendance->clock_out)
                    <div class="space-y-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border border-line bg-paper p-4">
                                <p class="eyebrow">Masuk</p>
                                <p class="mt-1.5 font-mono text-2xl font-semibold text-ink">{{ \Carbon\Carbon::parse($todayAttendance->clock_in)->format('H:i') }}</p>
                                <p class="mt-1 text-xs text-muted">Tercatat hari ini</p>
                            </div>
                            <div class="rounded-lg border border-line bg-paper p-4">
                                <p class="eyebrow">Keluar</p>
                                <p class="mt-1.5 font-mono text-2xl font-semibold text-slate-300">--:--</p>
                                <p class="mt-1 text-xs text-muted">Belum clock out</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="badge {{ $todayAttendance->status === 'Telat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $todayAttendance->status === 'Telat' ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                                {{ $todayAttendance->status }}
                                @if($todayAttendance->status === 'Telat')
                                    &middot; {{ $todayAttendance->late_minutes }} menit
                                @endif
                            </span>

                            <button wire:click="clockOut" class="btn btn-dark">
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span wire:loading.remove wire:target="clockOut">Clock out</span>
                                <span wire:loading wire:target="clockOut">Memproses...</span>
                            </button>
                        </div>

                        <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">
                            Titik absen {{ substr($todayAttendance->latitude, 0, 7) }}, {{ substr($todayAttendance->longitude, 0, 7) }}
                        </p>
                    </div>
                @else
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-5">
                        <div class="flex items-start gap-4">
                            @if($todayAttendance->photo_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($todayAttendance->photo_path) }}"
                                     alt="Foto absensi hari ini"
                                     class="h-16 w-16 shrink-0 rounded-lg border border-emerald-200 object-cover"
                                     onerror="this.style.display='none'">
                            @else
                                <span class="grid h-16 w-16 shrink-0 place-items-center rounded-lg bg-white text-emerald-600 ring-1 ring-emerald-200">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                </span>
                            @endif

                            <div>
                                <p class="font-semibold text-emerald-900">Absensi selesai</p>
                                <p class="mt-1 text-sm text-emerald-800">Terima kasih, kehadiran Anda sudah tercatat untuk hari ini.</p>
                                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 font-mono text-xs text-emerald-800">
                                    <span>Masuk {{ \Carbon\Carbon::parse($todayAttendance->clock_in)->format('H:i') }}</span>
                                    <span>Keluar {{ \Carbon\Carbon::parse($todayAttendance->clock_out)->format('H:i') }}</span>
                                    <span>{{ $todayAttendance->status }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <aside class="card self-start">
        <div class="card-head">
            <p class="eyebrow">Alur absensi</p>
            <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">3 langkah</span>
        </div>
        <div class="card-body space-y-5">
            <div class="flex gap-3">
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper font-mono text-[11px] font-semibold text-ink ring-1 ring-line">1</span>
                <div>
                    <p class="text-sm font-medium text-ink">Ambil selfie</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-muted">Kamera wajib aktif. Foto disimpan sebagai bukti kehadiran.</p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper font-mono text-[11px] font-semibold text-ink ring-1 ring-line">2</span>
                <div>
                    <p class="text-sm font-medium text-ink">Validasi lokasi</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-muted">
                        GPS dibandingkan dengan titik {{ $office['name'] }}
                        (radius {{ $office['radius'] >= 1000 ? number_format($office['radius'] / 1000, 0, ',', '.') . ' km' : $office['radius'] . ' m' }})
                        memakai rumus Haversine.
                    </p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper font-mono text-[11px] font-semibold text-ink ring-1 ring-line">3</span>
                <div>
                    <p class="text-sm font-medium text-ink">Tercatat</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-muted">Status hadir atau telat dihitung otomatis dari jam server.</p>
                </div>
            </div>

            <div class="rounded-lg border border-line bg-paper px-3 py-2.5">
                <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Catatan</p>
                <p class="mt-1 text-xs leading-relaxed text-ink-soft">Jam absensi mengikuti server, bukan jam perangkat Anda.</p>
            </div>
        </div>
    </aside>
</div>
