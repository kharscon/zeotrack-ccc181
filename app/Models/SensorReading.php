<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SensorReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'zeolite_module_id',
        'simulation_run_id',

        'inlet_co2_raw',
        'outlet_co2_raw',

        'inlet_co2_ppm',
        'outlet_co2_ppm',

        'inlet_temperature_c',
        'outlet_temperature_c',

        'inlet_humidity_rh',
        'outlet_humidity_rh',

        'inlet_pm1_0',
        'inlet_pm2_5',
        'inlet_pm10',

        'outlet_pm1_0',
        'outlet_pm2_5',
        'outlet_pm10',

        'mass_g',
        'removal_efficiency',
        'is_simulated',
        'recorded_at',
    ];

    protected $casts = [
        'inlet_co2_raw' => 'float',
        'outlet_co2_raw' => 'float',

        'inlet_co2_ppm' => 'float',
        'outlet_co2_ppm' => 'float',

        'inlet_temperature_c' => 'float',
        'outlet_temperature_c' => 'float',

        'inlet_humidity_rh' => 'float',
        'outlet_humidity_rh' => 'float',

        'inlet_pm1_0' => 'float',
        'inlet_pm2_5' => 'float',
        'inlet_pm10' => 'float',

        'outlet_pm1_0' => 'float',
        'outlet_pm2_5' => 'float',
        'outlet_pm10' => 'float',

        'mass_g' => 'float',
        'removal_efficiency' => 'float',
        'is_simulated' => 'boolean',
        'recorded_at' => 'datetime',
    ];

    public function zeoliteModule()
    {
        return $this->belongsTo(ZeoliteModule::class);
    }

    public function simulationRun()
    {
        return $this->belongsTo(SimulationRun::class);
    }
}