<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ZeoliteModule extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_code',
        'zeolite_type',
        'initial_mass_g',
        'status',
        'notes',
    ];

    public function sensorReadings()
    {
        return $this->hasMany(SensorReading::class);
    }

    public function simulationRuns()
    {
        return $this->hasMany(SimulationRun::class);
    }
}