<?php

namespace App\Http\Requests\HR;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOfficeSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('hr') ?? false;
    }

    public function rules(): array
    {
        return [
            'office_name' => ['required', 'string', 'max:255'],
            'office_latitude' => ['required', 'numeric', 'between:-90,90'],
            'office_longitude' => ['required', 'numeric', 'between:-180,180'],
            'allowed_radius_meters' => ['required', 'integer', 'min:10', 'max:50000'],
            'require_selfie' => ['nullable', 'boolean'],
            'allow_wfh_bypass' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'office_name.required' => 'Nama lokasi kantor wajib diisi.',
            'office_latitude.required' => 'Koordinat latitude kantor wajib diisi.',
            'office_latitude.between' => 'Latitude harus berada di antara -90 hingga 90.',
            'office_longitude.required' => 'Koordinat longitude kantor wajib diisi.',
            'office_longitude.between' => 'Longitude harus berada di antara -180 hingga 180.',
            'allowed_radius_meters.required' => 'Radius geofence wajib diisi.',
            'allowed_radius_meters.min' => 'Radius geofence minimal 10 meter.',
            'allowed_radius_meters.max' => 'Radius geofence maksimal 50.000 meter.',
        ];
    }
}
