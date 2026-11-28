<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_settings', function (Blueprint $table) {
            $table->id();
            $table->string('office_name')->default('Kantor Pusat NasHRIS');
            $table->decimal('office_latitude', 10, 7)->default(-6.0338610);
            $table->decimal('office_longitude', 10, 7)->default(106.0824170);
            $table->unsignedInteger('allowed_radius_meters')->default(100);
            $table->boolean('require_selfie')->default(true);
            $table->boolean('allow_wfh_bypass')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_settings');
    }
};
