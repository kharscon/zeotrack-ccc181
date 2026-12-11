<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('zeolite_module_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('simulation_run_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            // Raw CO2 readings
            $table->decimal('inlet_co2_raw', 10, 2);
            $table->decimal('outlet_co2_raw', 10, 2);

            // Calibrated CO2 readings
            $table->decimal('inlet_co2_ppm', 10, 2);
            $table->decimal('outlet_co2_ppm', 10, 2);

            // Temperature
            $table->decimal('inlet_temperature_c', 6, 2);
            $table->decimal('outlet_temperature_c', 6, 2);

            // Relative humidity
            $table->decimal('inlet_humidity_rh', 5, 2);
            $table->decimal('outlet_humidity_rh', 5, 2);

            // Inlet particulate matter
            $table->decimal('inlet_pm1_0', 10, 2);
            $table->decimal('inlet_pm2_5', 10, 2);
            $table->decimal('inlet_pm10', 10, 2);

            // Outlet particulate matter
            $table->decimal('outlet_pm1_0', 10, 2);
            $table->decimal('outlet_pm2_5', 10, 2);
            $table->decimal('outlet_pm10', 10, 2);

            // Zeolite module mass
            $table->decimal('mass_g', 10, 2);

            // Calculated apparent removal efficiency
            $table->decimal('removal_efficiency', 12, 2)
                ->nullable();

            // Distinguish simulated and actual hardware data
            $table->boolean('is_simulated')->default(false);

            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};