<div x-data="{
        open: false,
        proof: {
            employeeName: '',
            employeeCode: '',
            date: '',
            clockIn: '',
            clockOut: '',
            clockInLat: null,
            clockInLng: null,
            clockInDistance: null,
            clockInPhotoUrl: null,
            clockOutLat: null,
            clockOutLng: null,
            clockOutDistance: null,
            clockOutPhotoUrl: null,
            ipAddress: '',
            isSuspicious: false,
            suspiciousReason: ''
        }
    }"
    @open-proof-modal.window="proof = $event.detail; open = true;"
    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-sm">

    <div @click.away="open = false"
         class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 max-h-[92vh] overflow-y-auto">

        <!-- Header -->
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between sticky top-0 z-10">
            <div>
                <h3 class="text-base font-bold text-slate-900">Bukti Verifikasi Presensi</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    <span class="font-semibold text-slate-700" x-text="proof.employeeName"></span>
                    (<span class="font-mono" x-text="proof.employeeCode"></span>) &bull;
                    <span x-text="proof.date"></span>
                </p>
            </div>
            <button type="button" @click="open = false" aria-label="Tutup"
                    class="text-slate-400 hover:text-slate-600 p-2 min-h-[44px] min-w-[44px] flex items-center justify-center rounded-lg">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <div class="p-6 space-y-5">
            <!-- Suspicious Alert -->
            <div x-show="proof.isSuspicious" x-cloak
                 class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
                <svg class="w-4 h-4 mt-0.5 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <div class="font-bold text-rose-900">Peringatan Anomali (Perlu Tinjauan)</div>
                    <div class="mt-0.5" x-text="proof.suspiciousReason || 'Terindikasi penggunaan perangkat atau IP yang sama oleh akun lain.'"></div>
                </div>
            </div>

            <!-- Metadata Bar -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Jam Masuk Server</span>
                    <span class="font-mono font-bold text-slate-900 text-sm mt-0.5 block" x-text="proof.clockIn || '--:--'"></span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Jam Keluar Server</span>
                    <span class="font-mono font-bold text-slate-900 text-sm mt-0.5 block" x-text="proof.clockOut || '--:--'"></span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Alamat IP</span>
                    <span class="font-mono font-semibold text-slate-800 text-xs mt-1 block" x-text="proof.ipAddress || '-'"></span>
                </div>
            </div>

            <!-- Photos & Maps Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Clock-In Proof -->
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50/50 flex flex-col justify-between">
                    <div class="px-4 py-2.5 border-b border-slate-200/80 bg-white flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700">Bukti Clock-In</span>
                        <span class="text-[11px] font-mono text-slate-500" x-text="proof.clockInDistance !== null ? proof.clockInDistance + 'm dari kantor' : 'Tanpa GPS'"></span>
                    </div>
                    <div class="aspect-[4/3] bg-slate-900 flex items-center justify-center overflow-hidden">
                        <template x-if="proof.clockInPhotoUrl">
                            <img :src="proof.clockInPhotoUrl" alt="Foto Selfie Clock-In" class="w-full h-full object-cover scale-x-[-1]">
                        </template>
                        <template x-if="!proof.clockInPhotoUrl">
                            <span class="text-xs text-slate-400">Tidak ada foto selfie</span>
                        </template>
                    </div>
                    <div class="p-3 bg-white border-t border-slate-100">
                        <template x-if="proof.clockInLat !== null && proof.clockInLng !== null">
                            <a :href="'https://www.google.com/maps?q=' + proof.clockInLat + ',' + proof.clockInLng"
                               target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 w-full py-2 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <span>Buka Koordinat di Google Maps</span>
                            </a>
                        </template>
                        <template x-if="proof.clockInLat === null || proof.clockInLng === null">
                            <span class="block text-center text-[11px] text-slate-400 py-1">Koordinat GPS tidak tersedia</span>
                        </template>
                    </div>
                </div>

                <!-- Clock-Out Proof -->
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50/50 flex flex-col justify-between">
                    <div class="px-4 py-2.5 border-b border-slate-200/80 bg-white flex items-center justify-between">
                        <span class="text-xs font-bold text-rose-700">Bukti Clock-Out</span>
                        <span class="text-[11px] font-mono text-slate-500" x-text="proof.clockOutDistance !== null ? proof.clockOutDistance + 'm dari kantor' : 'Tanpa GPS'"></span>
                    </div>
                    <div class="aspect-[4/3] bg-slate-900 flex items-center justify-center overflow-hidden">
                        <template x-if="proof.clockOutPhotoUrl">
                            <img :src="proof.clockOutPhotoUrl" alt="Foto Selfie Clock-Out" class="w-full h-full object-cover scale-x-[-1]">
                        </template>
                        <template x-if="!proof.clockOutPhotoUrl">
                            <span class="text-xs text-slate-400">Belum/tidak ada foto</span>
                        </template>
                    </div>
                    <div class="p-3 bg-white border-t border-slate-100">
                        <template x-if="proof.clockOutLat !== null && proof.clockOutLng !== null">
                            <a :href="'https://www.google.com/maps?q=' + proof.clockOutLat + ',' + proof.clockOutLng"
                               target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 w-full py-2 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <span>Buka Koordinat di Google Maps</span>
                            </a>
                        </template>
                        <template x-if="proof.clockOutLat === null || proof.clockOutLng === null">
                            <span class="block text-center text-[11px] text-slate-400 py-1">Koordinat GPS tidak tersedia</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
