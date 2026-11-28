<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class OfficeSetting extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('office_setting')
            ->setDescriptionForEvent(fn(string $eventName) => "Pengaturan lokasi kantor telah di-{$eventName}");
    }

    protected $fillable = [
        'office_name',
        'office_latitude',
        'office_longitude',
        'allowed_radius_meters',
        'require_selfie',
        'allow_wfh_bypass',
    ];

    protected function casts(): array
    {
        return [
            'office_latitude' => 'float',
            'office_longitude' => 'float',
            'allowed_radius_meters' => 'integer',
            'require_selfie' => 'boolean',
            'allow_wfh_bypass' => 'boolean',
        ];
    }

    /**
     * Retrieve the cached current office setting record.
     */
    public static function current(): ?self
    {
        return Cache::remember('office_settings_current', 600, fn () => self::first());
    }

    /**
     * Clear the cached office setting.
     */
    public static function clearCache(): void
    {
        Cache::forget('office_settings_current');
    }
}
