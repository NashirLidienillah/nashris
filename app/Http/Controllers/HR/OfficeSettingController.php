<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\UpdateOfficeSettingRequest;
use App\Models\OfficeSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OfficeSettingController extends Controller
{
    public function index(): View
    {
        $setting = OfficeSetting::first() ?? new OfficeSetting([
            'office_name' => 'Kantor Pusat NasHRIS',
            'office_latitude' => -6.033861,
            'office_longitude' => 106.082417,
            'allowed_radius_meters' => 100,
            'require_selfie' => true,
            'allow_wfh_bypass' => true,
        ]);

        return view('hr.office-settings.index', compact('setting'));
    }

    public function update(UpdateOfficeSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $setting = OfficeSetting::first() ?? new OfficeSetting();
        $setting->fill([
            'office_name' => $validated['office_name'],
            'office_latitude' => $validated['office_latitude'],
            'office_longitude' => $validated['office_longitude'],
            'allowed_radius_meters' => $validated['allowed_radius_meters'],
            'require_selfie' => $request->boolean('require_selfie'),
            'allow_wfh_bypass' => $request->boolean('allow_wfh_bypass'),
        ]);
        $setting->save();

        OfficeSetting::clearCache();

        return back()->with('success', 'Pengaturan lokasi kantor dan kebijakan geofencing berhasil diperbarui.');
    }
}
