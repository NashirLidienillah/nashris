@props(['officeSetting' => null, 'employee' => null])

<div x-data="attendanceVerificationModal({
        clockInUrl: '{{ route('employee.attendance.clock-in') }}',
        clockOutUrl: '{{ route('employee.attendance.clock-out') }}',
        hasOfficeSetting: @js((bool) $officeSetting),
        officeName: @js($officeSetting?->office_name ?? 'Kantor Pusat NasHRIS'),
        officeLat: @js($officeSetting?->office_latitude ?? -6.033861),
        officeLng: @js($officeSetting?->office_longitude ?? 106.082417),
        allowedRadius: @js($officeSetting?->allowed_radius_meters ?? 100),
        requireSelfie: @js((bool) ($officeSetting?->require_selfie ?? true)),
        allowWfhBypass: @js((bool) ($officeSetting?->allow_wfh_bypass ?? true)),
        isWfhAllowed: @js((bool) ($employee?->is_wfh_allowed ?? false))
    })"
    @open-attendance-modal.window="openModal($event.detail.mode)"
    @keydown.escape.window="if (open) closeModal()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-sm">

    <div @click.away="closeModal()"
         class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 max-h-[92vh] overflow-y-auto">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between sticky top-0 z-10">
            <div>
                <h3 class="text-base font-bold text-slate-900" x-text="mode === 'clock-in' ? 'Verifikasi Presensi Masuk (Clock-In)' : 'Verifikasi Presensi Pulang (Clock-Out)'"></h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Verifikasi GPS &amp; kamera langsung untuk keamanan presensi.</p>
            </div>
            <button type="button" @click="closeModal()" aria-label="Tutup"
                    class="text-slate-400 hover:text-slate-600 p-2 min-h-[44px] min-w-[44px] flex items-center justify-center rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <form x-ref="attendanceForm" :action="mode === 'clock-in' ? clockInUrl : clockOutUrl" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="latitude" :value="lat ?? ''">
            <input type="hidden" name="longitude" :value="lng ?? ''">
            <input type="hidden" name="photo" :value="photoData ?? ''">
            <input type="hidden" name="device_hash" :value="deviceHash">

            <!-- 1. GPS Status Panel -->
            <div class="p-3.5 rounded-xl border text-xs"
                 :class="gpsStatusClass">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <div>
                            <div class="font-bold" x-text="gpsTitle"></div>
                            <div class="text-[11px] mt-0.5 opacity-90" x-text="gpsSubtitle"></div>
                        </div>
                    </div>
                    <button type="button" @click="requestGps()"
                            class="px-2.5 py-1 rounded-lg bg-white/80 hover:bg-white border border-current/20 font-semibold text-[11px] flex-shrink-0 transition">
                        Muat Ulang GPS
                    </button>
                </div>
            </div>

            <!-- 2. Live Webcam Preview -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Kamera Langsung (Live Selfie)</span>
                    <span x-show="cameraReady" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Kamera Aktif
                    </span>
                </div>

                <div class="relative w-full aspect-[4/3] bg-slate-900 rounded-xl overflow-hidden border border-slate-200 flex items-center justify-center">
                    <video x-ref="video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]" x-show="cameraReady"></video>
                    <canvas x-ref="canvas" class="hidden"></canvas>

                    <div x-show="!cameraReady && !cameraError" class="text-center text-slate-300 px-4">
                        <svg class="w-8 h-8 mx-auto mb-2 animate-pulse text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        <p class="text-xs font-medium">Mengaktifkan kamera perangkat...</p>
                    </div>

                    <div x-show="cameraError" x-cloak class="text-center text-rose-300 px-6">
                        <p class="text-xs font-bold mb-2" x-text="cameraError"></p>
                        <button type="button" @click="startCamera()"
                                class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold transition">
                            Coba Aktifkan Kamera Lagi
                        </button>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Unggah foto dari galeri dinonaktifkan. Foto diambil langsung saat tombol absen ditekan.</p>
            </div>

            <!-- 3. Optional Notes (Clock-In only) -->
            <div x-show="mode === 'clock-in'">
                <label for="attendance_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Catatan Kehadiran (Opsional)</label>
                <input type="text" id="attendance_notes" name="notes" x-model="notes" maxlength="255"
                       placeholder="Contoh: WFH koordinasi dengan tim / Hadir di kantor..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>

            <!-- Submit Error Message -->
            <div x-show="submitError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="submitError"></div>

            <!-- Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" @click="closeModal()"
                        class="px-4 py-2.5 min-h-[44px] rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="button"
                        @click="captureAndSubmit()"
                        :disabled="!canSubmit || submitting"
                        class="px-5 py-2.5 min-h-[44px] rounded-xl text-xs font-bold text-white shadow-md transition flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="mode === 'clock-in' ? 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20' : 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-text="submitting ? 'Memproses...' : 'Ambil Foto & Absen'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

