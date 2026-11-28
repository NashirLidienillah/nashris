<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AntiFraudAttendanceTest extends TestCase
{
    protected User $hrUser;
    protected User $itManagerUser;
    protected User $financeManagerUser;
    protected User $budiUser;
    protected Employee $budiEmp;
    protected OfficeSetting $officeSetting;

    protected function setUp(): void
    {
        parent::setUp();

        if (User::where('email', 'hr@nashris.test')->doesntExist()) {
            $this->seed(\Database\Seeders\DummyDataSeeder::class);
        }

        $this->hrUser = User::where('email', 'hr@nashris.test')->first();
        $this->itManagerUser = User::where('email', 'manager.it@nashris.test')->first();
        $this->financeManagerUser = User::where('email', 'manager.fin@nashris.test')->first();
        $this->budiUser = User::where('email', 'budi.santoso@nashris.test')->first();
        $this->budiEmp = $this->budiUser->employee;

        $this->officeSetting = OfficeSetting::updateOrCreate(
            ['id' => 1],
            [
                'office_name' => 'Kantor Pusat NasHRIS',
                'office_latitude' => -6.033861,
                'office_longitude' => 106.082417,
                'allowed_radius_meters' => 100,
                'require_selfie' => true,
                'allow_wfh_bypass' => true,
            ]
        );
        OfficeSetting::clearCache();

        Attendance::where('date', '2026-11-28')->delete();
        $this->budiEmp->update(['is_wfh_allowed' => false]);
    }

    protected function sampleBase64Image(): string
    {
        // Minimal valid 1x1 JPEG base64
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        return 'data:image/png;base64,' . $pngBase64;
    }

    public function test_hr_can_view_and_update_office_settings(): void
    {
        $this->actingAs($this->hrUser)
            ->get(route('hr.office-settings.index'))
            ->assertStatus(200)
            ->assertSee('Peta Interaktif Geofence');

        $this->actingAs($this->hrUser)
            ->put(route('hr.office-settings.update'), [
                'office_name' => 'Kantor Cabang Utama',
                'office_latitude' => -6.200000,
                'office_longitude' => 106.816666,
                'allowed_radius_meters' => 150,
                'require_selfie' => 1,
                'allow_wfh_bypass' => 1,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('office_settings', [
            'office_name' => 'Kantor Cabang Utama',
            'allowed_radius_meters' => 150,
        ]);
    }

    public function test_non_hr_cannot_access_office_settings(): void
    {
        $this->actingAs($this->budiUser)
            ->get(route('hr.office-settings.index'))
            ->assertStatus(403);
    }

    public function test_employee_clock_in_outside_radius_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:00:00'));

        // ~15km away from -6.033861, 106.082417
        $response = $this->actingAs($this->budiUser)->post(route('employee.attendance.clock-in'), [
            'latitude' => -6.175392,
            'longitude' => 106.827153,
            'photo' => $this->sampleBase64Image(),
            'device_hash' => 'DEV-TEST-1',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('attendances', [
            'employee_id' => $this->budiEmp->id,
            'date' => '2026-11-28',
        ]);

        Carbon::setTestNow();
    }

    public function test_wfh_allowed_employee_can_clock_in_outside_radius(): void
    {
        $this->budiEmp->update(['is_wfh_allowed' => true]);
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:00:00'));

        $response = $this->actingAs($this->budiUser)->post(route('employee.attendance.clock-in'), [
            'latitude' => -6.175392,
            'longitude' => 106.827153,
            'photo' => $this->sampleBase64Image(),
            'device_hash' => 'DEV-TEST-WFH',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $this->budiEmp->id,
            'date' => '2026-11-28',
            'status' => 'Present',
        ]);

        Carbon::setTestNow();
    }

    public function test_employee_clock_in_within_radius_stores_private_photo_and_enforces_anti_idor(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:02:00'));

        $response = $this->actingAs($this->budiUser)->post(route('employee.attendance.clock-in'), [
            'latitude' => -6.033900,
            'longitude' => 106.082450,
            'photo' => $this->sampleBase64Image(),
            'device_hash' => 'DEV-BUDI-01',
        ]);

        $response->assertSessionHas('success');

        $attendance = Attendance::where('employee_id', $this->budiEmp->id)
            ->where('date', '2026-11-28')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->clock_in_photo_path);
        $this->assertLessThanOrEqual(100, $attendance->clock_in_distance_meters);
        Storage::disk('local')->assertExists($attendance->clock_in_photo_path);

        // Authorized: HR, Department Manager (IT), Owner
        $this->actingAs($this->hrUser)->get(route('attendance.photo', [$attendance, 'in']))->assertStatus(200);
        $this->actingAs($this->itManagerUser)->get(route('attendance.photo', [$attendance, 'in']))->assertStatus(200);
        $this->actingAs($this->budiUser)->get(route('attendance.photo', [$attendance, 'in']))->assertStatus(200);

        // Forbidden (Anti-IDOR): Manager from another department
        $this->actingAs($this->financeManagerUser)->get(route('attendance.photo', [$attendance, 'in']))->assertStatus(403);

        Carbon::setTestNow();
    }

    public function test_same_device_hash_or_ip_flags_suspicious_attendance(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:00:00'));

        // First employee already clocked in today with device DEV-SHARED
        Attendance::create([
            'employee_id' => $this->itManagerUser->employee->id,
            'shift_id' => $this->itManagerUser->employee->shift_id,
            'date' => '2026-11-28',
            'clock_in' => '08:00:00',
            'late_minutes' => 0,
            'status' => 'Present',
            'ip_address' => '127.0.0.1',
            'device_hash' => 'DEV-SHARED',
        ]);

        // Second employee (Budi) clocks in with same device_hash / IP
        $this->actingAs($this->budiUser)->post(route('employee.attendance.clock-in'), [
            'latitude' => -6.033861,
            'longitude' => 106.082417,
            'photo' => $this->sampleBase64Image(),
            'device_hash' => 'DEV-SHARED',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $this->budiEmp->id,
            'date' => '2026-11-28',
            'is_suspicious' => true,
            'suspicious_reason' => 'Perangkat/IP sama digunakan oleh akun lain hari ini',
        ]);

        Carbon::setTestNow();
    }
}
