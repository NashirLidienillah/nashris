<x-app-layout title="Pengaturan Lokasi Absensi & Geofencing">
    <x-slot name="breadcrumb">
        <a href="{{ route('hr.dashboard') }}" class="hover:text-slate-600 transition">Dashboard HR</a>
        <span>&rsaquo;</span>
        <span class="text-slate-700">Pengaturan Lokasi Absensi</span>
    </x-slot>

    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <style>
            .leaflet-container {
                z-index: 10 !important;
                font-family: inherit;
            }
        </style>
    @endpush

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">Pengaturan Lokasi Kantor & Geofencing</h2>
            <p class="text-xs text-slate-500 mt-1">Tentukan titik koordinat pusat kantor, radius toleransi presensi, dan kebijakan verifikasi selfie anti-kecurangan.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
         x-data="officeGeofenceMap({
             lat: {{ old('office_latitude', $setting->office_latitude ?? -6.033861) }},
             lng: {{ old('office_longitude', $setting->office_longitude ?? 106.082417) }},
             radius: {{ old('allowed_radius_meters', $setting->allowed_radius_meters ?? 100) }}
         })">

        <!-- Left: Interactive Leaflet Map -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Peta Interaktif Geofence</h3>
                    <p class="text-[11px] text-slate-500">Klik peta atau geser pin biru untuk menentukan titik pusat kantor.</p>
                </div>
                <button type="button"
                        @click="locateMe()"
                        :disabled="locating"
                        class="inline-flex items-center justify-center gap-2 px-3.5 py-2 min-h-[40px] rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-xs font-bold transition disabled:opacity-60">
                    <svg class="w-4 h-4" :class="{ 'animate-spin': locating }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" x-show="false" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-text="locating ? 'Mencari GPS...' : 'Ambil Koordinat Lokasi Saya Saat Ini'"></span>
                </button>
            </div>

            <div class="relative w-full h-[380px] sm:h-[460px] bg-slate-100">
                <div id="office-map" class="w-full h-full"></div>
            </div>

            <div x-show="geoMessage" x-cloak class="px-5 py-2.5 text-xs border-t border-slate-100"
                 :class="geoError ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                 x-text="geoMessage"></div>
        </div>

        <!-- Right: Office Settings Form -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-3 border-b border-slate-100 mb-5">Konfigurasi Parameter</h3>

            <form action="{{ route('hr.office-settings.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="office_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Kantor / Lokasi</label>
                    <input type="text" id="office_name" name="office_name"
                           value="{{ old('office_name', $setting->office_name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="office_latitude" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" id="office_latitude" name="office_latitude"
                               x-model.number="lat" @input="syncFromInputs()" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-mono font-medium text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="office_longitude" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" id="office_longitude" name="office_longitude"
                               x-model.number="lng" @input="syncFromInputs()" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-mono font-medium text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="allowed_radius_meters" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Radius (Meter)
                        <span class="text-indigo-600 font-mono ml-1" x-text="'(' + (radius || 0) + 'm)'"></span>
                    </label>
                    <input type="number" id="allowed_radius_meters" name="allowed_radius_meters"
                           x-model.number="radius" @input="syncRadius()" min="10" max="50000" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-mono font-medium text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <p class="text-[11px] text-slate-500 mt-1">Batas jarak maksimal dari titik kantor agar karyawan diperbolehkan absen.</p>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <label class="flex items-start gap-3 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 transition">
                        <input type="checkbox" name="require_selfie" value="1"
                               {{ old('require_selfie', $setting->require_selfie) ? 'checked' : '' }}
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900">Wajibkan Verifikasi Foto Selfie (Live Webcam)</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Karyawan wajib mengambil foto langsung dari kamera saat Clock-In & Clock-Out.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 transition">
                        <input type="checkbox" name="allow_wfh_bypass" value="1"
                               {{ old('allow_wfh_bypass', $setting->allow_wfh_bypass) ? 'checked' : '' }}
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900">Izinkan Bypass Radius bagi Karyawan WFH</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Karyawan yang memiliki izin WFH di profilnya dapat absen dari luar radius kantor.</span>
                        </div>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <button type="submit"
                            class="w-full py-2.5 px-5 min-h-[44px] rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md shadow-indigo-600/20 transition active:scale-95">
                        Simpan Pengaturan Lokasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            function officeGeofenceMap(initial) {
                return {
                    lat: Number(initial.lat) || -6.033861,
                    lng: Number(initial.lng) || 106.082417,
                    radius: Number(initial.radius) || 100,
                    locating: false,
                    geoMessage: '',
                    geoError: false,
                    map: null,
                    marker: null,
                    circle: null,

                    init() {
                        this.$nextTick(() => {
                            this.map = L.map('office-map').setView([this.lat, this.lng], 17);

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; OpenStreetMap contributors'
                            }).addTo(this.map);

                            this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                            this.circle = L.circle([this.lat, this.lng], {
                                color: '#4f46e5',
                                fillColor: '#6366f1',
                                fillOpacity: 0.18,
                                weight: 2,
                                radius: this.radius
                            }).addTo(this.map);

                            this.marker.on('dragend', (e) => {
                                const pos = e.target.getLatLng();
                                this.updatePosition(pos.lat, pos.lng, false);
                            });

                            this.map.on('click', (e) => {
                                this.updatePosition(e.latlng.lat, e.latlng.lng, false);
                            });
                        });
                    },

                    updatePosition(newLat, newLng, panMap = true) {
                        this.lat = Number(Number(newLat).toFixed(7));
                        this.lng = Number(Number(newLng).toFixed(7));

                        if (this.marker) this.marker.setLatLng([this.lat, this.lng]);
                        if (this.circle) this.circle.setLatLng([this.lat, this.lng]);
                        if (panMap && this.map) this.map.setView([this.lat, this.lng], 17);
                    },

                    syncFromInputs() {
                        if (!isNaN(this.lat) && !isNaN(this.lng) && this.marker && this.circle) {
                            this.marker.setLatLng([this.lat, this.lng]);
                            this.circle.setLatLng([this.lat, this.lng]);
                            this.map.panTo([this.lat, this.lng]);
                        }
                    },

                    syncRadius() {
                        const r = Math.max(10, Number(this.radius) || 10);
                        if (this.circle) {
                            this.circle.setRadius(r);
                        }
                    },

                    locateMe() {
                        if (!navigator.geolocation) {
                            this.geoError = true;
                            this.geoMessage = 'Browser Anda tidak mendukung fitur Geolocation.';
                            return;
                        }

                        this.locating = true;
                        this.geoMessage = '';
                        this.geoError = false;

                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                this.locating = false;
                                this.updatePosition(position.coords.latitude, position.coords.longitude, true);
                                this.geoError = false;
                                this.geoMessage = `Koordinat perangkat berhasil diambil (Akurasi: ±${Math.round(position.coords.accuracy)} meter).`;
                            },
                            (error) => {
                                this.locating = false;
                                this.geoError = true;
                                this.geoMessage = 'Gagal mengambil lokasi GPS: ' + (error.message || 'Pastikan izin lokasi diaktifkan.');
                            },
                            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                        );
                    }
                };
            }
        </script>
    @endpush
</x-app-layout>
