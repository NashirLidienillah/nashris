<?php

namespace App\Http\Requests\Employee;

use App\Models\OfficeSetting;
use Illuminate\Foundation\Http\FormRequest;

class ClockInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasRole('employee');
    }

    public function rules(): array
    {
        $setting = OfficeSetting::current();
        $hasSettings = $setting !== null;
        $requireSelfie = $setting?->require_selfie ?? false;

        return [
            'notes' => ['nullable', 'string', 'max:255'],
            'latitude' => [$hasSettings ? 'required' : 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [$hasSettings ? 'required' : 'nullable', 'numeric', 'between:-180,180'],
            'photo' => [$requireSelfie ? 'required' : 'nullable', 'string'],
            'device_hash' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Lokasi GPS wajib diaktifkan untuk melakukan Clock-In.',
            'longitude.required' => 'Lokasi GPS wajib diaktifkan untuk melakukan Clock-In.',
            'photo.required' => 'Foto selfie langsung dari kamera wajib diambil untuk melakukan Clock-In.',
        ];
    }
}
