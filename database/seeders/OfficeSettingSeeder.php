<?php

namespace Database\Seeders;

use App\Models\OfficeSetting;
use Illuminate\Database\Seeder;

class OfficeSettingSeeder extends Seeder
{
    /**
     * Seed default office location & geofencing settings.
     */
    public function run(): void
    {
        OfficeSetting::firstOrCreate(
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
    }
}
