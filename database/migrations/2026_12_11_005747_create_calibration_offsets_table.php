<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calibration_offsets', function (Blueprint $table) {
            $table->id();
            $table->string('sensor_name');
            $table->enum('location', ['inlet', 'outlet']);
            $table->decimal('slope', 12, 6)->default(1);
            $table->decimal('intercept', 12, 6)->default(0);
            $table->timestamp('calibrated_at')->nullable();
            $table->timestamps();

            $table->unique(['sensor_name', 'location']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_offsets');
    }
};