<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('clock_in_lat', 10, 7)->nullable()->after('clock_in');
            $table->decimal('clock_in_lng', 10, 7)->nullable()->after('clock_in_lat');
            $table->integer('clock_in_distance_meters')->nullable()->after('clock_in_lng');
            $table->string('clock_in_photo_path')->nullable()->after('clock_in_distance_meters');

            $table->decimal('clock_out_lat', 10, 7)->nullable()->after('clock_out');
            $table->decimal('clock_out_lng', 10, 7)->nullable()->after('clock_out_lat');
            $table->integer('clock_out_distance_meters')->nullable()->after('clock_out_lng');
            $table->string('clock_out_photo_path')->nullable()->after('clock_out_distance_meters');

            $table->string('device_hash')->nullable()->after('ip_address');
            $table->boolean('is_suspicious')->default(false)->after('device_hash');
            $table->string('suspicious_reason')->nullable()->after('is_suspicious');

            $table->index(['date', 'ip_address']);
            $table->index(['date', 'device_hash']);
            $table->index('is_suspicious');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex(['date', 'ip_address']);
            $table->dropIndex(['date', 'device_hash']);
            $table->dropIndex(['is_suspicious']);

            $table->dropColumn([
                'clock_in_lat',
                'clock_in_lng',
                'clock_in_distance_meters',
                'clock_in_photo_path',
                'clock_out_lat',
                'clock_out_lng',
                'clock_out_distance_meters',
                'clock_out_photo_path',
                'device_hash',
                'is_suspicious',
                'suspicious_reason',
            ]);
        });
    }
};