@once
    @push('scripts')
        <script>
            function attendanceVerificationModal(config) {
                return {
                    open: false,
                    mode: 'clock-in',
                    clockInUrl: config.clockInUrl,
                    clockOutUrl: config.clockOutUrl,
                    hasOfficeSetting: config.hasOfficeSetting,
                    officeName: config.officeName,
                    officeLat: Number(config.officeLat),
                    officeLng: Number(config.officeLng),
                    allowedRadius: Number(config.allowedRadius),
                    requireSelfie: config.requireSelfie,
                    allowWfhBypass: config.allowWfhBypass,
                    isWfhAllowed: config.isWfhAllowed,

                    lat: null,
                    lng: null,
                    distanceMeters: null,
                    gpsLoading: false,
                    gpsError: null,

                    stream: null,
                    cameraReady: false,
                    cameraError: null,
                    photoData: null,
                    deviceHash: '',
                    notes: '',
                    submitting: false,
                    submitError: null,

                    init() {
                        this.deviceHash = this.computeDeviceHash();
                    },

                    computeDeviceHash() {
                        try {
                            const raw = [
                                navigator.userAgent || '',
                                screen.width + 'x' + screen.height,
                                Intl.DateTimeFormat().resolvedOptions().timeZone || '',
                                navigator.language || '',
                                navigator.hardwareConcurrency || ''
                            ].join('|');

                            let hash = 0;
                            for (let i = 0; i < raw.length; i++) {
                                const char = raw.charCodeAt(i);
                                hash = ((hash << 5) - hash) + char;
                                hash = hash & hash;
                            }
                            return 'DEV-' + Math.abs(hash).toString(16).toUpperCase();
                        } catch (e) {
                            return 'DEV-UNKNOWN';
                        }
                    },

                    openModal(mode) {
                        this.mode = mode || 'clock-in';
                        this.open = true;
                        this.submitError = null;
                        this.photoData = null;
                        this.submitting = false;
                        this.requestGps();
                        this.startCamera();
                    },

                    closeModal() {
                        this.open = false;
                        this.stopCamera();
                    },

                    haversineMeters(lat1, lng1, lat2, lng2) {
                        const R = 6371000;
                        const toRad = (deg) => deg * Math.PI / 180;
                        const dLat = toRad(lat2 - lat1);
                        const dLng = toRad(lng2 - lng1);
                        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                                  Math.sin(dLng / 2) * Math.sin(dLng / 2);
                        const c = 2 * Math.asin(Math.sqrt(a));
                        return Math.round(R * c);
                    },

                    requestGps() {
                        if (!navigator.geolocation) {
                            this.gpsError = 'Browser Anda tidak mendukung Geolocation.';
                            return;
                        }
                        this.gpsLoading = true;
                        this.gpsError = null;

                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.gpsLoading = false;
                                this.lat = pos.coords.latitude;
                                this.lng = pos.coords.longitude;
                                this.distanceMeters = this.haversineMeters(this.lat, this.lng, this.officeLat, this.officeLng);
                            },
                            (err) => {
                                this.gpsLoading = false;
                                this.gpsError = err.message || 'Izin lokasi ditolak. Aktifkan GPS browser untuk absen.';
                            },
                            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                        );
                    },

                    async startCamera() {
                        this.stopCamera();
                        this.cameraReady = false;
                        this.cameraError = null;

                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            this.cameraError = 'Browser Anda tidak mendukung akses kamera langsung.';
                            return;
                        }

                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                                audio: false
                            });
                            this.$nextTick(() => {
                                if (this.$refs.video) {
                                    this.$refs.video.srcObject = this.stream;
                                    this.cameraReady = true;
                                }
                            });
                        } catch (err) {
                            this.cameraError = 'Izin kamera ditolak atau kamera tidak tersedia: ' + (err.message || '');
                        }
                    },

                    stopCamera() {
                        if (this.stream) {
                            this.stream.getTracks().forEach(track => track.stop());
                            this.stream = null;
                        }
                        this.cameraReady = false;
                    },

                    get isWithinRadius() {
                        if (this.distanceMeters === null) return false;
                        return this.distanceMeters <= this.allowedRadius || (this.allowWfhBypass && this.isWfhAllowed);
                    },

                    get canSubmit() {
                        const gpsOk = this.lat !== null && this.lng !== null && this.isWithinRadius;
                        const camOk = !this.requireSelfie || this.cameraReady;
                        return gpsOk && camOk;
                    },

                    get gpsStatusClass() {
                        if (this.gpsLoading) return 'bg-slate-50 border-slate-200 text-slate-700';
                        if (this.gpsError) return 'bg-rose-50 border-rose-200 text-rose-700';
                        if (this.distanceMeters === null) return 'bg-slate-50 border-slate-200 text-slate-700';
                        if (this.distanceMeters <= this.allowedRadius) return 'bg-emerald-50 border-emerald-200 text-emerald-800';
                        if (this.allowWfhBypass && this.isWfhAllowed) return 'bg-sky-50 border-sky-200 text-sky-800';
                        return 'bg-rose-50 border-rose-200 text-rose-800';
                    },

                    get gpsTitle() {
                        if (this.gpsLoading) return 'Mengambil titik lokasi GPS...';
                        if (this.gpsError) return 'Lokasi GPS Tidak Tersedia';
                        if (this.distanceMeters === null) return 'Menunggu Koordinat GPS';
                        if (this.distanceMeters <= this.allowedRadius) return `Lokasi Valid (${this.distanceMeters}m dari ${this.officeName})`;
                        if (this.allowWfhBypass && this.isWfhAllowed) return `Mode WFH Aktif (${this.distanceMeters}m dari kantor)`;
                        return `Di Luar Radius Kantor (${this.distanceMeters}m / Maks ${this.allowedRadius}m)`;
                    },

                    get gpsSubtitle() {
                        if (this.gpsLoading) return 'Pastikan GPS perangkat aktif dan izinkan akses lokasi.';
                        if (this.gpsError) return this.gpsError;
                        if (this.distanceMeters === null) return 'Klik Muat Ulang GPS jika belum muncul.';
                        if (this.distanceMeters <= this.allowedRadius) return `Anda berada di dalam radius geofence ${this.allowedRadius} meter.`;
                        if (this.allowWfhBypass && this.isWfhAllowed) return 'Akun Anda memiliki izin WFH untuk melakukan presensi dari jarak jauh.';
                        return 'Anda harus berada di dalam radius kantor untuk melakukan presensi.';
                    },

                    captureAndSubmit() {
                        if (!this.canSubmit || this.submitting) return;
                        this.submitError = null;

                        if (this.cameraReady && this.$refs.video && this.$refs.canvas) {
                            const video = this.$refs.video;
                            const canvas = this.$refs.canvas;
                            const width = video.videoWidth || 640;
                            const height = video.videoHeight || 480;
                            canvas.width = width;
                            canvas.height = height;

                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(video, 0, 0, width, height);
                            this.photoData = canvas.toDataURL('image/jpeg', 0.8);
                        }

                        if (this.requireSelfie && !this.photoData) {
                            this.submitError = 'Gagal menangkap foto dari kamera. Pastikan kamera aktif.';
                            return;
                        }

                        this.submitting = true;
                        this.stopCamera();
                        this.$nextTick(() => {
                            this.$refs.attendanceForm.submit();
                        });
                    }
                };
            }
        </script>
    @endpush
@endonce
