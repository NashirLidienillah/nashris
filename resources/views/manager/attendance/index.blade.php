<x-app-layout title="Presensi Tim & Kedisiplinan">
    <x-slot name="breadcrumb">
        <a href="{{ route('manager.dashboard') }}" class="hover:text-slate-600 transition">Manager Portal</a>
        <span>&rsaquo;</span>
        <span class="text-slate-700">Presensi Tim</span>
    </x-slot>

    <!-- Header & Scope Badge -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                Departemen {{ $department->name }}
            </span>
            <h2 class="text-lg font-bold text-slate-900 mt-1">Pemantauan Presensi Tim Divisi</h2>
            <p class="text-xs text-slate-500">Melihat catatan jam masuk, pulang, dan keterlambatan bawahan di divisi Anda.</p>
        </div>
    </div>

    <!-- Filter Bar Form -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs mb-6">
        <form method="GET" action="{{ route('manager.attendance.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end text-xs">
            <div>
                <label for="start_date" class="block font-bold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div>
                <label for="end_date" class="block font-bold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div>
                <label for="employee_id" class="block font-bold text-slate-700 mb-1">Anggota Tim</label>
                <x-custom-select id="employee_id" name="employee_id" :options="$teamMembers->map(fn($m) => ['value' => $m->id, 'label' => $m->user->name . ' (' . $m->employee_code . ')'])" placeholder="Semua Anggota ({{ $teamMembers->count() }})" :value="request('employee_id')" size="sm" />
            </div>

            <div>
                <label for="status" class="block font-bold text-slate-700 mb-1">Status Kehadiran</label>
                <x-custom-select id="status" name="status" :options="['Present' => 'Present (Tepat Waktu)', 'Late' => 'Late (Terlambat)', 'On Leave' => 'On Leave (Cuti / Izin)', 'Absent' => 'Absent (Alpa)']" placeholder="Semua Status" :value="request('status')" size="sm" />
            </div>

            <div class="sm:col-span-4 flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('manager.attendance.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-600 font-semibold hover:bg-slate-50 transition">
                    Reset Filter
                </a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold transition shadow-xs">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/75 border-b border-slate-100 text-slate-500 uppercase tracking-wider font-semibold whitespace-nowrap">
                    <tr>
                        <th class="py-3 px-6">Tanggal</th>
                        <th class="py-3 px-4">Karyawan</th>
                        <th class="py-3 px-4">Shift</th>
                        <th class="py-3 px-4">Masuk</th>
                        <th class="py-3 px-4">Keluar</th>
                        <th class="py-3 px-4">Keterlambatan</th>
                        <th class="py-3 px-4">Lokasi &amp; Keamanan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-6 text-right">Bukti &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($attendances as $item)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6 font-medium text-slate-900">
                                <div class="font-bold">{{ $item->date->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400 font-normal">{{ $item->date->translatedFormat('l') }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-900">
                                <div class="font-bold">{{ $item->employee->user->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $item->employee->employee_code }} &bull; {{ $item->employee->position->title ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-slate-700">{{ $item->shift->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold {{ $item->clock_in ? 'text-slate-900' : 'text-slate-300' }}">
                                {{ $item->clock_in ?? '--:--' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold {{ $item->clock_out ? 'text-slate-900' : 'text-slate-300' }}">
                                {{ $item->clock_out ?? '--:--' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($item->late_minutes > 0)
                                    <span class="inline-flex items-center gap-1 font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                        +{{ $item->late_minutes }} mnt
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($item->employee?->is_wfh_allowed)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            WFH
                                        </span>
                                    @elseif($item->clock_in_distance_meters !== null)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ $item->clock_in_distance_meters }}m dari kantor
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-[11px]">-</span>
                                    @endif

                                    @if($item->is_suspicious)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Perlu Tinjauan
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <x-status-badge :status="$item->status" />
                            </td>
                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if($item->notes)
                                        <span class="text-slate-500 max-w-[140px] truncate" title="{{ $item->notes }}">{{ $item->notes }}</span>
                                    @endif
                                    @if($item->clock_in_photo_path || $item->clock_in_lat !== null || $item->is_suspicious)
                                        <button type="button"
                                                @click="$dispatch('open-proof-modal', {
                                                    employeeName: @js($item->employee->user->name ?? '-'),
                                                    employeeCode: @js($item->employee->employee_code ?? '-'),
                                                    date: '{{ $item->date->translatedFormat('d M Y') }}',
                                                    clockIn: @js($item->clock_in ?? ''),
                                                    clockOut: @js($item->clock_out ?? ''),
                                                    clockInLat: @js($item->clock_in_lat),
                                                    clockInLng: @js($item->clock_in_lng),
                                                    clockInDistance: @js($item->clock_in_distance_meters),
                                                    clockInPhotoUrl: @js($item->clock_in_photo_path ? route('attendance.photo', [$item, 'in']) : null),
                                                    clockOutLat: @js($item->clock_out_lat),
                                                    clockOutLng: @js($item->clock_out_lng),
                                                    clockOutDistance: @js($item->clock_out_distance_meters),
                                                    clockOutPhotoUrl: @js($item->clock_out_photo_path ? route('attendance.photo', [$item, 'out']) : null),
                                                    ipAddress: @js($item->ip_address ?? '-'),
                                                    isSuspicious: @js((bool) $item->is_suspicious),
                                                    suspiciousReason: @js($item->suspicious_reason ?? '')
                                                })"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-indigo-200 hover:bg-indigo-50 text-xs font-semibold text-indigo-700 bg-white transition shadow-2xs">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Lihat Bukti</span>
                                        </button>
                                    @elseif(! $item->notes)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8">
                                <x-empty-state title="Tidak ada catatan presensi" description="Tidak ditemukan riwayat kehadiran anggota tim sesuai filter yang ditentukan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

    <x-attendance-proof-modal />
</x-app-layout>
