<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeSetting;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Storage;

class AttendanceService
{
    /**
     * Calculate Haversine distance in meters between two GPS coordinates.
     */
    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lngFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lngTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lngDelta / 2), 2)
        ));

        return (int) round($angle * $earthRadius);
    }

    /**
     * Decode base64 selfie image and store it on the private local disk.
     */
    protected function storeSelfiePhoto(Employee $employee, string $base64Data, string $type, Carbon $now): string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $base64Data, $matches)) {
            throw new Exception('Format foto selfie tidak valid. Wajib menggunakan kamera langsung.');
        }

        $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) === 0) {
            throw new Exception('Data foto selfie korup atau kosong.');
        }

        if (strlen($binary) > 5 * 1024 * 1024) {
            throw new Exception('Ukuran foto selfie melebihi batas maksimal 5MB.');
        }

        $yearMonth = $now->format('Y-m');
        $dateStr = $now->format('Y-m-d');
        $filename = "{$employee->employee_code}_{$dateStr}_{$type}_" . uniqid() . ".{$extension}";
        $path = "private/attendances/{$yearMonth}/{$filename}";

        Storage::disk('local')->put($path, $binary);

        return $path;
    }

    /**
     * Detect if the same device_hash or ip_address was already used by a different employee today.
     */
    protected function detectSuspiciousActivity(Employee $employee, string $today, ?string $ipAddress, ?string $deviceHash): ?string
    {
        if (empty($ipAddress) && empty($deviceHash)) {
            return null;
        }

        $duplicateExists = Attendance::where('date', $today)
            ->where('employee_id', '!=', $employee->id)
            ->where(function ($query) use ($ipAddress, $deviceHash) {
                $hasCondition = false;
                if (! empty($deviceHash)) {
                    $query->where('device_hash', $deviceHash);
                    $hasCondition = true;
                }
                if (! empty($ipAddress)) {
                    if ($hasCondition) {
                        $query->orWhere('ip_address', $ipAddress);
                    } else {
                        $query->where('ip_address', $ipAddress);
                    }
                }
            })
            ->exists();

        return $duplicateExists ? 'Perangkat/IP sama digunakan oleh akun lain hari ini' : null;
    }

    /**
     * Validate geofencing & prepare anti-fraud payload for clock-in or clock-out.
     */
    protected function validateAndPrepareAntiFraud(Employee $employee, Carbon $now, string $type, ?string $ipAddress, array $antiFraud): array
    {
        $officeSetting = OfficeSetting::current();
        $lat = isset($antiFraud['latitude']) && $antiFraud['latitude'] !== '' ? (float) $antiFraud['latitude'] : null;
        $lng = isset($antiFraud['longitude']) && $antiFraud['longitude'] !== '' ? (float) $antiFraud['longitude'] : null;
        $deviceHash = $antiFraud['device_hash'] ?? null;
        $photo = $antiFraud['photo'] ?? null;

        $distance = null;
        $photoPath = null;

        if ($officeSetting) {
            if ($lat === null || $lng === null) {
                throw new Exception('Koordinat GPS wajib dikirimkan untuk verifikasi lokasi presensi.');
            }

            $distance = $this->calculateDistanceMeters(
                $lat,
                $lng,
                $officeSetting->office_latitude,
                $officeSetting->office_longitude
            );

            $canBypass = $officeSetting->allow_wfh_bypass && $employee->is_wfh_allowed;
            if (! $canBypass && $distance > $officeSetting->allowed_radius_meters) {
                throw new Exception(
                    "Presensi ditolak: Jarak Anda {$distance}m dari {$officeSetting->office_name} (batas maksimal {$officeSetting->allowed_radius_meters}m)."
                );
            }

            if ($officeSetting->require_selfie && empty($photo)) {
                throw new Exception('Foto selfie langsung dari kamera wajib diambil untuk melakukan presensi.');
            }
        }

        if (! empty($photo)) {
            $photoPath = $this->storeSelfiePhoto($employee, $photo, $type, $now);
        }

        $suspiciousReason = $this->detectSuspiciousActivity($employee, $now->toDateString(), $ipAddress, $deviceHash);

        return [
            'lat' => $lat,
            'lng' => $lng,
            'distance' => $distance,
            'photo_path' => $photoPath,
            'device_hash' => $deviceHash,
            'suspicious_reason' => $suspiciousReason,
        ];
    }

    /**
     * Record employee clock-in with automated shift grace period, late calculation, and anti-fraud checks.
     */
    public function clockIn(Employee $employee, string $ipAddress, ?string $notes = null, ?Carbon $time = null, array $antiFraud = []): Attendance
    {
        $now = $time ?: Carbon::now();
        $today = $now->toDateString();

        $existing = Attendance::where('employee_id', $employee->id)->where('date', $today)->first();

        if ($existing && $existing->clock_in) {
            throw new Exception("Anda sudah melakukan Clock-In hari ini pada pukul {$existing->clock_in}.");
        }

        if ($existing && $existing->status === 'On Leave') {
            throw new Exception("Anda sedang dalam status cuti (On Leave) hari ini.");
        }

        $shift = $employee->shift;
        if (! $shift) {
            throw new Exception("Shift kerja belum ditetapkan untuk karyawan ini.");
        }

        $fraudData = $this->validateAndPrepareAntiFraud($employee, $now, 'in', $ipAddress, $antiFraud);

        $shiftStartTime = Carbon::parse($today . ' ' . $shift->start_time);
        $graceLimit = (clone $shiftStartTime)->addMinutes($shift->grace_period_minutes);
        $clockInDateTime = Carbon::parse($today . ' ' . $now->format('H:i:s'));

        $status = 'Present';
        $lateMinutes = 0;

        if ($clockInDateTime->greaterThan($graceLimit)) {
            $status = 'Late';
            $lateMinutes = (int) $shiftStartTime->diffInMinutes($clockInDateTime);
        }

        $clockInTime = $now->format('H:i:s');

        $attributes = [
            'shift_id' => $shift->id,
            'clock_in' => $clockInTime,
            'clock_in_lat' => $fraudData['lat'],
            'clock_in_lng' => $fraudData['lng'],
            'clock_in_distance_meters' => $fraudData['distance'],
            'clock_in_photo_path' => $fraudData['photo_path'],
            'late_minutes' => $lateMinutes,
            'status' => $status,
            'ip_address' => $ipAddress,
            'device_hash' => $fraudData['device_hash'],
            'is_suspicious' => $fraudData['suspicious_reason'] !== null,
            'suspicious_reason' => $fraudData['suspicious_reason'],
            'notes' => $notes ?: $existing?->notes,
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing;
        }

        return Attendance::create(array_merge([
            'employee_id' => $employee->id,
            'date' => $today,
            'clock_out' => null,
        ], $attributes));
    }

    /**
     * Record employee clock-out with anti-fraud verification.
     */
    public function clockOut(Employee $employee, ?Carbon $time = null, ?string $ipAddress = null, array $antiFraud = []): Attendance
    {
        $now = $time ?: Carbon::now();
        $today = $now->toDateString();

        $attendance = Attendance::where('employee_id', $employee->id)->where('date', $today)->first();

        if (! $attendance || ! $attendance->clock_in) {
            throw new Exception("Anda belum melakukan Clock-In hari ini.");
        }

        if ($attendance->clock_out) {
            throw new Exception("Anda sudah melakukan Clock-Out hari ini pada pukul {$attendance->clock_out}.");
        }

        $fraudData = $this->validateAndPrepareAntiFraud($employee, $now, 'out', $ipAddress, $antiFraud);

        $isSuspicious = $attendance->is_suspicious || ($fraudData['suspicious_reason'] !== null);
        $suspiciousReason = $attendance->suspicious_reason ?: $fraudData['suspicious_reason'];

        $attendance->update([
            'clock_out' => $now->format('H:i:s'),
            'clock_out_lat' => $fraudData['lat'],
            'clock_out_lng' => $fraudData['lng'],
            'clock_out_distance_meters' => $fraudData['distance'],
            'clock_out_photo_path' => $fraudData['photo_path'],
            'device_hash' => $attendance->device_hash ?: $fraudData['device_hash'],
            'is_suspicious' => $isSuspicious,
            'suspicious_reason' => $suspiciousReason,
        ]);

        return $attendance;
    }

    /**
     * HR Manual Attendance Correction.
     */
    public function correctAttendance(Attendance $attendance, array $data): Attendance
    {
        $attendance->update([
            'clock_in' => $data['clock_in'] ?? $attendance->clock_in,
            'clock_out' => $data['clock_out'] ?? $attendance->clock_out,
            'late_minutes' => array_key_exists('late_minutes', $data) ? (int) $data['late_minutes'] : $attendance->late_minutes,
            'status' => $data['status'] ?? $attendance->status,
            'notes' => $data['notes'] ?? $attendance->notes,
        ]);

        return $attendance;
    }
}
